<?php

declare(strict_types=1);

namespace App\Core\AdminSearch\Http\Controllers;

use App\Core\AdminSearch\Services\AdminSearchService;
use App\Core\Api\Response\ApiCollectionResponse;
use App\Models\User;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Validates and serves global administration search requests.
 */
#[Group('Administration', weight: 7)]
final class AdminSearchController
{
    /**
     * Search explicitly registered domains for safe, permission-filtered results.
     */
    #[QueryParameter('q', 'Search text to match registered administration resources.', type: 'string', required: true)]
    #[QueryParameter('limit', 'Maximum results to return, from 1 through 50.', type: 'integer', default: 10)]
    public function __invoke(
        Request $request,
        AdminSearchService $search,
        ApiCollectionResponse $apiResponse,
    ): JsonResponse {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $results = $search->search(
            query: $validated['q'],
            limit: (int) ($validated['limit'] ?? 10),
            user: $user,
        );

        return $apiResponse->response(
            data: $results,
            meta: [
                'query' => $validated['q'],
                'total' => count($results),
            ],
        );
    }
}
