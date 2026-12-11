<?php

declare(strict_types=1);

namespace App\Stubs\LaravelJsonApi;

/**
 * PHPStan stub for LaravelJsonApi\Laravel\Http\Requests\ResourceQuery.
 * Used when the vendor package is not patched via apply-patches.php.
 */
class ResourceQuery
{
    public function model($key = null, $modelClass = null, ?\Closure $callback = null): ?object
    {
        return null;
    }

    public function modelOrFail($key = null, $modelClass = null, ?\Closure $callback = null): object
    {
        return new \stdClass();
    }

    public function validated($key = null, $default = null): array
    {
        return [];
    }

    public function user(): \App\Models\User
    {
        return new \App\Models\User();
    }

    public function input($key = null, $default = null): mixed
    {
        return $default;
    }

    public function isMethod(string $method): bool
    {
        return false;
    }
}
