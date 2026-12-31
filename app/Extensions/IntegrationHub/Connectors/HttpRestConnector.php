<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Connectors;

use App\Extensions\IntegrationHub\Security\SsrfProtector;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Pixely\SDK\IntegrationHub\Contracts\ExecutionReference;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationDispatchResult;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationError;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationRequest;
use Throwable;

class HttpRestConnector
{
    public function __construct(
        private readonly SsrfProtector $ssrfProtector
    ) {
    }

    public function dispatch(IntegrationRequest $request, array $connection): IntegrationDispatchResult
    {
        $baseUrl = rtrim($connection['base_url'] ?? '', '/');
        $actionName = $request->action->actionName;
        $actionPath = ltrim($actionName, '/');
        $url = $baseUrl !== '' ? "{$baseUrl}/{$actionPath}" : $actionPath;

        try {
            $resolution = $this->ssrfProtector->validateAndResolve($url, (bool) ($connection['allow_private_network'] ?? false));
            $validatedUrl = $resolution['url'];
            $host = $resolution['host'];
            $port = $resolution['port'];
            $pinnedIp = $resolution['ip'];
        } catch (Throwable $e) {
            return IntegrationDispatchResult::refused(
                new IntegrationError(
                    code: 'SSRF_VALIDATION_FAILED',
                    message: $this->sanitizeErrorMessage($e->getMessage())
                )
            );
        }

        $method = strtoupper($request->action->parameters['method'] ?? 'GET');
        $headers = $request->action->parameters['headers'] ?? [];
        $payload = $request->action->parameters['payload'] ?? [];
        $queryParams = $request->action->parameters['query'] ?? [];

        // Apply Authentication from connection credentials
        $credentials = $connection['credentials'] ?? [];
        $authType = $credentials['type'] ?? null;

        if ($authType === 'api_key') {
            $headerName = $credentials['header_name'] ?? 'X-API-Key';
            $apiKey = $credentials['api_key'] ?? '';
            $headers[$headerName] = $apiKey;
        } elseif ($authType === 'bearer') {
            $token = $credentials['token'] ?? '';
            $headers['Authorization'] = "Bearer {$token}";
        } elseif ($authType === 'basic') {
            $username = $credentials['username'] ?? '';
            $password = $credentials['password'] ?? '';
            $headers['Authorization'] = 'Basic ' . base64_encode("{$username}:{$password}");
        }

        // An action may ask for its own timeout; the cap below still applies.
        $timeout = (int)($request->action->parameters['timeout'] ?? $connection['config']['timeout'] ?? 30);
        $timeout = max(1, min($timeout, 60)); // capped between 1 and 60 seconds

        $maxResponseSize = (int)($connection['config']['max_response_size'] ?? 5242880); // 5MB default

        try {
            $pendingRequest = Http::withHeaders($headers)
                ->timeout($timeout)
                ->connectTimeout(min(10, $timeout))
                // Redirects would bypass the SSRF check of the initial URL.
                ->withOptions([
                    'allow_redirects' => false,
                    // Pin the connection to the validated address (DNS rebinding).
                    'curl' => [CURLOPT_RESOLVE => ["{$host}:{$port}:{$pinnedIp}"]],
                ]);

            if (!empty($queryParams)) {
                $pendingRequest->withQueryParameters($queryParams);
            }

            $response = match ($method) {
                'POST' => $pendingRequest->post($validatedUrl, $payload),
                'PUT' => $pendingRequest->put($validatedUrl, $payload),
                'PATCH' => $pendingRequest->patch($validatedUrl, $payload),
                'DELETE' => $pendingRequest->delete($validatedUrl, $payload),
                default => $pendingRequest->get($validatedUrl),
            };

            $bodySize = strlen($response->body());
            if ($bodySize > $maxResponseSize) {
                return IntegrationDispatchResult::refused(
                    new IntegrationError(
                        code: 'RESPONSE_TOO_LARGE',
                        message: sprintf('Response size [%d bytes] exceeds maximum allowed size [%d bytes].', $bodySize, $maxResponseSize)
                    )
                );
            }

            if ($response->successful()) {
                $executionId = 'exec-' . uniqid();
                return IntegrationDispatchResult::accepted(
                    new ExecutionReference(
                        executionId: $executionId,
                        correlationId: $request->correlationId,
                        metadata: [
                            'status' => $response->status(),
                            'headers' => $response->headers(),
                            'body' => $response->json() ?? $response->body(),
                        ]
                    )
                );
            }

            return IntegrationDispatchResult::refused(
                new IntegrationError(
                    code: 'HTTP_ERROR_' . $response->status(),
                    message: sprintf('Remote API returned HTTP status [%d]: %s', $response->status(), $response->body())
                ),
                // Lets an extension map provider errors without parsing the message.
                $this->retryMetadata($response) + [
                    'status' => $response->status(),
                    'body' => $response->json() ?? $response->body(),
                ]
            );
        } catch (Throwable $e) {
            return IntegrationDispatchResult::refused(
                new IntegrationError(
                    code: 'NETWORK_EXCEPTION',
                    message: 'HTTP request failed: ' . $this->sanitizeErrorMessage($e->getMessage())
                )
            );
        }
    }

    /**
     * Retry-After of a 429 or 503 response, in seconds (delta or HTTP date).
     *
     * @return array{retry_after?: int}
     */
    private function retryMetadata(Response $response): array
    {
        if (!in_array($response->status(), [429, 503], true)) {
            return [];
        }

        $header = trim($response->header('Retry-After'));

        if ($header === '') {
            return [];
        }

        if (ctype_digit($header)) {
            $seconds = (int) $header;
        } else {
            $timestamp = strtotime($header);
            $seconds = $timestamp === false ? null : max(0, $timestamp - now()->getTimestamp());
        }

        // Zero is meaningful: the provider allows an immediate retry.
        return $seconds === null ? [] : ['retry_after' => $seconds];
    }

    private function sanitizeErrorMessage(string $message): string
    {
        return preg_replace('/(\?|&)(api_key|token|password|secret|key)=[^&\s]+/i', '$1$2=[REDACTED]', $message) ?? $message;
    }
}
