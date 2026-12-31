<?php

declare(strict_types=1);

namespace App\Extensions\MediaConverter\Services;

use Illuminate\Support\Facades\Storage;

/**
 * Builds yt-dlp command lines and parses its search output.
 */
final class YtDlpCommand
{
    /**
     * Options shared by every yt-dlp call (metadata, download and search).
     *
     * With `$withProgress`, yt-dlp prints one machine-readable line per update
     * ("PXPROG:downloaded:total:estimate") that ProgressParser understands.
     *
     * @return list<string>
     */
    public static function base(bool $noPlaylist = true, bool $withProgress = false): array
    {
        $command = [(string) config('media-converter.yt_dlp_binary', 'yt-dlp')];

        if ($noPlaylist) {
            $command[] = '--no-playlist';
        }

        $command[] = '--no-warnings';

        if ($withProgress) {
            array_push(
                $command,
                '--newline',
                '--progress-template',
                'download:' . ProgressParser::YT_DLP_PREFIX . '%(progress.downloaded_bytes)s:%(progress.total_bytes)s:%(progress.total_bytes_estimate)s',
            );
        } else {
            $command[] = '--no-progress';
        }

        array_push(
            $command,
            '--cache-dir',
            Storage::disk('local')->path('media-converter/.yt-dlp-cache'),
        );

        // yt-dlp expects a real path here; a bare "ffmpeg" is resolved from PATH on its own.
        $ffmpegBinary = (string) config('media-converter.ffmpeg_binary', 'ffmpeg');
        if (str_contains($ffmpegBinary, '/')) {
            $command[] = '--ffmpeg-location';
            $command[] = $ffmpegBinary;
        }

        // Only Deno is enabled by default in yt-dlp; set e.g. "node" to use another runtime.
        $jsRuntimes = config('media-converter.yt_dlp_js_runtimes');
        if (is_string($jsRuntimes) && $jsRuntimes !== '') {
            $command[] = '--js-runtimes';
            $command[] = $jsRuntimes;
        }

        $cookiesFile = config('media-converter.yt_dlp_cookies_file');
        if (is_string($cookiesFile) && $cookiesFile !== '' && is_file($cookiesFile)) {
            $command[] = '--cookies';
            $command[] = $cookiesFile;
        }

        return $command;
    }

    /**
     * Turn `yt-dlp --flat-playlist --dump-json "ytsearchN:..."` output into display rows.
     *
     * Only the 11-character video id from yt-dlp is trusted: the watch URL and thumbnail
     * are rebuilt from it instead of echoing remote URLs back to the browser.
     *
     * @return list<array{id: string, title: string, channel: ?string, duration: ?int, thumbnail_url: string, url: string}>
     */
    public static function parseSearchOutput(string $output, int $limit = 6): array
    {
        $rows = [];
        $seen = [];

        foreach (preg_split('/\R/', $output) ?: [] as $line) {
            $info = json_decode(trim($line), true);
            if (! is_array($info)) {
                continue;
            }

            $id = $info['id'] ?? null;
            if (! is_string($id) || preg_match('/^[A-Za-z0-9_-]{11}$/', $id) !== 1 || isset($seen[$id])) {
                continue;
            }

            $title = MediaMetadata::clean($info['title'] ?? null, 200);
            if ($title === null) {
                continue;
            }

            $seen[$id] = true;
            $rows[] = [
                'id' => $id,
                'title' => $title,
                'channel' => MediaMetadata::clean($info['channel'] ?? $info['uploader'] ?? null, 100),
                'duration' => is_numeric($info['duration'] ?? null) ? (int) $info['duration'] : null,
                'thumbnail_url' => 'https://i.ytimg.com/vi/' . $id . '/mqdefault.jpg',
                'url' => 'https://www.youtube.com/watch?v=' . $id,
            ];

            if (count($rows) >= $limit) {
                break;
            }
        }

        return $rows;
    }
}
