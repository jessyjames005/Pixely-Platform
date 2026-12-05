# End-to-End Browser Testing

Pixely uses Playwright for full browser journeys across the Vue application,
Laravel routes and APIs, session authentication, permissions, and persistence.
The suite complements Laravel/Pest tests and Vitest.

## Suite and browsers

The Playwright configuration discovers specs under `tests/E2E` and extension-local
`app/Extensions/*/tests/E2E` directories. Every spec runs in both configured
projects: Chromium and Firefox. CI uploads HTML, JUnit, screenshots, videos, and
traces when available. Use `npm run test:e2e:chromium`,
`npm run test:e2e:firefox`, or `npm run test:e2e:report` to select a browser or
inspect the latest report. For the shortest local feedback loop, run
`npm run test:e2e:chromium`; run the full Chromium + Firefox suite before merging
or when validating browser compatibility.

Authenticated tests use two personas defined by the `E2eUserSeeder`
(`tests/E2E/fixtures/personas.ts`):

- `ADMIN_PERSONA` — `admin@pixely.test` (role `admin`, every permission). Its
  e-mail may be overridden with `E2E_USER_EMAIL`.
- `EDITOR_PERSONA` — `editor@pixely.test` (role `editor`: `gallery.photos.view`
  and `gallery.photos.manage` only). Its e-mail is fixed and is **not** read from
  `E2E_USER_EMAIL`, which CI sets to the administrator; reading it would silently
  turn permission tests into admin tests.

Supply `E2E_PASSWORD` at runtime; the password is not stored in
source control. Tests creating persistent content must use unique values so the
two browser projects can run concurrently.

The login page uses Sanctum's first-party, cookie-based session. The exact browser
host and port must be listed in `SANCTUM_STATEFUL_DOMAINS` (for example,
`127.0.0.1:8000` in CI). `LoginPage.login()` verifies the session with
`GET /api/v1/auth/me` after the login response; a successful in-memory SPA redirect
alone is not treated as proof of authentication. API session, cookie and CSRF
middleware must be supplied by `statefulApi()` only, not duplicated manually in
the API middleware group or on individual auth routes.

## Writing stable specs

- **Navigation:** runtime extension entries (Gallery, Music, CinemaMovie...) are
  nested under the collapsed "Extensions" group of the administration sidebar.
  Call `AdminDashboardPage.openExtensionsMenu()` before asserting on them. The
  group is shown whenever at least one extension entry is permitted, even without
  `system.extensions.view`.
- **Tabbed screens:** CinemaMovie administration is split into Movies, Genres and
  Users tabs. Open the relevant tab (`CinemaMoviePage.openGenresTab()`) before
  using its content.
- **External data:** never assert on content fetched from third parties. The
  public Music page is built from YouTube-backed endpoints
  (`/api/v1/public/music/playlists`, `/playlist-videos`); `MusicPublic.spec.ts`
  serves deterministic fixtures with `page.route()`. Fixture tracks omit
  `youtube_video_id` so the external IFrame player is not loaded.
- **Public routes:** `/` redirects to Pixely Movies (`/pixely-movies`); the
  website's own home page is `/home`.
- **Login:** always use `LoginPage.login()`, which waits for the authentication
  response and verifies the session, before navigating elsewhere.
- **Locators:** an assertion such as `toBeVisible()` fails in strict mode when a
  locator matches several elements; assert a container, a count, or use `.first()`.
- **Accessible names:** icon-only buttons need an `aria-label` from the i18n
  catalogue, as page objects locate them by role and name.

## Isolated local environment

The local E2E Compose project is separate from the development Compose project.
It uses database `pixely_e2e`, its own MySQL volume, Redis, PHP-FPM, Nginx, and a
Playwright image containing the matching Chromium and Firefox browsers. The
development Compose stack has no E2E runner attached to its database.

Create `.env.e2e` from the example, set distinct local-only database passwords
and `E2E_PASSWORD`, and fill in an `APP_KEY` generated for this environment.
This file is ignored by Git. After starting the services, a key can be generated
inside the E2E PHP container with `php artisan key:generate --show`; copy it into
`.env.e2e` and recreate `app-e2e` so the container receives it.

```powershell
Copy-Item .env.e2e.example .env.e2e
```

Start the isolated services and prepare only their database:

```powershell
docker compose --env-file .env.e2e -p pixely-e2e -f docker-compose.e2e.yml up -d --build mysql-e2e redis-e2e app-e2e nginx-e2e
docker compose --env-file .env.e2e -p pixely-e2e -f docker-compose.e2e.yml exec app-e2e composer install
docker compose --env-file .env.e2e -p pixely-e2e -f docker-compose.e2e.yml exec app-e2e php artisan migrate:fresh --seed --force
docker compose --env-file .env.e2e -p pixely-e2e -f docker-compose.e2e.yml exec app-e2e php artisan pixely:extension:migrate CinemaMovie
docker compose --env-file .env.e2e -p pixely-e2e -f docker-compose.e2e.yml exec app-e2e php artisan pixely:extension:migrate Music
docker compose --env-file .env.e2e -p pixely-e2e -f docker-compose.e2e.yml exec app-e2e php artisan db:seed --class=E2eUserSeeder --force
```

`migrate:fresh` is destructive. Run it only against the isolated `pixely_e2e`
database shown in `.env.e2e`, never against development data.

Run all specs in both browsers:

```powershell
docker compose --env-file .env.e2e -p pixely-e2e -f docker-compose.e2e.yml run --rm playwright
```

Run only one browser by overriding the runner command:

```powershell
docker compose --env-file .env.e2e -p pixely-e2e -f docker-compose.e2e.yml run --rm playwright npm run test:e2e:chromium
docker compose --env-file .env.e2e -p pixely-e2e -f docker-compose.e2e.yml run --rm playwright npm run test:e2e:firefox
```

The default runner command installs Node dependencies, builds the frontend, and
runs Playwright. Playwright uses an 8-second assertion timeout, an 8-second action
timeout, a 15-second navigation timeout, and at most one CI retry. These limits
make broken selectors and authentication failures fail promptly; tests that
represent a genuinely slower workflow should declare a local, explicit timeout
instead of raising the timeout for the whole suite. Navigation waits for
`domcontentloaded`; locator assertions provide the synchronization with the Vue UI.
 Open the HTML report with `npm run test:e2e:report` from the
Playwright container or copy `.playwright/report` to a local Node environment.

To stop the stack, run `docker compose --env-file .env.e2e -p pixely-e2e -f
docker-compose.e2e.yml down`. Add `-v` only when intentionally deleting the
isolated E2E database volume. Never run E2E migrations or seeders against the
development database.

## CI behavior

CI provisions an ephemeral MySQL service for E2E, seeds the admin persona with a
random job-only password, and runs all specs in Chromium and Firefox. The E2E job
is configured with `continue-on-error`, so its failure and artifacts remain
visible without invalidating the overall CI result during suite stabilization.
Playwright reports are uploaded even when tests fail.

E2E test data must not depend on ordering or be shared mutably across tests.
Prefer UI journeys for behavior under test; direct API requests may prepare data
when they do not bypass the UI behavior being verified.
