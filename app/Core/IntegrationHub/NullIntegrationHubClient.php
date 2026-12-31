<?php

declare(strict_types=1);

namespace App\Core\IntegrationHub;

use Pixely\SDK\IntegrationHub\Contracts\IntegrationAvailability;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationHubClientInterface;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationRequest;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationDispatchResult;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationError;

readonly class NullIntegrationHubClient implements IntegrationHubClientInterface
{
    public function dispatch(IntegrationRequest $request): IntegrationDispatchResult
    {
        return IntegrationDispatchResult::refused(
            new IntegrationError(
                code: 'INTEGRATION_HUB_UNAVAILABLE',
                message: 'Integration Hub is not installed or enabled (Null Client active).'
            )
        );
    }

    public function availability(): IntegrationAvailability
    {
        return IntegrationAvailability::unavailable('Integration Hub client is not configured.');
    }
}
