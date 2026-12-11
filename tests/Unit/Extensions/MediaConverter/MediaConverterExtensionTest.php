<?php

declare(strict_types=1);

namespace Tests\Unit\Extensions\MediaConverter;

use App\Extensions\MediaConverter\MediaConverterExtension;
use PHPUnit\Framework\TestCase;

/**
 * Tests for the Media Converter extension manifest and route configuration.
 */
final class MediaConverterExtensionTest extends TestCase
{
    /**
     * Ensure the extension exposes a valid manifest with correct capabilities.
     */
    public function test_it_returns_a_valid_manifest(): void
    {
        $extension = new MediaConverterExtension();
        $manifest = $extension->manifest();

        $this->assertSame('media-converter', $manifest->id);
        $this->assertSame('Media Converter', $manifest->name);
        $this->assertSame('1.0.0', $manifest->version);
        $this->assertSame(MediaConverterExtension::class, $manifest->class);
        $this->assertSame(['api', 'public'], $manifest->surfaces);
    }

    /**
     * Ensure the extension registers its API route file.
     */
    public function test_it_registers_api_routes(): void
    {
        $extension = new MediaConverterExtension();
        $routes = $extension->routes();

        $this->assertCount(1, $routes);
        $this->assertSame('app/Extensions/MediaConverter/API/routes.php', $routes[0]['file']);
    }
}
