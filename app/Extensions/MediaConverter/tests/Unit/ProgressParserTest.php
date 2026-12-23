<?php

/**
 * Unit tests for the yt-dlp / ffmpeg progress line parsers.
 */

declare(strict_types=1);

use App\Extensions\MediaConverter\Services\ProgressParser;

it('reads the fraction of a yt-dlp progress line', function (string $line, ?float $expected): void {
    expect(ProgressParser::ytDlpFraction($line))->toBe($expected);
})->with([
    'exact total' => ['PXPROG:1500:3000:NA', 0.5],
    'estimated total' => ['PXPROG:500:NA:2000', 0.25],
    'total wins over estimate' => ['PXPROG:100:200:9999', 0.5],
    'finished' => ['PXPROG:3000:3000:NA', 1.0],
    'overshoot is capped' => ['PXPROG:4000:3000:NA', 1.0],
    'unknown size' => ['PXPROG:100:NA:NA', null],
    'zero size' => ['PXPROG:0:0:NA', null],
    'surrounding whitespace' => ["  PXPROG:1:4:NA\r", 0.25],
    'not a progress line' => ['[download] Destination: video.mp4', null],
    'empty line' => ['', null],
]);

it('reads ffmpeg progress time in microseconds', function (string $line, ?int $expected): void {
    expect(ProgressParser::ffmpegMicroseconds($line))->toBe($expected);
})->with([
    'out_time_us' => ['out_time_us=11991270', 11991270],
    'legacy out_time_ms (also microseconds)' => ['out_time_ms=5000000', 5000000],
    'not available yet' => ['out_time_us=N/A', null],
    'other key' => ['total_size=289788', null],
    'human readable time' => ['out_time=00:00:11.991270', null],
]);

it('reads the duration from the ffmpeg banner', function (): void {
    expect(ProgressParser::durationSeconds("Input #0, mov...\n  Duration: 00:03:21.45, start: 0.000000, bitrate: 71 kb/s"))->toBe(201.45)
        ->and(ProgressParser::durationSeconds('Duration: 01:00:00.00, start: 0'))->toBe(3600.0)
        ->and(ProgressParser::durationSeconds('Duration: N/A, bitrate: N/A'))->toBeNull()
        ->and(ProgressParser::durationSeconds('Duration: 00:00:00.00'))->toBeNull()
        ->and(ProgressParser::durationSeconds('no banner here'))->toBeNull();
});
