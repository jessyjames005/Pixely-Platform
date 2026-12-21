<?php

declare(strict_types=1);

namespace App\Extensions\MediaConverter\Http\Controllers;

use App\Extensions\MediaConverter\Exceptions\ConversionException;
use App\Extensions\MediaConverter\Jobs\ConvertMedia;
use App\Extensions\MediaConverter\Models\Conversion;
use App\Extensions\MediaConverter\Services\ConversionProcessor;
use App\Extensions\MediaConverter\Services\ConversionProgress;
use App\Extensions\MediaConverter\Services\MediaMetadata;
use App\Extensions\MediaConverter\Services\SourceUrlPolicy;
use App\Extensions\MediaConverter\Services\YtDlpCommand;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Creates, reports and downloads short-lived public conversions.
 */
#[Group('Media Converter', weight: 12)]
final class PublicConversionController
{
    /**
     * Validate an allowed source, create a conversion record and queue work.
     */
    public function create(Request $request, SourceUrlPolicy $sourceUrlPolicy): JsonResponse
    {
        $validated = $request->validate([
            'source_url' => ['nullable', 'required_without:media_file', 'url', 'max:2048'],
            'media_file' => [
                'nullable',
                'required_without:source_url',
                'file',
                'mimetypes:' . implode(',', ConversionProcessor::SUPPORTED_MIMES),
                'max:' . (int) ceil((int) config('media-converter.max_source_bytes', 104857600) / 1024),
            ],
            'format' => ['required', Rule::in(['mp3', 'mp4'])],
            'quality' => ['required', Rule::in(['low', 'standard', 'high'])],
            'rights_confirmed' => ['accepted'],
            'batch_id' => ['nullable', 'uuid'],
        ]);

        $hasSourceUrl = is_string($validated['source_url'] ?? null)
            && $validated['source_url'] !== '';
        $hasUploadedFile = $request->hasFile('media_file');
        if ($hasSourceUrl === $hasUploadedFile) {
            throw ValidationException::withMessages([
                'source' => ['Provide exactly one direct media URL or uploaded file.'],
            ]);
        }

        if ($hasSourceUrl) {
            try {
                $sourceUrlPolicy->assertAllowed((string) $validated['source_url']);
            } catch (ConversionException $exception) {
                return response()->json([
                    'code' => $exception->errorCode,
                    'message' => 'This direct media source is not allowed.',
                ], 422);
            }
        }

        // The batch id is client-generated (an unguessable UUID acts as the capability);
        // the item limit is enforced here so it cannot be bypassed from the browser.
        $batchId = $validated['batch_id'] ?? null;
        $maxBatchItems = (int) config('media-converter.max_batch_items', 5);
        if ($batchId !== null && Conversion::query()->where('batch_id', $batchId)->count() >= $maxBatchItems) {
            return response()->json([
                'code' => 'batch_limit_reached',
                'message' => 'This batch already holds the maximum number of items.',
            ], 422);
        }

        $uuid = (string) Str::uuid();
        $uploadedFile = $request->file('media_file');
        $sourcePath = null;
        $sourceMime = null;
        $uploadTitle = null;
        $uploadName = null;
        if ($uploadedFile !== null) {
            // An uploaded file is named after itself; there is no remote metadata to read.
            $originalStem = pathinfo($uploadedFile->getClientOriginalName(), PATHINFO_FILENAME);
            $uploadTitle = MediaMetadata::clean($originalStem, 300);
            $uploadName = MediaMetadata::sanitizeFilename($originalStem);

            $extension = $uploadedFile->guessExtension() ?? 'bin';
            $sourcePath = $uploadedFile->storeAs(
                'media-converter/source',
                $uuid . '.' . $extension,
                'local',
            );
            if ($sourcePath === false) {
                return response()->json([
                    'code' => 'SOURCE_STORAGE_UNAVAILABLE',
                    'message' => 'The uploaded source could not be stored.',
                ], 503);
            }
            $sourceMime = $uploadedFile->getMimeType();
        }

        $conversion = Conversion::query()->create([
            'uuid' => $uuid,
            'user_id' => $request->user()?->getKey(),
            'batch_id' => $batchId,
            'status' => 'queued',
            'source_url' => $hasSourceUrl ? $validated['source_url'] : null,
            'source_disk' => $sourcePath !== null ? 'local' : null,
            'source_path' => $sourcePath,
            'source_mime' => $sourceMime,
            'format' => $validated['format'],
            'quality' => $validated['quality'],
            'title' => $uploadTitle,
            'download_name' => $uploadName,
            'rights_confirmed_at' => now(),
            'expires_at' => now()->addMinutes((int) config('media-converter.output_ttl_minutes', 60)),
        ]);

        try {
            ConvertMedia::dispatch($conversion->id)->onQueue('media-converter');
        } catch (Throwable) {
            $conversion->update([
                'status' => 'failed',
                'error_code' => 'queue_unavailable',
            ]);

            return response()->json([
                'code' => 'QUEUE_UNAVAILABLE',
                'message' => 'The conversion queue is temporarily unavailable.',
                'data' => $this->conversionPayload($conversion->fresh()),
            ], 503);
        }

        return response()->json([
            'data' => $this->conversionPayload($conversion->fresh()),
        ], 202);
    }

