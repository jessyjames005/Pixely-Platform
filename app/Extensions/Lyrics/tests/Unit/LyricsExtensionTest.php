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

it('keeps the public lyrics provider allowlist empty by default', function (): void {
    // Public exposure requires an explicit runtime setting after rights review.
    $extension = new LyricsExtension();

    expect($extension->defaultConfiguration()['public_provider_allowlist'])->toBe([])
        ->and($extension->settings()['public_provider_allowlist']['options'])->toBe(['lrclib', 'netease', 'lyricsovh']);
});
