<?php

declare(strict_types=1);

namespace App\Extensions\MediaConverter\Jobs;

use App\Extensions\MediaConverter\Models\Conversion;
use App\Extensions\MediaConverter\Services\ConversionProcessor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Runs a conversion in the dedicated queue so API requests stay responsive.
 */
final class ConvertMedia implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $timeout = 900;

    public int $tries = 1;

    /**
     * Create a conversion job using its durable database record ID.
     */
    public function __construct(public readonly int $conversionId)
    {
        $this->onQueue('media-converter');
    }

    /**
     * Convert a queued source and expose only a safe result state to clients.
     */
    public function handle(ConversionProcessor $processor): void
    {
        $conversion = Conversion::query()->find($this->conversionId);
        if (! $conversion || $conversion->status !== 'queued') {
            return;
        }

        $conversion->update(['status' => 'processing']);
        $processor->process($conversion);
    }
}
