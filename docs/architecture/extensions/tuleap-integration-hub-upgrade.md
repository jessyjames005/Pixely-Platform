# Upgrading Tuleap to 1.1.0

Tuleap is now reached through the Integration Hub, which holds its address and access key.
The token field of the System Settings screen is removed. Local data (team, CAF, retrospective)
is unaffected.

Only access keys (`tlp-k…`) are supported. If you use a legacy session token, create an access key
in Tuleap (Preferences → Access keys).

1. Enable the `integration-hub` extension, run its migrations and configure the vault (ADR-0094).
2. Create the connection. It takes the token already stored by the extension:

   ```bash
   read -r TULEAP_URL && export TULEAP_URL   # e.g. https://tuleap.example.com
   php artisan tinker --execute="App\Extensions\IntegrationHub\Models\IntegrationConnection::create([
       'uuid' => (string) Illuminate\Support\Str::uuid(),
       'name' => 'Tuleap',
       'base_url' => rtrim(getenv('TULEAP_URL'), '/') . '/api/v1',
       'connector_type' => 'http_rest',
       'consumer_key' => 'tuleap',
       'credentials' => ['type' => 'api_key', 'header_name' => 'X-Auth-AccessKey',
           'api_key' => Illuminate\Support\Facades\DB::table('tuleap_app_configs')->where('key', 'tuleap_token')->value('value')],
       'allow_private_network' => false,
       'is_active' => true,
   ]);"
   ```

   **Internal or VPN server:** set `'allow_private_network' => true`. Without it, a Tuleap
   resolving to a private address is refused. A certificate issued by an internal authority must be
   trusted by the server running Pixely.

3. Upgrade Tuleap and rebuild the front end.
4. Once the dashboard works, delete the old secrets and remove `TULEAP_URL` from `.env`:

   ```bash
   php artisan tinker --execute="Illuminate\Support\Facades\DB::table('tuleap_app_configs')->whereIn('key', ['tuleap_token', 'tuleap_user_id'])->delete();"
   ```
