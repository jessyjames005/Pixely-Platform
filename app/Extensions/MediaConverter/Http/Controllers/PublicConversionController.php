<?php

declare(strict_types=1);

namespace App\Extensions\MediaConverter\Http\Controllers;

use App\Extensions\MediaConverter\Exceptions\ConversionException;
use App\Extensions\MediaConverter\Jobs\ConvertMedia;
use App\Extensions\MediaConverter\Models\Conversion;
use App\Extensions\MediaConverter\Services\SourceUrlPolicy;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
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
                'mimetypes:video/mp4,video/quicktime,video/webm,video/x-matroska',
                'max:' . (int) ceil((int) config('media-converter.max_source_bytes', 104857600) / 1024),
            ],
            'format' => ['required', Rule::in(['mp3', 'mp4'])],
            'quality' => ['required', Rule::in(['low', 'standard', 'high'])],
            'rights_confirmed' => ['accepted'],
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

        $uuid = (string) Str::uuid();
        $uploadedFile = $request->file('media_file');
        $sourcePath = null;
        $sourceMime = null;
        if ($uploadedFile !== null) {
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
            'status' => 'queued',
            'source_url' => $hasSourceUrl ? $validated['source_url'] : null,
            'source_disk' => $sourcePath !== null ? 'local' : null,
            'source_path' => $sourcePath,
            'source_mime' => $sourceMime,
            'format' => $validated['format'],
            'quality' => $validated['quality'],
            'rights_confirmed_at' => now(),
            'expires_at' => now()->addMinutes((int) config('media-converter.output_ttl_minutes', 60)),
        ]);

        try {
            ConvertMedia::dispatchSync($conversion->id);
        } catch (Throwable) {
            $conversion->update([
                'status' => 'failed',
                'error_code' => 'conversion_failed',
            ]);

            return response()->json([
                'code' => 'CONVERSION_FAILED',
                'message' => 'The conversion failed during processing.',
                'data' => $this->conversionPayload($conversion->fresh()),
            ], 503);
        }

        return response()->json([
            'data' => $this->conversionPayload($conversion->fresh()),
        ], 200);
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
            'pixely-converted.' . $conversion->format,
            [
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }

    /**
     * Check if yt-dlp and ffmpeg are available on the system.
     */
    public function systemStatus(): JsonResponse
    {
        $ytDlpBinary = config('media-converter.yt_dlp_binary', 'yt-dlp');
        $ytDlpAvailable = false;
        try {
            $process = new \Symfony\Component\Process\Process([$ytDlpBinary, '--version']);
            $process->run();
            $ytDlpAvailable = $process->isSuccessful();
        } catch (Throwable) {
            $ytDlpAvailable = false;
        }

        $ffmpegAvailable = false;
        try {
            $process = new \Symfony\Component\Process\Process(['ffmpeg', '-version']);
            $process->run();
            $ffmpegAvailable = $process->isSuccessful();
        } catch (Throwable) {
            $ffmpegAvailable = false;
        }

        return response()->json([
            'data' => [
                'yt_dlp_available' => $ytDlpAvailable,
                'ffmpeg_available' => $ffmpegAvailable,
            ],
        ]);
    }

    /**
     * Shape conversion status for the public API without leaking private paths.
     *
     * @return array<string, mixed>
     */
    private function conversionPayload(Conversion $conversion): array
    {
        return [
            'id' => $conversion->uuid,
            'status' => $conversion->status,
            'format' => $conversion->format,
            'quality' => $conversion->quality,
            'error_code' => $conversion->error_code,
            'expires_at' => $conversion->expires_at->toIso8601String(),
            'status_url' => url('/api/v1/public/media-converter/conversions/' . $conversion->uuid),
            'download_url' => $conversion->status === 'completed'
                ? url('/api/v1/public/media-converter/conversions/' . $conversion->uuid . '/download')
                : null,
        ];
    }
}
