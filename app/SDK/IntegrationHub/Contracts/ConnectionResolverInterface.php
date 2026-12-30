<?php

declare(strict_types=1);

namespace Pixely\SDK\IntegrationHub\Contracts;

/** Lets an extension find the connection an administrator configured for it. */
interface ConnectionResolverInterface
{
    /**
     * @param string $key Stable consumer key, such as "tmdb" or "youtube".
     * @return ConnectionReference|null Null when no active connection carries the key.
     */
    public function resolve(string $key): ?ConnectionReference;
}
