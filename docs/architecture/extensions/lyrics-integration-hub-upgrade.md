# Upgrading Lyrics to 1.1.0

Lyrics now reaches LRCLIB through the Integration Hub. Cached lyrics keep working without it;
new lookups answer `LYRICS_PROVIDER_NOT_CONFIGURED` until the steps below are done.

1. Enable the `integration-hub` extension and run its migrations.
2. Create the connection (no credentials are needed), for example with `php artisan tinker`:

   ```php
   App\Extensions\IntegrationHub\Models\IntegrationConnection::create([
       'uuid' => (string) Illuminate\Support\Str::uuid(),
       'name' => 'LRCLIB',
       'base_url' => 'https://lrclib.net',
       'connector_type' => 'http_rest',
       'consumer_key' => 'lrclib',
       'is_active' => true,
   ]);
   ```

3. Upgrade Lyrics.

`LRCLIB_USER_AGENT` still applies.
