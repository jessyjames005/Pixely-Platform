# Upgrading CinemaMovie to 1.3.0

CinemaMovie now reaches TMDB through the Integration Hub. TMDB endpoints answer
`TMDB connection not configured.` until the steps below are done. Local movie pages are unaffected.

1. Enable the `integration-hub` extension, run its migrations and configure the vault (ADR-0094).
2. In your TMDB account, copy the **API Read Access Token** (not the v3 API key).
3. Create the connection without leaving the token in the shell or tinker history:

   ```bash
   read -rs TMDB_TOKEN && export TMDB_TOKEN
   php artisan tinker --execute="App\Extensions\IntegrationHub\Models\IntegrationConnection::create([
       'uuid' => (string) Illuminate\Support\Str::uuid(),
       'name' => 'TMDB',
       'base_url' => 'https://api.themoviedb.org/3',
       'connector_type' => 'http_rest',
       'consumer_key' => 'tmdb',
       'credentials' => ['type' => 'bearer', 'token' => getenv('TMDB_TOKEN')],
       'is_active' => true,
   ]);"
   unset TMDB_TOKEN
   ```

4. Upgrade CinemaMovie, then remove `TMDB_API_KEY` from `.env`.
