<?php

declare(strict_types=1);

namespace App\Extensions\Lyrics\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Extra sources tried after LRCLIB, only when an administrator has approved them. */
final class FallbackLyricsProviders
{
    public const NAMES = ['netease', 'lyricsovh'];

    /** @return ?array{lyrics:string,synced:string} */
    public function find(string $provider, string $artist, string $title): ?array
    {
        try {
            return $provider === 'netease' ? $this->netease($artist, $title) : $this->lyricsOvh($artist, $title);
        } catch (Throwable $exception) {
            Log::warning('Lyrics provider failed.', ['provider' => $provider, 'exception' => $exception::class]);

            return null;
        }
    }

    private function lyricsOvh(string $artist, string $title): ?array
    {
        $response = Http::connectTimeout(2)->timeout(5)
            ->get('https://api.lyrics.ovh/v1/' . rawurlencode($artist) . '/' . rawurlencode($title));
        $lyrics = trim((string) $response->json('lyrics'));

        return $response->successful() && $lyrics !== '' ? ['lyrics' => $lyrics, 'synced' => ''] : null;
    }

    /** Unofficial API: the artist must match, so another song is never shown. */
    private function netease(string $artist, string $title): ?array
    {
        $client = Http::connectTimeout(2)->timeout(5)->withHeaders(['Referer' => 'https://music.163.com']);
        $songs = $client->get('https://music.163.com/api/search/get', [
            's' => "{$artist} {$title}", 'type' => 1, 'limit' => 5,
        ])->json('result.songs') ?? [];

        foreach ($songs as $song) {
            if (mb_strtolower((string) ($song['artists'][0]['name'] ?? '')) !== mb_strtolower($artist)
                || mb_strtolower((string) ($song['name'] ?? '')) !== mb_strtolower($title)) {
                continue;
            }
            $synced = trim((string) $client->get('https://music.163.com/api/song/lyric', [
                'id' => $song['id'], 'lv' => 1,
            ])->json('lrc.lyric'));
            $lyrics = trim((string) preg_replace('/\[[^\]]*\]/', '', $synced));
            if ($lyrics !== '') {
                return ['lyrics' => $lyrics, 'synced' => $synced];
            }
        }

        return null;
    }
}
