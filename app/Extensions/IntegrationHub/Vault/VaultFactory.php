<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Vault;

/** Builds the vault from config/integration-hub.php. */
final class VaultFactory
{
    /** One vault per application, so that the data key cache is reused. */
    public static function shared(): CredentialVault
    {
        if (! app()->bound(CredentialVault::class)) {
            app()->instance(CredentialVault::class, self::make());
        }

        return app(CredentialVault::class);
    }

    public static function make(): CredentialVault
    {
        $config = config('integration-hub.vault');

        if ($config['driver'] === 'transit') {
            return new CredentialVault(new TransitKeyProvider($config['transit']));
        }

        if ($config['driver'] !== 'local') {
            throw new VaultException('Unknown key driver.');
        }

        if (app()->isProduction() && ! $config['local']['allow_in_production']) {
            throw new VaultException('The local key driver is disabled in production.');
        }

        return new CredentialVault(new LocalKeyProvider($config['local']['key']));
    }
}
