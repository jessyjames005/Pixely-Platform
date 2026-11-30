<?php

/**
 * Unit test for Lyrics extension manifest and configuration.
 */

declare(strict_types=1);

use App\Extensions\Lyrics\LyricsExtension;

it('declares the lyrics extension manifest correctly', function (): void {
    $manifest = (new LyricsExtension())->manifest();

    expect($manifest->id)->toBe('lyrics')
        ->and($manifest->name)->toBe('Lyrics')
        ->and($manifest->minimum_kernel_version)->toBe('1.0.0');
});
