<?php

declare(strict_types=1);

namespace Tests\Unit\Extensions\MediaConverter;

use App\Extensions\MediaConverter\Exceptions\ConversionException;
use App\Extensions\MediaConverter\Services\SourceUrlPolicy;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

/**
 * Tests for validating source URLs against allowlists and safety policies.
 */
final class SourceUrlPolicyTest extends TestCase
{
    /**
     * Ensure non-HTTPS schemes or unlisted hosts are rejected.
     */
    public function test_it_rejects_unlisted_or_insecure_hosts(): void
    {
        Config::set('media-converter.allowed_source_hosts', ['example.com']);

        $policy = new SourceUrlPolicy();

        $this->expectException(ConversionException::class);
        $policy->assertAllowed('http://example.com/video.mp4');
    }

    /**
     * Ensure invalid URL formats are rejected.
     */
    public function test_it_rejects_malformed_urls(): void
    {
        Config::set('media-converter.allowed_source_hosts', ['example.com']);

        $policy = new SourceUrlPolicy();

        $this->expectException(ConversionException::class);
        $policy->assertAllowed('not-a-url');
    }

    /**
     * Ensure YouTube and Dailymotion video platform URLs are allowed.
     */
    public function test_it_allows_video_platform_urls(): void
    {
        $policy = new SourceUrlPolicy();
        $ip = $policy->assertAllowed('https://youtu.be/Xnx81RyIK1Y');
        $this->assertSame('video-platform', $ip);

        $ip2 = $policy->assertAllowed('https://www.dailymotion.com/video/x12345');
        $this->assertSame('video-platform', $ip2);
    }
}
