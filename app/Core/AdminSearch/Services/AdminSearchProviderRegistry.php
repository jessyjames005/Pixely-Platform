<?php

declare(strict_types=1);

namespace App\Core\AdminSearch\Services;

use App\Core\AdminSearch\Contracts\AdminSearchProviderInterface;

/**
 * Holds the explicitly registered providers used by global administration search.
 */
final class AdminSearchProviderRegistry
{
    /**
     * @param iterable<AdminSearchProviderInterface> $providers
     */
    public function __construct(
        private readonly iterable $providers,
    ) {
    }

    /**
     * Return providers registered through the dedicated container tag.
     *
     * @return iterable<AdminSearchProviderInterface>
     */
    public function all(): iterable
    {
        return $this->providers;
    }
}
