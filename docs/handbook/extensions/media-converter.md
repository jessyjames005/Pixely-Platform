# Media Converter

The Media Converter extension accepts user supplied video files or direct media
URLs and creates temporary MP3 or MP4 files. Core registers its API routes only
while the `media-converter` extension is enabled.

## Source requirements

- An upload must be MP4, MOV, WebM, or Matroska video and at most 100 MiB by
  default.
- A direct URL must use HTTPS and an exact hostname listed in
  `MEDIA_CONVERTER_ALLOWED_HOSTS` (comma-separated). Private and reserved DNS
  addresses are rejected and the public IPv4 address is pinned for the request;
  redirects are rejected.
- The source must resolve to a supported video MIME type after download. A
  YouTube watch page or YouTube video ID is not a direct media file source.
- The requester must confirm they have permission to convert and download the
  source. The confirmation time is stored with the conversion record.
- Source URLs are encrypted in the conversion table. Source and output files
  are stored on Laravel's private `local` disk.

The default direct URL host list is empty. Configure reviewed media hosts before
accepting direct URL requests, then reload Laravel's configuration if the
application uses cached configuration.

## Conversion API

Routes use the platform's `/api/v1` prefix and are registered only when the
extension is active:

| Method | Path | Purpose |
|---|---|---|
| `POST` | `/api/v1/public/media-converter/conversions` | Upload one source or submit a direct media URL and enqueue a conversion |
| `GET` | `/api/v1/public/media-converter/conversions/{uuid}` | Poll conversion status |
| `GET` | `/api/v1/public/media-converter/conversions/{uuid}/download` | Download the completed file directly from Pixely |

The create request accepts exactly one of `media_file` or `source_url`, a
`format` (`mp3` or `mp4`), a `quality` (`low`, `standard`, or `high`), and
`rights_confirmed=true`. MP3 quality maps to 128, 192, or 320 kbps. MP4 quality
caps the output height at 480, 720, or 1080 pixels without upscaling smaller
sources.

The create response is `202 Accepted` and includes an opaque UUID and status
URL. Status values are `queued`, `processing`, `completed`, and `failed`. The
download endpoint streams the file as an attachment without redirecting to a
third-party host. API rate limits are five creates per minute and sixty status
or download requests per minute per client IP.

Conversion records expire after `MEDIA_CONVERTER_OUTPUT_TTL` minutes. The API
refuses downloads after expiry; automatic artifact pruning is planned in the
administration and cleanup lot.

## Docker and queue setup

FFmpeg is installed in `docker/php/Dockerfile`. The Compose `queue` service
processes the `media-converter` queue and the default queue. The database queue's
retry window defaults to 960 seconds, exceeding the 900 second conversion
timeout so another worker does not claim an active conversion prematurely.

After changing the PHP image, rebuild the app and queue services. Install the
extension migration with the Pixely extension migration command:

```bash
docker compose up -d --build app queue
docker compose exec app php artisan pixely:extension:migrate media-converter
```

The current public UI integration into Pixely Music is delivered in the next
lot; this first lot provides the gated conversion API and processing pipeline.
