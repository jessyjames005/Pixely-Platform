# Global Administration Search

Global administration search extends the Admin Shell command palette with
permission-aware resource results from Core and enabled extensions. It uses
explicit providers; Core does not inspect arbitrary tables or serialize
domain models.

## API

`GET /api/v1/admin/search` requires an authenticated Sanctum session and the
API surface middleware.

| Parameter | Rules | Default |
|---|---|---|
| `q` | Required string, 2–100 characters | — |
| `limit` | Optional integer, 1–50 | `10` |

The palette requests up to 50 results. Invalid input returns `422`; unauthenticated
requests return `401`.

Successful responses have this shape:

```json
{
  "data": [
    {
      "type": "user",
      "id": "42",
      "label": "Alex Example",
      "destination": "/admin/users",
      "metadata": {}
    }
  ],
  "meta": {
    "query": "Alex",
    "total": 1
  }
}
```

`total` is the number of returned rows, not an unbounded count of all matches.
Metadata is limited to scalar values. The API does not include pagination links.

## Providers

Providers implement
`App\Core\AdminSearch\Contracts\AdminSearchProviderInterface` and return
`AdminSearchResult` values containing a type, identifier, safe display label,
admin destination and optional scalar metadata.

Core registers its approved providers explicitly in
`AdminSearchServiceProvider`. An extension registers its provider by tagging it
with `AdminSearchProviderInterface::class` from its existing service provider.
The extension Kernel boots that provider only while the extension is enabled.

When adding a provider:

1. Search only fields appropriate for administration lookup; do not search
   secrets, credentials, file paths, full content, or unrelated personal data.
2. Enforce the resource's existing view permission inside the provider. A
   destination's route permission does not by itself authorize its data.
   Where a provider searches separate extension user records, also require the
   corresponding user-view permission.
3. Return only a concise, non-sensitive label and minimal scalar metadata.
   Never return a model, email address, credentials, tokens, or raw content.
4. Use a valid local `/admin` destination. The frontend independently rejects
   destinations outside the same-origin admin surface.
5. Apply the supplied limit in every query and add focused tests for
   authorization, sensitive-field exclusion, and result bounds.

The shared service also caps each provider's output and enforces the requested
global limit while interleaving provider results in registration order.

## Current provider inventory

| Domain | Result types | Searchable data |
|---|---|---|
| Core users | `user` | User names |
| Core roles | `role` | Role names |
| Core settings | `setting` | Allowlisted setting labels and descriptions; stored values are never searched or returned |
| Core extensions | `extension` | Extension names and safe inventory metadata |
| Website Engine | `website_page`, `website_menu` | Page titles and menu names |
| Files | `file` | Original filenames |
| Gallery | `gallery_photo` | Photo titles |
| CinemaMovie | `cinema_movie`, `cinema_genre`, `cinema_user` | Movie titles, genre names and user names |
| Music | `music_track`, `music_album`, `music_artist`, `music_genre`, `music_user` | Track, album, artist, genre and user names |
| Lyrics | `lyric` | Artist, title and source metadata; lyric text is excluded |
| Translations | `translation_module`, `translation_group`, `translation_key` | Enabled extension module, group and key labels |

Tuleap is excluded: its search lacks a dedicated view permission, can involve
personal or sensitive retrospective data, and includes remote records.
CinemaMovie screenings/events are excluded because they have no admin API or
destination. ExamplePage has no administration resources to search.

## Admin palette behavior

The Ctrl/Cmd+K palette keeps visible navigation destinations separate from
resource results and groups the latter by domain. Requests are debounced;
responses for superseded queries are ignored. The interface validates API rows
and only accepts same-origin `/admin` destinations. Arrow keys move the active
selection, Enter opens it, and Escape closes the palette. Loading, empty and
error states are announced; a resource-search error does not hide available
navigation destinations.

## Regression coverage

Backend coverage is in
`tests/Feature/Core/AdminSearch/AdminSearchApiTest.php` and
`tests/Feature/Core/AdminSearch/ExtensionAdminSearchProvidersTest.php`.
Frontend coverage is in
`resources/js/shared/navigation/useAdminSearch.test.ts` and
`resources/js/shared/navigation/navigationShell.test.ts`.

Run the focused checks from the project's PHP and Node containers:

```bash
php artisan test tests/Feature/Core/AdminSearch
npm run test -- resources/js/shared/navigation/useAdminSearch.test.ts resources/js/shared/navigation/navigationShell.test.ts
```

These commands are documented for future validation; no tests were run for the
P3.4 documentation update.
