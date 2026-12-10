<?php

declare(strict_types=1);

namespace App\Extensions\MediaConverter\Services;

use App\Extensions\MediaConverter\Exceptions\ConversionException;
use App\Extensions\MediaConverter\Models\Conversion;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Downloads an approved direct source and creates a short-lived MP3 or MP4.
 */
final class ConversionProcessor
{
    /**
     * Video and audio containers accepted as conversion sources.
     */
    public const SUPPORTED_MIMES = [
        'video/mp4',
        'video/quicktime',
        'video/webm',
        'video/x-matroska',
        'audio/mpeg',
        'audio/mp3',
        'audio/mp4',
        'audio/x-m4a',
        'audio/aac',
        'audio/x-wav',
        'audio/wav',
        'audio/ogg',
        'audio/webm',
        'audio/flac',
        'audio/x-flac',
    ];

    private const AUDIO_BITRATES = [
        'low' => '128k',
        'standard' => '192k',
        'high' => '320k',
    ];

    private const VIDEO_HEIGHTS = [
        'low' => 480,
        'standard' => 720,
        'high' => 1080,
    ];

    /**
     * Inject the same URL policy used at request time for worker-side rechecks.
     */
    public function __construct(
        private readonly SourceUrlPolicy $sourceUrlPolicy,
    ) {
    }

    /**
     * Convert one source and persist only the output metadata.
     */
    public function process(Conversion $conversion): void
    {
        $sourcePath = null;
        $outputPath = null;

        try {
            $sourcePath = $this->resolveSource($conversion);
            $outputPath = $this->outputPath($conversion);
            $this->runFfmpeg($conversion, $sourcePath, $outputPath);

            if (! is_file($outputPath) || filesize($outputPath) === 0) {
                throw new ConversionException('conversion_output_missing');
            }
            @chmod($outputPath, 0664);

            $conversion->update([
                'status' => 'completed',
                'output_disk' => 'local',
                'output_path' => 'media-converter/output/' . $conversion->uuid . '.' . $conversion->format,
                'error_code' => null,
            ]);
        } catch (ConversionException $exception) {
            if ($outputPath !== null && is_file($outputPath)) {
                @unlink($outputPath);
            }
            $conversion->update([
                'status' => 'failed',
                'error_code' => $exception->errorCode,
            ]);
        } catch (Throwable $exception) {
            Log::error('media-converter: unexpected failure', [
                'conversion' => $conversion->uuid,
                'message' => $exception->getMessage(),
            ]);
            if ($outputPath !== null && is_file($outputPath)) {
                @unlink($outputPath);
            }
            $conversion->update([
                'status' => 'failed',
                'error_code' => 'conversion_failed',
            ]);
        } finally {
            if ($sourcePath !== null && is_file($sourcePath)) {
                @unlink($sourcePath);
            }
            if ($conversion->source_path !== null) {
                Storage::disk($conversion->source_disk ?? 'local')->delete($conversion->source_path);
            }
        }
    }

    /**
     * Resolve an uploaded private file or fetch a reviewed direct-media URL.
     */
    private function resolveSource(Conversion $conversion): string
    {
        if ($conversion->source_path !== null) {
            $path = Storage::disk($conversion->source_disk ?? 'local')->path($conversion->source_path);
            if (! is_file($path)) {
                throw new ConversionException('source_file_missing');
            }
            $this->assertSupportedMedia($path, $conversion->format);
            return $path;
        }

        if ($conversion->source_url === null) {
            throw new ConversionException('source_missing');
        }

        $sourceHost = strtolower((string) parse_url($conversion->source_url, PHP_URL_HOST));
        $isPlatform = $this->sourceUrlPolicy->isVideoPlatform($sourceHost);

        $sourceIp = $this->sourceUrlPolicy->assertAllowed($conversion->source_url);

        $path = Storage::disk('local')->path('media-converter/source/' . $conversion->uuid . '.input');
        $directory = dirname($path);
        if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
            throw new ConversionException('source_storage_unavailable');
        }

        $maxBytes = (int) config('media-converter.max_source_bytes', 104857600);

