# Upgrading Music to 1.1.0

Music now reaches the YouTube Data API through the Integration Hub. YouTube search, playlists
and imports fail until the steps below are done. The local catalogue is unaffected.

1. Enable the `integration-hub` extension, run its migrations and configure the vault (ADR-0094).
2. Create the connection without leaving the key in the shell or tinker history:

   ```bash
   read -rs YOUTUBE_KEY && export YOUTUBE_KEY
   php artisan tinker --execute="App\Extensions\IntegrationHub\Models\IntegrationConnection::create([
       'uuid' => (string) Illuminate\Support\Str::uuid(),
       'name' => 'YouTube',
       'base_url' => 'https://www.googleapis.com/youtube/v3',
       'connector_type' => 'http_rest',
       'consumer_key' => 'youtube',
       'credentials' => ['type' => 'api_key', 'header_name' => 'X-Goog-Api-Key', 'api_key' => getenv('YOUTUBE_KEY')],
       'is_active' => true,
   ]);"
   unset YOUTUBE_KEY
   ```

3. Upgrade Music, then remove `YOUTUBE_API_KEY` from `.env`. `services.youtube.region` still applies.
