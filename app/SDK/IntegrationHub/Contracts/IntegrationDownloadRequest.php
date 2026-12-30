<?php

declare(strict_types=1);

namespace Pixely\SDK\IntegrationHub\Contracts;

use Closure;
use InvalidArgumentException;

/** A public file to stream to a local path, without connection or credentials. */
readonly class IntegrationDownloadRequest
{
    /**
     * @param Closure(int|null, int): void|null $onProgress Receives the total and downloaded bytes.
     */
    public function __construct(
        public string $url,
        public string $destinationPath,
        public int $maxBytes,
        public int $timeoutSeconds = 30,
        public ?Closure $onProgress = null
    ) {
        if (trim($this->url) === '' || trim($this->destinationPath) === '') {
            throw new InvalidArgumentException('Download URL and destination path are required.');
        }
        if ($this->maxBytes < 1 || $this->timeoutSeconds < 1) {
            throw new InvalidArgumentException('Download limits must be positive.');
        }
    }
}
