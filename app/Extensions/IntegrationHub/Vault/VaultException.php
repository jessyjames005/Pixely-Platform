<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Vault;

use RuntimeException;

/** A vault failure. Messages never contain keys, tokens or secrets. */
final class VaultException extends RuntimeException
{
}
