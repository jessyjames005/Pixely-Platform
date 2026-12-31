<?php

declare(strict_types=1);

namespace App\Extensions\Music\Console;

use App\Core\Users\Models\UserFavorite;
use App\Extensions\Music\Services\TrackMetaService;
use Illuminate\Console\Command;

/**
 * Completes the metadata of existing "music.track" favorites that were saved
 * with only a title (no duration, no year, no cover).
 */
final class BackfillFavoriteMetaCommand extends Command
{
    protected $signature = 'music:backfill-favorites {--dry-run : Show what would change without saving}';

    protected $description = 'Fill the missing duration, year and cover of existing Music favorites.';

    public function handle(TrackMetaService $service): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $updated = 0;
        $skipped = 0;

        UserFavorite::query()
            ->where('resource_type', 'music.track')
            ->orderBy('id')
            ->chunkById(TrackMetaService::MAX_IDS, function ($favorites) use ($service, $dryRun, &$updated, &$skipped): void {
                $needed = $favorites->filter(fn (UserFavorite $favorite): bool => $this->needsMeta($favorite));
                $skipped += $favorites->count() - $needed->count();

                $meta = $service->resolve($needed->pluck('resource_id')->map(fn ($id): string => (string) $id)->all());

                foreach ($needed as $favorite) {
                    $found = $meta[(string) $favorite->resource_id] ?? null;

                    if ($found === null) {
                        $skipped++;

                        continue;
                    }

                    $metadata = is_array($favorite->metadata) ? $favorite->metadata : [];

                    foreach (
                        [
                        'title' => $found->title,
                        'artist' => $found->artist,
                        'duration_ms' => $found->duration_ms,
                        'release_year' => $found->release_year,
                        'year_source' => $found->year_source,
                        'artwork_url' => $found->artwork_url,
                        'youtube_video_id' => $found->youtube_video_id,
                        ] as $key => $value
                    ) {
                        if (($metadata[$key] ?? null) === null && $value !== null) {
                            $metadata[$key] = $value;
                        }
                    }

                    if (! $dryRun) {
                        $favorite->update(['metadata' => $metadata]);
                    }

                    $updated++;
                }
            });

        $this->info(sprintf('%s %d favorite(s), left %d untouched.', $dryRun ? 'Would update' : 'Updated', $updated, $skipped));

        return self::SUCCESS;
    }

    private function needsMeta(UserFavorite $favorite): bool
    {
        $metadata = is_array($favorite->metadata) ? $favorite->metadata : [];

        return ($metadata['duration_ms'] ?? null) === null || ($metadata['release_year'] ?? null) === null;
    }
}
