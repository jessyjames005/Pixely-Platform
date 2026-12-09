<?php

declare(strict_types=1);

namespace App\Extensions\MediaConverter\Console;

use App\Extensions\MediaConverter\Models\Conversion;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Console command to prune expired media conversion records and their stored files.
 */
final class PruneMediaConversionsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'media-converter:prune';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Prune expired media conversion records and their associated source and output files.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $now = now();
        $expired = Conversion::where('expires_at', '<=', $now)->get();

        $count = 0;

        foreach ($expired as $conversion) {
            // Delete source file if stored locally and exists.
            if ($conversion->source_disk && $conversion->source_path) {
                try {
                    Storage::disk($conversion->source_disk)->delete($conversion->source_path);
                } catch (\Throwable) {
                    // Ignore storage deletion failures to ensure database cleanup proceeds.
                }
            }

            // Delete output file if stored locally and exists.
            if ($conversion->output_disk && $conversion->output_path) {
                try {
                    Storage::disk($conversion->output_disk)->delete($conversion->output_path);
                } catch (\Throwable) {
                    // Ignore storage deletion failures.
                }
            }

            $conversion->delete();
            $count++;
        }

        $this->info("Successfully pruned {$count} expired media conversion(s).");

        return self::SUCCESS;
    }
}
