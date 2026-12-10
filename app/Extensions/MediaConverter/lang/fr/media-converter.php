<?php

declare(strict_types=1);

return [
    // Public converter page (/pixely-converter).
    'public' => [
        'search_placeholder' => 'Rechercher...',
        'badge' => 'Rapide, sécurisé et sans publicité',
        'title' => 'Convertisseur Multimédia Pixely',
        'subtitle' => 'Convertissez et téléchargez vos vidéos et musiques préférées en MP3 ou MP4 instantanément.',
        'url_placeholder' => 'Collez le lien YouTube / Dailymotion / Vimeo...',
        'or_file' => 'ou un fichier :',
        'quality' => 'Qualité :',
        'rights' => 'Je certifie détenir les droits d’utilisation / accord de la source',
        'submit' => 'OK',
        'submitting' => 'Patientez...',
        'format' => [
            'mp3' => 'MP3 (Audio)',
            'mp4' => 'MP4 (Vidéo)',
        ],
        'quality_option' => [
            'low' => 'Basse (128 kbps / 480p)',
            'standard' => 'Standard (192 kbps / 720p)',
            'high' => 'Haute (320 kbps / 1080p)',
        ],
        'status_title' => 'État de la conversion :',
        'status' => [
            'queued' => 'En attente',
            'processing' => 'En cours',
            'completed' => 'Terminée',
            'failed' => 'Échec',
            'expired' => 'Expirée',
        ],
        'processing' => 'Conversion en cours... Veuillez patienter.',
        'ready' => 'Votre fichier converti est prêt !',
        'download' => 'Télécharger le fichier (:format)',
        'ttl_note' => 'Disponible pendant encore quelques minutes.',
        'failed' => 'Échec de la conversion ou fichier expiré.',
        'error_code' => 'Code erreur : :code',
        'system' => [
            'ytdlp_ok' => 'yt-dlp disponible',
            'ytdlp_ko' => 'yt-dlp indisponible',
        ],
    ],
    'msg' => [
        'source_required' => 'Veuillez saisir un lien ou choisir un fichier.',
        'source_exclusive' => 'Utilisez soit un lien, soit un fichier (pas les deux).',
        'conversion_failed' => 'La conversion a échoué.',
        'request_error' => 'Une erreur est survenue lors de la demande de conversion.',
    ],
    // Error codes returned by the API (error_code / code), lower-cased.
    'error' => [
        'source_url_invalid' => 'Le lien est invalide.',
        'source_host_not_allowed' => 'Ce site n’est pas autorisé. Utilisez YouTube, Dailymotion, Vimeo ou un fichier.',
        'source_host_unresolved' => 'Ce site est introuvable.',
        'source_host_not_public' => 'Ce site n’est pas accessible publiquement.',
        'source_too_large' => 'Le fichier source est trop volumineux.',
        'source_unavailable' => 'La source est indisponible (vidéo privée, supprimée ou bloquée). Réessayez plus tard.',
        'source_type_unsupported' => 'Ce type de fichier n’est pas pris en charge.',
        'source_has_no_video' => 'Cette source ne contient pas de vidéo : choisissez MP3.',
        'source_file_missing' => 'Le fichier envoyé est introuvable.',
        'source_missing' => 'Aucune source à convertir.',
        'source_storage_unavailable' => 'Le stockage est momentanément indisponible.',
        'output_storage_unavailable' => 'Le stockage est momentanément indisponible.',
        'conversion_output_missing' => 'La conversion n’a produit aucun fichier.',
        'conversion_failed' => 'La conversion a échoué.',
        'queue_unavailable' => 'Le service de conversion est momentanément indisponible.',
    ],
];
