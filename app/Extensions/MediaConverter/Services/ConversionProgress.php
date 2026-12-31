<?php

declare(strict_types=1);

namespace App\Extensions\MediaConverter\Services;

use Illuminate\Support\Facades\Cache;

/**
 * Live progress (0-100 %) of a running conversion.
 *
 * It lives in the cache, not in the database: the worker writes it often and a
 * row update per tick would be wasteful, while the web process only reads it
 * when a client polls. Values never go backwards and are written at most once
 * per percent point (and per half second) to keep the cache quiet.
 */
final class ConversionProgress
{
    public const PHASE_DOWNLOAD = 'download';

    public const PHASE_CONVERT = 'convert';

    private const TTL_SECONDS = 3600;

    private int $lastPercent = -1;

    private string $lastPhase = '';

    private float $lastWriteAt = 0.0;

    public function report(string $uuid, float $percent, string $phase): void
    {
        // 100 is reserved for the finished state, written by complete().
        $percent = (int) min(max(floor($percent), 0), 99);
        $percent = max($percent, $this->lastPercent);
        $now = microtime(true);

        $changed = $percent !== $this->lastPercent || $phase !== $this->lastPhase;

        if (! $changed || ($phase === $this->lastPhase && $now - $this->lastWriteAt < 0.5 && $percent < 99)) {
            return;
        }

        $this->lastPercent = $percent;
        $this->lastPhase = $phase;
        $this->lastWriteAt = $now;

        Cache::put(self::key($uuid), ['percent' => $percent, 'phase' => $phase], self::TTL_SECONDS);
    }

    public function complete(string $uuid): void
    {
        Cache::put(self::key($uuid), ['percent' => 100, 'phase' => 'done'], self::TTL_SECONDS);
    }

    /**
     * @return array{percent: int, phase: string}|null
     */
    public function snapshot(string $uuid): ?array
    {
        $value = Cache::get(self::key($uuid));

        return is_array($value) && isset($value['percent'], $value['phase'])
            ? ['percent' => (int) $value['percent'], 'phase' => (string) $value['phase']]
            : null;
    }

    private static function key(string $uuid): string
    {
        return 'media-converter:progress:' . $uuid;
    }
}
