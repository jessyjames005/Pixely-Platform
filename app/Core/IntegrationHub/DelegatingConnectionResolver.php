<?php

declare(strict_types=1);

namespace App\Core\IntegrationHub;

use Pixely\SDK\IntegrationHub\Contracts\ConnectionReference;
use Pixely\SDK\IntegrationHub\Contracts\ConnectionResolverInterface;

/** Stable reference injected in extensions; resolves nothing while the Hub is disabled. */
class DelegatingConnectionResolver implements ConnectionResolverInterface
{
    private ?ConnectionResolverInterface $concrete = null;

    public function setConcrete(?ConnectionResolverInterface $concrete): void
    {
        $this->concrete = $concrete;
    }

    public function resolve(string $key): ?ConnectionReference
    {
        return $this->concrete?->resolve($key);
    }
}
