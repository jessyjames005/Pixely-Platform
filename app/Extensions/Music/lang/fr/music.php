<?php

declare(strict_types=1);

return [
    // Public provider notices distinguish unavailable services from empty results.
    'msg' => [
        'public_lyrics_not_approved' => 'Les paroles publiques ne sont pas disponibles, car aucun fournisseur autorisé n’est configuré.',
        'public_lyrics_provider_unavailable' => 'Les paroles publiques sont temporairement indisponibles. Veuillez réessayer plus tard.',
        'public_lyrics_no_match' => 'Aucune parole n’a été trouvée pour ce titre.',
        'youtube_provider_unavailable' => 'Le contenu YouTube Music est temporairement indisponible. Veuillez réessayer plus tard.',
        'youtube_playlist_loading' => 'Chargement de la playlist…',
        'youtube_playlist_unavailable' => 'Cette playlist ne peut pas être chargée pour le moment.',
        'youtube_playlist_empty' => 'Cette playlist ne contient aucun titre.',
        'youtube_search_loading' => 'Recherche sur YouTube Music…',
    ],
    'public' => [
        'title' => 'Bibliothèque Pixely Music',
        'search_placeholder' => 'Rechercher un artiste, un titre, un album…',
        'signup' => "S'inscrire gratuitement",
        'now_playing' => 'En lecture',
        'no_track' => 'Aucun titre',
        'unknown_artist' => 'Artiste inconnu',
        'queue' => 'File d’attente',
        'tracks' => 'titres',
        'category' => [
            'le_drop' => 'Le Drop',
            'le_drop_sub' => 'Les meilleurs titres dance/electro du moment.',
            'rap_podium' => 'Rap Podium',
            'rap_podium_sub' => 'Retrouvez les plus gros sons du rap français actuel.',
            'hits_10' => 'Hits 10',
            'hits_10_sub' => 'Les titres phares francophone qui ont marqué la décennie.',
            'tempo_latino' => 'Tempo latino',
            'tempo_latino_sub' => 'Les stars latinos mettent le feu pour un moment caliente.',
            'hotlist_pop' => 'Hotlist Pop',
            'hotlist_pop_sub' => 'Retrouvez ici tous les hits pop du moment.',
        ],
        'top_tracks' => 'Titres populaires',
        'top_albums' => 'Top Charts',
        'favorite' => 'Ajouter aux favoris',
        'unfavorite' => 'Retirer des favoris',
        'decade' => [
            'hits_80' => 'Hits 80',
            'hits_80_sub' => 'Retour dans les années 80 avec notre sélection des méga hits dansants et…',
            'hits_90' => 'Hits 90',
            'hits_90_sub' => 'Replongez avec nostalgie dans les plus grands hits français des années 90.',
            'hits_2000' => 'Hits 2000',
            'hits_2000_sub' => 'Révisez vos classiques avec notre compilation des titres cultes français des…',
            'hits_2010' => 'Hits 10',
            'hits_2010_sub' => 'Les titres phares Francophone qui ont marqué la décennie.',
        ],
    ],
    'state' => [
        'empty' => 'Aucun titre disponible.',
    ],
];
