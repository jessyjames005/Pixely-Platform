<?php

declare(strict_types=1);

namespace App\Core\AdminSearch\Services;

use App\Core\AdminSearch\Data\AdminSearchResult;
use App\Models\User;

/**
 * Coordinates a bounded search across explicitly registered providers.
 */
final class AdminSearchService
{
    public function __construct(
        private readonly AdminSearchProviderRegistry $providers,
    ) {
    }

    /**
     * Interleave provider results in registration order and enforce the global limit.
     *
     * @return array<int, array{
     *     type: string,
     *     id: string,
     *     label: string,
     *     destination: string,
     *     metadata: array<string, bool|int|float|string|null>
     * }>
     */
    public function search(string $query, int $limit, User $user): array
    {
        $providerResults = [];

        foreach ($this->providers->all() as $provider) {
            $providerResults[] = array_values(array_slice(
                $provider->search($query, $limit, $user),
                0,
                $limit,
            ));
        }

        $results = [];
        for ($offset = 0; count($results) < $limit; $offset++) {
            $foundAtOffset = false;

            foreach ($providerResults as $domainResults) {
                if (! isset($domainResults[$offset])) {
                    continue;
                }

                $foundAtOffset = true;
                $result = $domainResults[$offset];

                if (! $result instanceof AdminSearchResult) {
                    throw new \LogicException('Admin search providers must return AdminSearchResult values.');
                }

                $results[] = $result->toArray();

                if (count($results) >= $limit) {
                    return $results;
                }
            }

            if (! $foundAtOffset) {
                break;
            }
        }

        return $results;
    }
}
