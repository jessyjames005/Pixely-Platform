<?php

declare(strict_types=1);

namespace Tests\Unit\Extensions\MediaConverter;

use App\Extensions\MediaConverter\Services\YtDlpCommand;
use Tests\TestCase;

/**
 * Tests for yt-dlp search output parsing.
 */
final class YtDlpCommandTest extends TestCase
{
    /**
     * Rows are rebuilt from the video id; invalid, duplicate and untitled entries are skipped.
     */
    public function test_it_parses_search_output_safely(): void
    {
        $output = implode("\n", [
            json_encode(['id' => 'H4xyNDmctWA', 'title' => 'Les oiseaux', 'channel' => 'Bobby', 'duration' => 215, 'url' => 'https://evil.test/x']),
            json_encode(['id' => 'H4xyNDmctWA', 'title' => 'Duplicate']),
            json_encode(['id' => 'too-short', 'title' => 'Bad id']),
            json_encode(['id' => 'abcdefghijk', 'title' => '   ']),
            'not json',
            json_encode(['id' => 'ABCDEFGHIJK', 'title' => 'Second', 'uploader' => 'Chaîne']),
        ]);

        $rows = YtDlpCommand::parseSearchOutput($output);

        $this->assertCount(2, $rows);
        $this->assertSame('https://www.youtube.com/watch?v=H4xyNDmctWA', $rows[0]['url']);
        $this->assertSame('https://i.ytimg.com/vi/H4xyNDmctWA/mqdefault.jpg', $rows[0]['thumbnail_url']);
        $this->assertSame(215, $rows[0]['duration']);
        $this->assertSame('Chaîne', $rows[1]['channel']);
        $this->assertNull($rows[1]['duration']);
    }

    /**
     * The result list never exceeds the requested limit.
     */
    public function test_it_respects_the_limit(): void
    {
        $lines = [];
        foreach (['aaaaaaaaaaa', 'bbbbbbbbbbb', 'ccccccccccc'] as $id) {
            $lines[] = json_encode(['id' => $id, 'title' => 'Video ' . $id]);
        }

        $this->assertCount(2, YtDlpCommand::parseSearchOutput(implode("\n", $lines), 2));
    }
}
