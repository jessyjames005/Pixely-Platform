<?php

/**
 * Unit tests for the song / video classification of search results.
 */

declare(strict_types=1);

use App\Extensions\Music\Services\TrackKindClassifier;

it('classifies results like YouTube Music does', function (?string $category, ?int $ms, string $title, bool $topic, string $expected): void {
    expect(TrackKindClassifier::classify($category, $ms, $title, $topic))->toBe($expected);
})->with([
    'a normal music track' => ['10', 201000, 'Pumped Up Kicks', false, 'song'],
    'a Topic channel upload, even long' => [null, 900000, 'Suite', true, 'song'],
    'another category' => ['24', 201000, 'Funny moments', false, 'video'],
    'a teaser' => ['10', 30000, 'New single soon', false, 'video'],
    'a long mix' => ['10', 3600000, 'Best of 90s', false, 'video'],
    'a live performance' => ['10', 240000, 'Hysteria (Live at Wembley)', false, 'video'],
    'a reaction' => ['10', 240000, 'First REACTION to this song', false, 'video'],
    'unknown length' => ['10', null, 'Song', false, 'video'],
    'word containing a noise word is fine' => ['10', 200000, 'Alive and Mixing Bowl', false, 'song'],
]);
