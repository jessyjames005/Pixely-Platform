<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Http\Controllers\Api;

use App\Extensions\IntegrationHub\Models\IntegrationConnection;
use App\Extensions\IntegrationHub\Services\IntegrationHubClient;
use App\Extensions\IntegrationHub\Vault\CredentialAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationAction;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationRequest;

class IntegrationConnectionController
{
    public function index(Request $request): JsonResponse
    {
        $connections = IntegrationConnection::all();
        return response()->json([
            'data' => $connections->map(fn ($c) => [
                'id' => $c->uuid,
                'name' => $c->name,
                'description' => $c->description,
                'connector_type' => $c->connector_type,
                'base_url' => $c->base_url,
                'is_active' => $c->is_active,
                'consumer_key' => $c->consumer_key,
                'allow_private_network' => $c->allow_private_network,
                'created_at' => $c->created_at?->toIso8601String(),
            ]),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'connector_type' => 'required|string',
            'base_url' => 'required|url',
            'config' => 'nullable|array',
            'credentials' => 'nullable|array',
            'is_active' => 'boolean',
            'consumer_key' => $this->consumerKeyRules(),
            'allow_private_network' => 'boolean',
        ]);

        $this->authorizePrivateNetwork($request);

        $connection = IntegrationConnection::create([
            'uuid' => (string) Str::uuid(),
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'connector_type' => $validated['connector_type'],
            'base_url' => $validated['base_url'],
            'config' => $validated['config'] ?? [],
            'credentials' => $validated['credentials'] ?? [],
            'is_active' => $validated['is_active'] ?? true,
            'consumer_key' => $validated['consumer_key'] ?? null,
            'allow_private_network' => $validated['allow_private_network'] ?? false,
        ]);

        return response()->json([
            'data' => [
                'id' => $connection->uuid,
                'name' => $connection->name,
                'connector_type' => $connection->connector_type,
                'base_url' => $connection->base_url,
                'is_active' => $connection->is_active,
            ],
        ], 201);
    }

    public function show(string $uuid): JsonResponse
    {
        $connection = IntegrationConnection::where('uuid', $uuid)->firstOrFail();

        return response()->json([
            'data' => [
                'id' => $connection->uuid,
                'name' => $connection->name,
                'description' => $connection->description,
                'connector_type' => $connection->connector_type,
                'base_url' => $connection->base_url,
                'config' => $connection->config,
                'is_active' => $connection->is_active,
                'consumer_key' => $connection->consumer_key,
                'allow_private_network' => $connection->allow_private_network,
                'has_credentials' => $connection->hasCredentials(),
                'credentials_rotated_at' => $connection->credentials_rotated_at?->toIso8601String(),
                'credentials_revoked_at' => $connection->credentials_revoked_at?->toIso8601String(),
                // Note: credentials are never exposed in API responses
            ],
        ]);
    }

    public function update(Request $request, string $uuid): JsonResponse
    {
        $connection = IntegrationConnection::where('uuid', $uuid)->firstOrFail();

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'connector_type' => 'sometimes|string',
            'base_url' => 'sometimes|url',
            'config' => 'nullable|array',
            'credentials' => 'nullable|array',
            'is_active' => 'sometimes|boolean',
            'consumer_key' => $this->consumerKeyRules($connection),
            'allow_private_network' => 'sometimes|boolean',
        ]);

        $this->authorizePrivateNetwork($request);
        $destinationChanged = isset($validated['base_url'])
            && $this->origin($validated['base_url']) !== $this->origin($connection->base_url);

        // Stored secrets must never follow the connection to another destination.
        if (
            $destinationChanged
            && ! array_key_exists('credentials', $validated)
            && $connection->hasCredentials()
        ) {
            throw ValidationException::withMessages([
                'credentials' => __('integration-hub::integration-hub.credentials_required'),
            ]);
        }

        // The private network opt-in applies to one destination only.
        if ($destinationChanged && ! array_key_exists('allow_private_network', $validated)) {
            $validated['allow_private_network'] = false;
        }

        if (array_key_exists('credentials', $validated)) {
            $connection->credentials_rotated_at = now();
            $connection->credentials_revoked_at = null;
        }

        $connection->update($validated);

        return response()->json([
            'data' => [
                'id' => $connection->uuid,
                'name' => $connection->name,
                'base_url' => $connection->base_url,
                'is_active' => $connection->is_active,
            ],
        ]);
    }

    public function destroy(string $uuid): JsonResponse
    {
        $connection = IntegrationConnection::where('uuid', $uuid)->firstOrFail();
        $connection->delete();

        return response()->json(null, 204);
    }

    public function revokeCredentials(string $uuid): JsonResponse
    {
        $connection = IntegrationConnection::where('uuid', $uuid)->firstOrFail();

        // Written without reading the old secret, so it works while the key provider is down.
        $revoked = DB::table('integration_connections')
            ->where('id', $connection->id)
            ->whereNotNull('credentials')
            ->update(['credentials' => null, 'credentials_revoked_at' => now(), 'updated_at' => now()]);

        if ($revoked === 1) {
            CredentialAudit::record($connection->uuid, 'revoked');
        }

        return response()->json(null, 204);
    }

    public function credentialAudit(string $uuid): JsonResponse
    {
        return response()->json([
            'data' => DB::table('integration_credential_audits')
                ->where('connection_uuid', $uuid)
                ->orderByDesc('id')
                ->limit(100)
                ->get(['action', 'user_id', 'created_at']),
        ]);
    }

    public function test(Request $request, string $uuid, IntegrationHubClient $client): JsonResponse
    {
        $connection = IntegrationConnection::where('uuid', $uuid)->firstOrFail();

        $intRequest = new IntegrationRequest(
            correlationId: (string) Str::uuid(),
            connection: new \Pixely\SDK\IntegrationHub\Contracts\ConnectionReference($connection->uuid, $connection->name),
            action: new IntegrationAction('healthcheck')
        );

        $result = $client->dispatch($intRequest);

        return response()->json([
            'data' => [
                'success' => $result->isAccepted(),
                'execution_id' => $result->getExecutionReference()?->executionId,
                'error' => $result->getError()?->toArray(),
            ],
        ]);
    }

    /** @return list<mixed> */
    private function consumerKeyRules(?IntegrationConnection $connection = null): array
    {
        return [
            'nullable',
            'string',
            'max:64',
            'regex:/^[a-z0-9][a-z0-9._-]*$/',
            Rule::unique('integration_connections', 'consumer_key')->ignore($connection?->id),
        ];
    }

    private function authorizePrivateNetwork(Request $request): void
    {
        abort_if(
            $request->boolean('allow_private_network')
                && ! $request->user()?->can('integration-hub.connections.private-network'),
            403
        );
    }

    /** Scheme, host and port of a URL: the destination that receives the credentials. */
    private function origin(string $url): string
    {
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $port = parse_url($url, PHP_URL_PORT) ?? ($scheme === 'https' ? 443 : 80);

        return $scheme . '://' . strtolower((string) parse_url($url, PHP_URL_HOST)) . ':' . $port;
    }
}
