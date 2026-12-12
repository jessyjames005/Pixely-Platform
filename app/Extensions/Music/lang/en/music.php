<?php

declare(strict_types=1);

return [
    // Public provider notices distinguish unavailable services from empty results.
    'msg' => [
        'public_lyrics_not_approved' => 'Public lyrics are unavailable because no rights-approved provider is configured.',
        'public_lyrics_provider_unavailable' => 'Public lyrics are temporarily unavailable. Please try again later.',
        'public_lyrics_no_match' => 'No lyrics were found for this track.',
        'youtube_provider_unavailable' => 'YouTube Music content is temporarily unavailable. Please try again later.',
        'youtube_playlist_loading' => 'Loading playlist…',
        'youtube_playlist_unavailable' => 'This playlist could not be loaded right now.',
        'youtube_playlist_empty' => 'This playlist has no tracks.',
        'youtube_search_loading' => 'Searching YouTube Music…',
    ],
    'public' => [
        'title' => 'Pixely Music Library',
        'search_placeholder' => 'Search an artist, a track, an album…',
        'signup' => 'Sign up for free',
        'now_playing' => 'Now playing',
        'no_track' => 'No track',
        'unknown_artist' => 'Unknown artist',
        'queue' => 'Queue',
        'tracks' => 'tracks',
        'category' => [
            'le_drop' => 'Le Drop',
            'le_drop_sub' => 'The best dance/electro tracks of the moment.',
            'rap_podium' => 'Rap Podium',
            'rap_podium_sub' => 'The biggest French rap hits right now.',
            'hits_10' => 'Hits 10',
            'hits_10_sub' => 'The francophone hits that marked the decade.',
            'tempo_latino' => 'Tempo latino',
            'tempo_latino_sub' => 'Latino stars bringing the heat for a caliente moment.',
            'hotlist_pop' => 'Hotlist Pop',
            'hotlist_pop_sub' => 'All the pop hits of the moment here.',
        ],
        'top_tracks' => 'Popular tracks',
        'top_albums' => 'Top Charts',
        'favorite' => 'Add to favorites',
        'unfavorite' => 'Remove from favorites',
        'decade' => [
            'hits_80' => 'Hits 80',
            'hits_80_sub' => 'Back to the 80s with our selection of dancing mega hits and…',
            'hits_90' => 'Hits 90',
            'hits_90_sub' => 'Relive with nostalgia the biggest French hits of the 90s.',
            'hits_2000' => 'Hits 2000',
            'hits_2000_sub' => 'Review your classics with our compilation of cult French titles of the…',
            'hits_2010' => 'Hits 10',
            'hits_2010_sub' => 'The francophone hits that marked the decade.',
        ],
    ],
    'state' => [
        'empty' => 'No tracks available.',
    ],
];
