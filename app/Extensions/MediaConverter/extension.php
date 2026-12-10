<?php

/**
 * Media Converter extension manifest.
 */

declare(strict_types=1);

return [
    'id' => 'media-converter',
    'name' => 'Media Converter',
    'version' => '1.0.0',
    'minimum_kernel_version' => '1.0.0',
    'surfaces' => ['api', 'public'],
    'requires' => [],
    'class' => App\Extensions\MediaConverter\MediaConverterExtension::class,
];
