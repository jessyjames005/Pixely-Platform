<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Services;

use App\Extensions\IntegrationHub\Connectors\HttpRestConnector;
use App\Extensions\IntegrationHub\Models\IntegrationConnection;
use Throwable;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationAvailability;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationDispatchResult;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationError;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationHubClientInterface;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationRequest;

class IntegrationHubClient implements IntegrationHubClientInterface
{
    public function __construct(
        private readonly HttpRestConnector $httpRestConnector
    ) {
    }

    public function dispatch(IntegrationRequest $request): IntegrationDispatchResult
    {
        $connectionId = $request->connection->connectionId;
        // One column only: MySQL would cast a UUID such as "1abc..." to the id 1.
        $connection = IntegrationConnection::where(ctype_digit($connectionId) ? 'id' : 'uuid', $connectionId)
            ->first();

        if (!$connection) {
            return IntegrationDispatchResult::refused(
                new IntegrationError(
                    code: 'CONNECTION_NOT_FOUND',
                    message: sprintf('Integration connection [%s] was not found.', $connectionId)
                )
            );
        }

        if (!$connection->is_active) {
            return IntegrationDispatchResult::refused(
                new IntegrationError(
                    code: 'CONNECTION_INACTIVE',
                    message: sprintf('Integration connection [%s] is inactive.', $connectionId)
                )
            );
        }

        try {
            $credentials = $connection->decryptCredentials() ?? [];
        } catch (Throwable) {
            return IntegrationDispatchResult::refused(new IntegrationError(
                code: 'CREDENTIALS_UNAVAILABLE',
                message: 'The credentials of this connection cannot be decrypted.'
            ));
        }

        $connectionArray = [
            'base_url' => $connection->base_url,
            'config' => $connection->config ?? [],
            'allow_private_network' => $connection->allow_private_network,
            'credentials' => $credentials,
        ];

        return match ($connection->connector_type) {
            'http_rest' => $this->httpRestConnector->dispatch($request, $connectionArray),
            default => IntegrationDispatchResult::refused(
                new IntegrationError(
                    code: 'UNSUPPORTED_CONNECTOR_TYPE',
                    message: sprintf('Connector type [%s] is not supported.', $connection->connector_type)
                )
            ),
        };
    }

    public function availability(): IntegrationAvailability
    {
        return IntegrationAvailability::available();
    }
}