        if ($isPlatform) {
            $this->fetchMetadata($conversion);

            $outputTemplate = dirname($path) . '/' . $conversion->uuid . '.%(ext)s';
            $command = array_merge($this->ytDlpBaseCommand(), [
                '--max-filesize', (string) $maxBytes,
                // Prefer a merged MP4 (up to 1080p); fall back to the best single file.
                '-f', 'bv*[height<=1080]+ba/b[height<=1080]/b',
                // Prefer MP4/M4A streams (H.264 + AAC) so merging into MP4 never needs a re-encode.
                '-S', 'ext:mp4:m4a',
                '--merge-output-format', 'mp4',
                '-o', $outputTemplate,
                '--',
                $conversion->source_url,
            ]);

            $process = new Process($command, null, ['HOME' => sys_get_temp_dir()]);
            $process->setTimeout((float) config('media-converter.max_conversion_seconds', 900));

            try {
                $process->mustRun();
            } catch (Throwable $exception) {
                // Keep the real yt-dlp reason in the logs only; clients get a safe code.
                Log::warning('media-converter: yt-dlp failed', [
                    'conversion' => $conversion->uuid,
                    'stderr' => mb_substr($process->getErrorOutput() ?: $exception->getMessage(), 0, 2000),
                ]);
                foreach (glob(dirname($path) . '/' . $conversion->uuid . '.*') ?: [] as $leftover) {
                    @unlink($leftover);
                }
                throw new ConversionException('source_unavailable');
            }

            $downloadedFiles = glob(dirname($path) . '/' . $conversion->uuid . '.*');
            $downloadedFile = null;
            foreach (is_array($downloadedFiles) ? $downloadedFiles : [] as $file) {
                if ($file !== $path && ! str_ends_with($file, '.input')) {
                    $downloadedFile = $file;
                    break;
                }
            }

            if ($downloadedFile === null || ! is_file($downloadedFile)) {
                @unlink($path);
                throw new ConversionException('source_unavailable');
            }

            if (@rename($downloadedFile, $path) === false) {
                @unlink($downloadedFile);
                @unlink($path);
                throw new ConversionException('source_storage_unavailable');
            }
        } else {
            try {
                $response = Http::timeout(30)
                    ->withOptions([
                        // Reject redirects to prevent a trusted host forwarding to a private address.
                        'allow_redirects' => false,
                        // Pin the reviewed public address while preserving the original HTTPS host.
                        'curl' => [CURLOPT_RESOLVE => [$sourceHost . ':443:' . $sourceIp]],
                        'sink' => $path,
                        'progress' => static function (int|float|null $downloadTotal, int|float $downloaded) use ($maxBytes): void {
                            if ($downloaded > $maxBytes) {
                                throw new ConversionException('source_too_large');
                            }
                        },
                    ])
                    ->get($conversion->source_url);
            } catch (ConversionException $exception) {
                @unlink($path);
                throw $exception;
            } catch (Throwable) {
                @unlink($path);
                throw new ConversionException('source_unavailable');
            }

            if (! $response->successful()) {
                @unlink($path);
                throw new ConversionException('source_unavailable');
            }

            if (! is_file($path) || filesize($path) > $maxBytes) {
                @unlink($path);
                throw new ConversionException('source_too_large');
            }
        }

