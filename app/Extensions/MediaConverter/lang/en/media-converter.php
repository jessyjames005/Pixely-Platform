<?php

declare(strict_types=1);

return [
    // Public converter page (/pixely-converter).
    'public' => [
        'search_placeholder' => 'Search...',
        'badge' => 'Fast, secure and ad-free',
        'title' => 'Pixely Media Converter',
        'subtitle' => 'Convert and download your favourite videos and music as MP3 or MP4 instantly.',
        'url_placeholder' => 'Paste the YouTube / Dailymotion / Vimeo link...',
        'or_file' => 'or a file:',
        'quality' => 'Quality:',
        'rights' => 'I confirm I have the rights to use this source / the owner’s permission',
        'submit' => 'OK',
        'submitting' => 'Please wait...',
        'format' => [
            'mp3' => 'MP3 (Audio)',
            'mp4' => 'MP4 (Video)',
        ],
        'quality_option' => [
            'low' => 'Low (128 kbps / 480p)',
            'standard' => 'Standard (192 kbps / 720p)',
            'high' => 'High (320 kbps / 1080p)',
        ],
        'status_title' => 'Conversion status:',
        'status' => [
            'queued' => 'Queued',
            'processing' => 'Processing',
            'completed' => 'Completed',
            'failed' => 'Failed',
            'expired' => 'Expired',
        ],
        'processing' => 'Converting... Please wait.',
        'ready' => 'Your converted file is ready!',
        'download' => 'Download the file (:format)',
        'ttl_note' => 'Available for a few more minutes.',
        'failed' => 'The conversion failed or the file has expired.',
        'error_code' => 'Error code: :code',
        'system' => [
            'ytdlp_ok' => 'yt-dlp available',
            'ytdlp_ko' => 'yt-dlp unavailable',
        ],
    ],
    'msg' => [
        'source_required' => 'Please enter a link or choose a file.',
        'source_exclusive' => 'Use either a link or a file, not both.',
        'conversion_failed' => 'The conversion failed.',
        'request_error' => 'An error occurred while requesting the conversion.',
    ],
    // Error codes returned by the API (error_code / code), lower-cased.
    'error' => [
        'source_url_invalid' => 'The link is invalid.',
        'source_host_not_allowed' => 'This site is not allowed. Use YouTube, Dailymotion, Vimeo or a file.',
        'source_host_unresolved' => 'This site could not be found.',
        'source_host_not_public' => 'This site is not publicly reachable.',
        'source_too_large' => 'The source file is too large.',
        'source_unavailable' => 'The source is unavailable (private, removed or blocked video). Try again later.',
        'source_type_unsupported' => 'This file type is not supported.',
        'source_has_no_video' => 'This source has no video: choose MP3.',
        'source_file_missing' => 'The uploaded file could not be found.',
        'source_missing' => 'There is no source to convert.',
        'source_storage_unavailable' => 'Storage is temporarily unavailable.',
        'output_storage_unavailable' => 'Storage is temporarily unavailable.',
        'conversion_output_missing' => 'The conversion produced no file.',
        'conversion_failed' => 'The conversion failed.',
        'queue_unavailable' => 'The conversion service is temporarily unavailable.',
    ],
];
