<?php

declare(strict_types=1);

namespace LaravelJsonApi\Laravel\Http\Requests;

/**
 * PHPStan stub for ResourceRequest.
 * Used when the vendor package is not patched via apply-patches.php.
 */
class ResourceRequest
{
    public function model(mixed $key = null, mixed $modelClass = null, ?\Closure $callback = null): ?object
    {
        return null;
    }

    public function modelOrFail(mixed $key = null, mixed $modelClass = null, ?\Closure $callback = null): object
    {
        return new \stdClass();
    }

    /**
     * @return array<string, mixed>
     */
    public function validated(mixed $key = null, mixed $default = null): array
    {
        return [];
    }

    /**
     * Get the authenticated user for the request.
     */
    public function user(): mixed
    {
        return null;
    }

    public function input(mixed $key = null, mixed $default = null): mixed
    {
        return $default;
    }

    public function isMethod(string $method): bool
    {
        return false;
    }

    public function json(mixed $key = null, mixed $default = null): mixed
    {
        return $default;
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return [];
    }
}
