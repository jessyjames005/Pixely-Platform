<?php

declare(strict_types=1);

namespace Pixely\SDK\IntegrationHub\Contracts;

interface IntegrationHubClientInterface
{
    public function dispatch(IntegrationRequest $request): IntegrationDispatchResult;

    public function availability(): IntegrationAvailability;
}
