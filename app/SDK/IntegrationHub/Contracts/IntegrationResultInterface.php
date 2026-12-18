<?php

declare(strict_types=1);

namespace Pixely\SDK\IntegrationHub\Contracts;

interface IntegrationResultInterface
{
    public function isAccepted(): bool;

    public function getExecutionReference(): ?ExecutionReference;

    public function getError(): ?IntegrationError;

    public function getMetadata(): array;
}
