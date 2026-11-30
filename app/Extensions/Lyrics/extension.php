<?php

/**
 * Lyrics extension manifest (inspired by Lyrica multi-provider lyrics aggregation).
 */

declare(strict_types=1);

use App\Extensions\Lyrics\LyricsExtension;

return [
    'id' => 'lyrics',
    'name' => 'Lyrics',
    'version' => '1.0.0',
    'minimum_kernel_version' => '1.0.0',
    'surfaces' => ['admin', 'api', 'public'],
    'requires' => ['files'],
    'class' => LyricsExtension::class,
];
