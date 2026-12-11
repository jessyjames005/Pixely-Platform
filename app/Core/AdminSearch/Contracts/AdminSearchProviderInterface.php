<?php

declare(strict_types=1);

namespace App\Core\AdminSearch\Contracts;

use App\Core\AdminSearch\Data\AdminSearchResult;
use App\Models\User;

/**
 * Supplies safe, permission-filtered results to the global administration search.
 *
 * Extension domains can implement this contract and register their provider with
 * the AdminSearchProviderInterface container tag. Providers must enforce their
 * existing authorization rules and return only safe labels, metadata, and routes.
 */
interface AdminSearchProviderInterface
{
    /**
     * Search one domain for the authenticated user.
     *
     * @return array<int, AdminSearchResult>
     */
    public function search(string $query, int $limit, User $user): array;
}
