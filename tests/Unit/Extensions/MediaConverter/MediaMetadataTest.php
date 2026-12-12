<?php

declare(strict_types=1);

namespace Tests\Unit\Extensions\MediaConverter;

use App\Extensions\MediaConverter\Services\MediaMetadata;
use Tests\TestCase;

/**
 * Tests for display metadata and download file naming.
 */
final class MediaMetadataTest extends TestCase
{
    /**
     * A music track with artist and track is named "Artist - Track".
     */
    public function test_it_names_music_tracks_artist_dash_track(): void
    {
        $meta = MediaMetadata::fromYtDlp([
            'title' => 'Bobby - Les oiseaux (Clip officiel)',
            'artist' => 'Bobby',
            'track' => 'Les oiseaux',
            'channel' => 'Bobby - Topic',
            'thumbnail' => 'https://i.ytimg.com/vi/abc/maxresdefault.jpg',
        ]);

        $this->assertSame('Les oiseaux', $meta['title']);
        $this->assertSame('Bobby', $meta['artist']);
        $this->assertSame('Bobby - Les oiseaux', $meta['download_name']);
        $this->assertSame('https://i.ytimg.com/vi/abc/maxresdefault.jpg', $meta['thumbnail_url']);
    }

    /**
     * Without track metadata the video title is used and the channel is shown as artist.
     */
    public function test_it_falls_back_to_the_video_title(): void
    {
        $meta = MediaMetadata::fromYtDlp([
            'title' => 'Bobby - Les oiseaux',
            'uploader' => 'Bobby - Topic',
        ]);

        $this->assertSame('Bobby - Les oiseaux', $meta['title']);
        $this->assertSame('Bobby', $meta['artist']);
        $this->assertSame('Bobby - Les oiseaux', $meta['download_name']);
    }

    /**
     * File names never contain path separators or characters rejected by common systems.
     */
    public function test_it_sanitizes_file_names(): void
    {
        $this->assertSame('AC-DC - Back in Black', MediaMetadata::sanitizeFilename('AC/DC - Back: in "Black"?'));
        $this->assertNull(MediaMetadata::sanitizeFilename('  ...  '));
    }

    /**
     * Only HTTPS thumbnails are exposed.
     */
    public function test_it_drops_non_https_thumbnails(): void
    {
        $meta = MediaMetadata::fromYtDlp(['title' => 'x', 'thumbnail' => 'http://example.com/a.jpg']);

        $this->assertNull($meta['thumbnail_url']);
    }
}
