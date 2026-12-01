<?php

declare(strict_types=1);

namespace App\Core\AdminSearch\Support;

/**
 * Builds literal substring patterns so user input cannot turn into a broad LIKE scan.
 */
final class SearchPattern
{
    /**
     * Escape SQL LIKE metacharacters using the providers' explicit ! escape clause.
     */
    public static function contains(string $query): string
    {
        return '%' . strtr($query, [
            '!' => '!!',
            '%' => '!%',
            '_' => '!_',
        ]) . '%';
    }
}