    /**
     * Return a minimal status payload without exposing private source details.
     */
    public function status(string $uuid): JsonResponse
    {
        $conversion = Conversion::query()->where('uuid', $uuid)->first();
        if (! $conversion) {
            return response()->json([
                'code' => 'CONVERSION_NOT_FOUND',
                'message' => 'The conversion was not found.',
            ], 404);
        }

        if ($conversion->expires_at->isPast()) {
            return response()->json([
                'code' => 'CONVERSION_EXPIRED',
                'message' => 'The conversion has expired.',
            ], 410);
        }

        return response()->json(['data' => $this->conversionPayload($conversion)]);
    }

    /**
     * Stream the finished file from this API host without an external redirect.
     */
    public function download(string $uuid): JsonResponse|StreamedResponse
    {
        $conversion = Conversion::query()->where('uuid', $uuid)->first();
        if (! $conversion) {
            return response()->json([
                'code' => 'CONVERSION_NOT_FOUND',
                'message' => 'The conversion was not found.',
            ], 404);
        }

        if ($conversion->expires_at->isPast()) {
            return response()->json([
                'code' => 'CONVERSION_EXPIRED',
                'message' => 'The conversion has expired.',
            ], 410);
        }

        if (
            $conversion->status !== 'completed'
            || $conversion->output_path === null
            || ! Storage::disk($conversion->output_disk ?? 'local')->exists($conversion->output_path)
        ) {
            return response()->json([
                'code' => 'CONVERSION_NOT_READY',
                'message' => 'The converted file is not ready for download.',
            ], 409);
        }

        return Storage::disk($conversion->output_disk ?? 'local')->download(
            $conversion->output_path,
            $this->downloadFilename($conversion),
            [
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }

    /**
     * List every conversion of a batch so the client can poll one endpoint.
     */
    public function batchStatus(string $uuid): JsonResponse
    {
        $conversions = Conversion::query()->where('batch_id', $uuid)->orderBy('id')->get();
        if ($conversions->isEmpty()) {
            return response()->json([
                'code' => 'BATCH_NOT_FOUND',
                'message' => 'The batch was not found.',
            ], 404);
        }

        return response()->json(['data' => [
            'id' => $uuid,
            'conversions' => $conversions->map(fn (Conversion $conversion): array => $this->conversionPayload($conversion))->all(),
        ]]);
    }

    /**
     * Zip every finished file of a batch.
     *
     * Audio/video is already compressed, so entries are stored without recompression.
     */
    public function batchDownload(string $uuid): JsonResponse|BinaryFileResponse
    {
        $conversions = Conversion::query()->where('batch_id', $uuid)->orderBy('id')->get();
        if ($conversions->isEmpty()) {
            return response()->json([
                'code' => 'BATCH_NOT_FOUND',
                'message' => 'The batch was not found.',
            ], 404);
        }

        $pending = $conversions->contains(
            fn (Conversion $conversion): bool => in_array($conversion->status, ['queued', 'processing'], true)
                && ! $conversion->expires_at->isPast(),
        );
        if ($pending) {
            return response()->json([
                'code' => 'BATCH_NOT_READY',
                'message' => 'Some conversions are still running.',
            ], 409);
        }

        $ready = $conversions->filter(
            fn (Conversion $conversion): bool => $conversion->status === 'completed'
                && ! $conversion->expires_at->isPast()
                && $conversion->output_path !== null
                && Storage::disk($conversion->output_disk ?? 'local')->exists($conversion->output_path),
        );
        if ($ready->isEmpty()) {
            return response()->json([
                'code' => 'BATCH_NOTHING_TO_DOWNLOAD',
                'message' => 'No converted file is available for this batch.',
            ], 409);
        }

        $zipPath = tempnam(sys_get_temp_dir(), 'pixely-zip-');
        $zip = new \ZipArchive();
        if ($zipPath === false || $zip->open($zipPath, \ZipArchive::OVERWRITE) !== true) {
            return response()->json([
                'code' => 'BATCH_ARCHIVE_FAILED',
                'message' => 'The archive could not be created.',
            ], 500);
        }

        $usedNames = [];
        foreach ($ready as $conversion) {
            $entryName = $this->uniqueEntryName($this->downloadFilename($conversion), $usedNames);
            $zip->addFile(Storage::disk($conversion->output_disk ?? 'local')->path((string) $conversion->output_path), $entryName);
            $zip->setCompressionName($entryName, \ZipArchive::CM_STORE);
        }
        $zip->close();

        return response()->download($zipPath, 'Pixely-Converter.zip', [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Avoid two zip entries sharing a name ("Song.mp3", "Song (2).mp3").
     *
     * @param  array<string, true>  $used
     */
    private function uniqueEntryName(string $name, array &$used): string
    {
        $extension = pathinfo($name, PATHINFO_EXTENSION);
        $stem = pathinfo($name, PATHINFO_FILENAME);
        $candidate = $name;
        $counter = 2;

        while (isset($used[mb_strtolower($candidate)])) {
            $candidate = $stem . ' (' . $counter++ . ')' . ($extension !== '' ? '.' . $extension : '');
        }

        $used[mb_strtolower($candidate)] = true;

        return $candidate;
    }

    /**
     * Search YouTube by keywords so the user can pick videos to add to the batch.
     *
     * Results are cached for ten minutes: the endpoint is public and spawns yt-dlp.
     */
    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ]);
        $query = trim((string) preg_replace('/\s+/u', ' ', $validated['q']));

        try {
            $results = Cache::remember(
                'media-converter.search.' . sha1(mb_strtolower($query)),
                600,
                function () use ($query): array {
                    // The query is one argv element after "ytsearchN:", never interpreted by a shell.
                    $process = new Process(
                        array_merge(YtDlpCommand::base(false), [
                            '--flat-playlist',
                            '--skip-download',
                            '--dump-json',
                            '--',
                            'ytsearch6:' . $query,
                        ]),
                        null,
                        ['HOME' => sys_get_temp_dir()],
                    );
                    $process->setTimeout(30);
                    $process->mustRun();

                    return YtDlpCommand::parseSearchOutput($process->getOutput(), 6);
                },
            );
        } catch (Throwable $exception) {
            Log::info('media-converter: search failed', ['message' => mb_substr($exception->getMessage(), 0, 500)]);

            return response()->json([
                'code' => 'search_unavailable',
                'message' => 'The search is temporarily unavailable.',
            ], 503);
        }

        return response()->json(['data' => $results]);
    }

    /**
     * Report whether yt-dlp and ffmpeg can be executed by this application.
     *
     * Cached briefly because the endpoint is public and spawns two processes.
     */
    public function systemStatus(): JsonResponse
    {
        $data = Cache::remember('media-converter.system-status', 60, function (): array {
            return [
                'yt_dlp_available' => $this->binaryWorks((string) config('media-converter.yt_dlp_binary', 'yt-dlp'), '--version'),
                'ffmpeg_available' => $this->binaryWorks((string) config('media-converter.ffmpeg_binary', 'ffmpeg'), '-version'),
                'max_batch_items' => (int) config('media-converter.max_batch_items', 5),
            ];
        });

        return response()->json(['data' => $data]);
    }

    /**
     * Run a binary with a version flag and report whether it exits successfully.
     */
    private function binaryWorks(string $binary, string $flag): bool
    {
        try {
            $process = new Process([$binary, $flag]);
            $process->setTimeout(10);
            $process->run();

            return $process->isSuccessful();
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Shape conversion status for the public API without leaking private paths.
     *
     * @return array<string, mixed>
     */
    private function conversionPayload(Conversion $conversion): array
    {
        $status = $conversion->expires_at->isPast() && $conversion->status !== 'failed' ? 'expired' : $conversion->status;
        [$progress, $phase] = $this->progressFor($conversion, $status);

        return [
            'id' => $conversion->uuid,
            'batch_id' => $conversion->batch_id,
            'status' => $status,
            'progress' => $progress,
            'phase' => $phase,
            'format' => $conversion->format,
            'quality' => $conversion->quality,
            'error_code' => $conversion->error_code,
            'title' => $conversion->title,
            'artist' => $conversion->artist,
            'thumbnail_url' => $conversion->thumbnail_url,
            'filename' => $this->downloadFilename($conversion),
            'expires_at' => $conversion->expires_at->toIso8601String(),
            'status_url' => url('/api/v1/public/media-converter/conversions/' . $conversion->uuid),
            'download_url' => $conversion->status === 'completed'
                ? url('/api/v1/public/media-converter/conversions/' . $conversion->uuid . '/download')
                : null,
        ];
    }

    /**
     * Live progress for a running conversion: 0 % while queued, 100 % when done,
     * the worker's last report in between (null when nothing was reported yet).
     *
     * @return array{0: int|null, 1: string|null}
     */
    private function progressFor(Conversion $conversion, string $status): array
    {
        return match ($status) {
            'queued' => [0, 'queued'],
            'completed' => [100, 'done'],
            'processing' => ($snapshot = app(ConversionProgress::class)->snapshot($conversion->uuid)) !== null
                ? [$snapshot['percent'], $snapshot['phase']]
                : [0, 'download'],
            default => [null, null],
        };
    }

    /**
     * "Artist - Title.mp3" when known, otherwise a neutral default name.
     */
    private function downloadFilename(Conversion $conversion): string
    {
        $base = $conversion->download_name !== null && $conversion->download_name !== ''
            ? $conversion->download_name
            : MediaMetadata::fallbackName();

        return $base . '.' . $conversion->format;
    }
}
