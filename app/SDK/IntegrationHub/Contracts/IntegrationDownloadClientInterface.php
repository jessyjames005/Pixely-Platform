<?php

declare(strict_types=1);

namespace Pixely\SDK\IntegrationHub\Contracts;

/** Streams public files through the Integration Hub. */
interface IntegrationDownloadClientInterface
{
    public function download(IntegrationDownloadRequest $request): IntegrationDownloadResult;
}
