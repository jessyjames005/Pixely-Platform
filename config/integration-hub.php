<?php

declare(strict_types=1);

return [
    'vault' => [
        // "local" (development, CI) or "transit" (OpenBao / HashiCorp Vault).
        'driver' => env('INTEGRATION_HUB_KEY_DRIVER', 'local'),
        'local' => [
            // 32 random bytes, base64 encoded.
            'key' => env('INTEGRATION_HUB_KEK'),
            'allow_in_production' => (bool) env('INTEGRATION_HUB_ALLOW_LOCAL_KEK', false),
        ],
        'transit' => [
            'address' => env('INTEGRATION_HUB_TRANSIT_ADDR'),
            'token' => env('INTEGRATION_HUB_TRANSIT_TOKEN'),
            // Takes precedence over the token, for agents that renew a token file.
            'token_file' => env('INTEGRATION_HUB_TRANSIT_TOKEN_FILE'),
            'mount' => env('INTEGRATION_HUB_TRANSIT_MOUNT', 'transit'),
            'key' => env('INTEGRATION_HUB_TRANSIT_KEY', 'integration-hub'),
            'ca_bundle' => env('INTEGRATION_HUB_TRANSIT_CA'),
        ],
    ],
];
