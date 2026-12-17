<?php

/**
 * Integration Hub extension manifest.
 */

declare(strict_types=1);

return [
    'id' => 'integration-hub',
    'name' => 'IntegrationHub',
    'version' => '1.0.0',
    'minimum_kernel_version' => '1.0.0',
    'surfaces' => ['admin', 'api'],
    'requires' => [],
    'class' => App\Extensions\IntegrationHub\IntegrationHubExtension::class,
];
