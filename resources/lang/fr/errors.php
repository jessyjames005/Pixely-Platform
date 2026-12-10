<?php

declare(strict_types=1);

// Copy for standalone server-rendered HTTP errors, including the SPA fallback.
return [
    'code_label' => 'HTTP :code',
    'visual_caption' => 'Un chemin plus clair pour retrouver votre espace Pixely.',
    'actions_label' => 'Actions de la page d’erreur',
    'back_home' => 'Retour au site',
    'sign_in' => 'Connexion',
    '403' => [
        'title' => 'Accès refusé',
        'message' => 'Vous êtes connecté, mais vous ne disposez pas des droits requis pour accéder à cette ressource.',
    ],
    '404' => [
        'title' => 'Page introuvable',
        'message' => 'La ressource demandée est introuvable.',
    ],
    '405' => [
        'title' => 'Méthode non autorisée',
        'message' => 'Cette adresse ne prend pas en charge cette action. Revenez au site et choisissez une autre page.',
    ],
    '419' => [
        'title' => 'Page expirée',
        'message' => 'Cette page ou cette session a expiré. Revenez au site et réessayez.',
    ],
    '429' => [
        'title' => 'Trop de requêtes',
        'message' => 'Veuillez patienter un instant avant de réessayer.',
    ],
    '500' => [
        'title' => 'Une erreur est survenue',
        'message' => 'Le serveur n’a pas pu traiter votre demande. Veuillez réessayer plus tard.',
    ],
    '503' => [
        'title' => 'Service indisponible',
        'message' => 'Pixely est temporairement indisponible. Veuillez réessayer dans quelques instants.',
    ],
];