        try {
            $this->assertSupportedMedia($path, $conversion->format);
        } catch (Throwable $exception) {
            @unlink($path);
            throw $exception;
        }
        return $path;
    }

    /**
     * Options shared by every yt-dlp call (metadata and download).
     *
     * @return list<string>
     */
    private function ytDlpBaseCommand(): array
    {
        $command = [
            (string) config('media-converter.yt_dlp_binary', 'yt-dlp'),
            '--no-playlist',
            '--no-warnings',
            '--no-progress',
            '--cache-dir', Storage::disk('local')->path('media-converter/.yt-dlp-cache'),
        ];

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
     * Read title, artist and thumbnail before downloading so the UI can show them early.
     *
     * Best effort: a failure here never fails the conversion, the download step reports real errors.
     */
    private function fetchMetadata(Conversion $conversion): void
    {
        $command = array_merge($this->ytDlpBaseCommand(), [
            '--skip-download',
            '--dump-single-json',
            '--',
            (string) $conversion->source_url,
        ]);

        $process = new Process($command, null, ['HOME' => sys_get_temp_dir()]);
        $process->setTimeout(60);

        try {
            $process->mustRun();
            $info = json_decode($process->getOutput(), true);
            if (! is_array($info)) {
                return;
            }

            $conversion->update(MediaMetadata::fromYtDlp($info));
        } catch (Throwable $exception) {
            Log::info('media-converter: metadata lookup failed', [
                'conversion' => $conversion->uuid,
                'stderr' => mb_substr($process->getErrorOutput() ?: $exception->getMessage(), 0, 1000),
            ]);
        }
    }

    /**
     * Reject files whose detected MIME type is not a supported video container.
     */
    private function assertSupportedMedia(string $path, ?string $format = null): void
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);

        if (! is_string($mime) || ! in_array($mime, self::SUPPORTED_MIMES, true)) {
            throw new ConversionException('source_type_unsupported');
        }

        // An audio-only source cannot be turned into a video file.
        if ($format === 'mp4' && str_starts_with($mime, 'audio/')) {
            throw new ConversionException('source_has_no_video');
        }
    }

    /**
     * Build the private output path without user-supplied filename data.
     */
    private function outputPath(Conversion $conversion): string
    {
        $path = Storage::disk('local')->path(
            'media-converter/output/' . $conversion->uuid . '.' . $conversion->format,
        );
        $directory = dirname($path);
        if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
            throw new ConversionException('output_storage_unavailable');
        }
        // The queue worker and the web process may run as different users: keep the
        // output directories traversable so the download endpoint can read the file.
        foreach ([dirname($directory), $directory] as $dir) {
            @chmod($dir, 0775);
        }

        return $path;
    }

    /**
     * Convert with an argument-array process to avoid shell interpolation.
     */
    private function runFfmpeg(Conversion $conversion, string $sourcePath, string $outputPath): void
    {
        $command = [
            (string) config('media-converter.ffmpeg_binary', 'ffmpeg'),
            '-nostdin',
            '-hide_banner',
            '-loglevel',
            'error',
            '-y',
            '-i',
            $sourcePath,
        ];

        // Embed what we know so players show the right title and artist.
        foreach (['title' => $conversion->title, 'artist' => $conversion->artist] as $key => $value) {
            if (is_string($value) && $value !== '') {
                $command[] = '-metadata';
                $command[] = $key . '=' . $value;
            }
        }

        if ($conversion->format === 'mp3') {
            $command = array_merge($command, [
                '-vn',
                '-codec:a',
                'libmp3lame',
                '-b:a',
                self::AUDIO_BITRATES[$conversion->quality] ?? self::AUDIO_BITRATES['standard'],
            ]);
        } else {
            $height = self::VIDEO_HEIGHTS[$conversion->quality] ?? self::VIDEO_HEIGHTS['standard'];
            $command = array_merge($command, [
                '-map',
                '0:v:0',
                '-map',
                '0:a:0?',
                '-c:v',
                'libx264',
                '-preset',
                'veryfast',
                '-crf',
                $conversion->quality === 'high' ? '20' : '24',
                '-vf',
                'scale=-2:min(ih\\,' . $height . ')',
                '-c:a',
                'aac',
                '-b:a',
                '192k',
                '-movflags',
                '+faststart',
            ]);
        }

        $command[] = $outputPath;
        $process = new Process($command);
        $process->setTimeout((float) config('media-converter.max_conversion_seconds', 900));

        try {
            $process->mustRun();
        } catch (Throwable $exception) {
            Log::warning('media-converter: ffmpeg failed', [
                'conversion' => $conversion->uuid,
                'stderr' => mb_substr($process->getErrorOutput() ?: $exception->getMessage(), 0, 2000),
            ]);
            throw new ConversionException('conversion_failed');
        }
    }
}
