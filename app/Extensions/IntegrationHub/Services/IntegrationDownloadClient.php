<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Services;

use App\Extensions\IntegrationHub\Security\SsrfProtector;
use Illuminate\Support\Facades\Http;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationDownloadClientInterface;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationDownloadRequest;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationDownloadResult;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationError;
use Throwable;

/**
 * Streams a public URL to disk: SSRF check, pinned address, no redirect, size limit.
 * Private networks are never reachable here, as there is no connection to opt in.
 */
final class IntegrationDownloadClient implements IntegrationDownloadClientInterface
{
    public function __construct(private readonly SsrfProtector $ssrfProtector)
    {
    }

    public function download(IntegrationDownloadRequest $request): IntegrationDownloadResult
    {
        try {
            $target = $this->ssrfProtector->validateAndResolve($request->url);
        } catch (Throwable) {
            return $this->fail($request, 'SSRF_VALIDATION_FAILED', 'The URL is not allowed.');
        }

        $tooLarge = false;

        try {
            $response = Http::timeout($request->timeoutSeconds)
                ->connectTimeout(10)
                ->withOptions([
                    'allow_redirects' => false,
                    'curl' => [CURLOPT_RESOLVE => ["{$target['host']}:{$target['port']}:{$target['ip']}"]],
                    'sink' => $request->destinationPath,
                    'progress' => function (mixed $total, mixed $downloaded) use ($request, &$tooLarge): void {
                        if ($downloaded > $request->maxBytes) {
                            $tooLarge = true;

                            throw new \RuntimeException('Download size limit exceeded.');
                        }
                        if ($request->onProgress !== null) {
                            ($request->onProgress)($total > 0 ? (int) $total : null, (int) $downloaded);
                        }
                    },
                ])
                ->get($request->url);
        } catch (Throwable) {
            return $tooLarge
                ? $this->fail($request, 'DOWNLOAD_TOO_LARGE', 'The file exceeds the size limit.')
                : $this->fail($request, 'NETWORK_EXCEPTION', 'The download failed.');
        }

        if (! $response->successful()) {
            return $this->fail($request, 'HTTP_ERROR_' . $response->status(), 'The server refused the download.');
        }

        clearstatcache(true, $request->destinationPath);
        $size = is_file($request->destinationPath) ? (int) filesize($request->destinationPath) : null;

        if ($size === null) {
            return $this->fail($request, 'DOWNLOAD_STORAGE_FAILED', 'The file could not be stored.');
        }

        if ($size > $request->maxBytes) {
            return $this->fail($request, 'DOWNLOAD_TOO_LARGE', 'The file exceeds the size limit.');
        }

        return IntegrationDownloadResult::succeeded($size);
    }

    private function fail(IntegrationDownloadRequest $request, string $code, string $message): IntegrationDownloadResult
    {
        if (is_file($request->destinationPath)) {
            @unlink($request->destinationPath);
        }

        return IntegrationDownloadResult::failed(new IntegrationError(code: $code, message: $message));
    }
}
