<?php

declare(strict_types=1);

namespace App\Core\AdminSearch\Data;

/**
 * A deliberately small, safe representation of one searchable admin resource.
 */
final readonly class AdminSearchResult
{
    /**
     * @param array<string, bool|int|float|string|null> $metadata
     */
    public function __construct(
        public string $type,
        public string $id,
        public string $label,
        public string $destination,
        public array $metadata = [],
    ) {
    }

    /**
     * Convert the result to the public API shape without serializing domain models.
     *
     * @return array{
     *     type: string,
     *     id: string,
     *     label: string,
     *     destination: string,
     *     metadata: array<string, bool|int|float|string|null>
     * }
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'id' => $this->id,
            'label' => $this->label,
            'destination' => $this->destination,
            'metadata' => $this->metadata,
        ];
    }
}
