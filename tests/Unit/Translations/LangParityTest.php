<?php

declare(strict_types=1);

namespace Tests\Unit\Translations;

use Illuminate\Support\Arr;
use Tests\TestCase;

/**
 * Guards FR/EN parity of every translation file (core and extensions).
 */
final class LangParityTest extends TestCase
{
    /**
     * Every French key has an English twin and vice versa.
     */
    public function test_fr_and_en_files_define_the_same_keys(): void
    {
        $roots = array_merge(
            [base_path('resources/lang')],
            glob(base_path('app/Extensions/*/lang')) ?: [],
        );

        $problems = [];
        foreach ($roots as $root) {
            foreach (glob($root . '/fr/*.php') ?: [] as $frFile) {
                $enFile = $root . '/en/' . basename($frFile);
                if (! is_file($enFile)) {
                    $problems[] = 'Missing EN file: ' . $enFile;

                    continue;
                }

                $fr = array_keys(Arr::dot(require $frFile));
                $en = array_keys(Arr::dot(require $enFile));
                sort($fr);
                sort($en);

                if ($fr !== $en) {
                    $problems[] = basename($frFile) . ' differs: ' . implode(', ', array_slice(array_merge(array_diff($fr, $en), array_diff($en, $fr)), 0, 5));
                }
            }
        }

        $this->assertSame([], $problems, implode("\n", $problems));
    }
}
