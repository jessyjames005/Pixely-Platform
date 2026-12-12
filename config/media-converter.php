<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Conversion limits and trusted direct-media sources
    |--------------------------------------------------------------------------
    |
    | Direct URL sources are restricted to administrator-reviewed HTTPS hosts.
    | Keep this list empty until the source hosts have been reviewed.
    |
    */
    'allowed_source_hosts' => array_values(array_filter(array_map(
        static fn (string $host): string => strtolower(trim($host)),
        explode(',', (string) env('MEDIA_CONVERTER_ALLOWED_HOSTS', '')),
    ))),
    // Links or files accepted in one batch (one ZIP download).
    'max_batch_items' => (int) env('MEDIA_CONVERTER_MAX_BATCH_ITEMS', 5),
    'max_source_bytes' => (int) env('MEDIA_CONVERTER_MAX_SOURCE_BYTES', 104857600),
    'max_conversion_seconds' => (int) env('MEDIA_CONVERTER_TIMEOUT', 900),
    'output_ttl_minutes' => (int) env('MEDIA_CONVERTER_OUTPUT_TTL', 60),
    'ffmpeg_binary' => env('MEDIA_CONVERTER_FFMPEG_BINARY', 'ffmpeg'),
    'yt_dlp_binary' => env('MEDIA_CONVERTER_YT_DLP_BINARY', 'yt-dlp'),
    // Optional Netscape cookies file; YouTube often asks datacenter IPs to sign in.
    // Extra JS runtime for yt-dlp's YouTube extraction (Deno works out of the box).
    'yt_dlp_js_runtimes' => env('MEDIA_CONVERTER_YT_DLP_JS_RUNTIMES'),
    'yt_dlp_cookies_file' => env('MEDIA_CONVERTER_YT_DLP_COOKIES'),
];
