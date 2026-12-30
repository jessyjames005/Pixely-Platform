<?php

declare(strict_types=1);

namespace App\Core\IntegrationHub;

use Pixely\SDK\IntegrationHub\Contracts\IntegrationDownloadClientInterface;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationDownloadRequest;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationDownloadResult;
use Pixely\SDK\IntegrationHub\Contracts\IntegrationError;

/** Stable reference injected in extensions; refuses downloads while the Hub is disabled. */
class DelegatingIntegrationDownloadClient implements IntegrationDownloadClientInterface
{
    private ?IntegrationDownloadClientInterface $concrete = null;

    public function setConcrete(?IntegrationDownloadClientInterface $concrete): void
    {
        $this->concrete = $concrete;
    }

    public function download(IntegrationDownloadRequest $request): IntegrationDownloadResult
    {
        return $this->concrete?->download($request) ?? IntegrationDownloadResult::failed(new IntegrationError(
            code: 'INTEGRATION_HUB_UNAVAILABLE',
            message: 'Integration Hub is not installed or enabled.'
        ));
    }
}
