<?php

declare(strict_types=1);

namespace App\Extensions\MediaConverter\Http\Controllers;

use App\Extensions\MediaConverter\Models\Conversion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The recent conversions of the signed-in user (their "Conversions" history).
 */
final class UserConversionController
{
    private const LIMIT = 50;

    public function index(Request $request): JsonResponse
    {
        $conversions = Conversion::query()
            ->where('user_id', $request->user()->getKey())
            ->latest('created_at')
            ->latest('id')
            ->limit(self::LIMIT)
            ->get()
            ->map(static function (Conversion $conversion): array {
                $expired = $conversion->expires_at->isPast();
                $status = $expired && $conversion->status !== 'failed' ? 'expired' : $conversion->status;

                return [
                    'id' => $conversion->uuid,
                    'status' => $status,
                    'format' => $conversion->format,
                    'title' => $conversion->title,
                    'artist' => $conversion->artist,
                    'thumbnail_url' => $conversion->thumbnail_url,
                    'error_code' => $conversion->error_code,
                    'created_at' => $conversion->created_at->toIso8601String(),
                    'expires_at' => $conversion->expires_at->toIso8601String(),
                    // A file can only be downloaded while it still exists.
                    'download_url' => $status === 'completed'
                        ? url('/api/v1/public/media-converter/conversions/' . $conversion->uuid . '/download')
                        : null,
                ];
            });

        return response()->json(['data' => $conversions]);
    }
}
