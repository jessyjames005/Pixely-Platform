<?php

/**
 * Unit tests for the YouTube title/channel cleaning used by Music metadata.
 */

declare(strict_types=1);

use App\Extensions\Music\Services\TrackTitleParser;

it('splits "Artist - Title" and drops promotional suffixes', function (string $raw, string $channel, string $artist, string $title): void {
    expect((new TrackTitleParser())->parse($raw, $channel))->toBe(['title' => $title, 'artist' => $artist]);
})->with([
    'official video in brackets' => ["Bormin' - Pumped Up Kicks (Official Video)", "Bormin'", "Bormin'", 'Pumped Up Kicks'],
    'official music video' => ['Daft Punk - One More Time [Official Music Video]', 'DaftPunkVEVO', 'Daft Punk', 'One More Time'],
    'french clip officiel' => ['Angèle - Tout oublier (Clip Officiel)', 'Angèle', 'Angèle', 'Tout oublier'],
    'lyric video' => ['Adele - Hello (Lyric Video)', 'Adele', 'Adele', 'Hello'],
    'trailing pipe noise' => ['Rick Astley - Never Gonna Give You Up | Official Video', 'Rick Astley', 'Rick Astley', 'Never Gonna Give You Up'],
    'html entities' => ['Guns N&#39; Roses - Sweet Child O&#39; Mine', 'Guns N’ Roses', "Guns N' Roses", "Sweet Child O' Mine"],
    'en dash separator' => ['Stromae – Papaoutai (Official Video)', 'Stromae', 'Stromae', 'Papaoutai'],
]);

it('keeps musical information that looks like noise', function (string $raw, string $title): void {
    expect((new TrackTitleParser())->parse($raw, 'Channel')['title'])->toBe($title);
})->with([
    'featured artist' => ['Justice - Flower In A Hurricane (ft Tame Impala) (Official Video)', 'Flower In A Hurricane (ft Tame Impala)'],
    'live version' => ['Muse - Hysteria (Live at Wembley)', 'Hysteria (Live at Wembley)'],
    'remaster' => ['Queen - Bohemian Rhapsody (Remastered 2011)', 'Bohemian Rhapsody (Remastered 2011)'],
    'radio edit' => ['Avicii - Levels (Radio Edit)', 'Levels (Radio Edit)'],
]);

it('falls back to the cleaned channel when the title has no artist', function (): void {
    $parser = new TrackTitleParser();

    expect($parser->parse('Flower In A Hurricane', 'JusticeVEVO'))->toBe(['title' => 'Flower In A Hurricane', 'artist' => 'Justice'])
        ->and($parser->parse('Hello', 'Adele - Topic'))->toBe(['title' => 'Hello', 'artist' => 'Adele'])
        ->and($parser->parse('Hello', null))->toBe(['title' => 'Hello', 'artist' => null]);
});

it('never returns an empty title', function (): void {
    expect((new TrackTitleParser())->parse('(Official Video)', 'Someone')['title'])->not->toBe('');
});

it('recognises auto-generated Topic channels', function (): void {
    $parser = new TrackTitleParser();

    expect($parser->isTopicChannel('Adele - Topic'))->toBeTrue()
        ->and($parser->isTopicChannel('AdeleVEVO'))->toBeFalse()
        ->and($parser->isTopicChannel(null))->toBeFalse();
});
