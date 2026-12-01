# Lyrics provider policy

The Lyrics extension currently implements only LRCLIB. The provider matrix is
deliberately conservative:

| Provider | Backend status | Licensing / reuse status | Public default |
|---|---|---|---|
| LRCLIB | Implemented for lyrics and suggestions | Not verified by Pixely; no approval is implied | Disabled |
| Lrcmux | Disabled; not called by the aggregator | Not verified | Disabled |
| Genius, YouTube Music, NetEase, Megalobiz, Musixmatch, Apple Music | Not implemented | Not verified | Disabled |

No provider output is fabricated. A cached LRCLIB response is used only when
LRCLIB is allowed for the current request. Translation and romanization are not
implemented; requests for them are reported in `unsupported_features` and do
not add placeholder text.

## Public provider configuration

The extension setting `public_provider_allowlist` is an array of provider IDs
and defaults to `[]`. Keep it empty until the deployment operator has
documented the applicable reuse/display rights and intentionally enabled the
provider. This setting is an application control, not a legal determination.

Manage it through the existing authenticated extension configuration API:

- `GET /api/v1/extensions/lyrics/config` (`system.extensions.view`)
- `PUT /api/v1/extensions/lyrics/config` (`system.extensions.manage`)

For example, after the required review, set
`{"values":{"public_provider_allowlist":["lrclib"]}}`. Only provider IDs
declared by the Lyrics settings schema are accepted.

Authenticated Lyrics routes remain behind `auth:sanctum` and `lyrics.view`;
they may use the implemented LRCLIB provider independently of the public
allowlist. The public allowlist applies equally to lyrics, availability, and
suggestions.

## API outcomes

Successful lyric retrieval keeps the existing `{"status":"success","data":{...}}`
shape. A legitimate provider no-match returns HTTP 200 with
`{"status":"no_match","data":null}`. A successful suggestion search with no
results returns HTTP 200 and `{"status":"success","data":[]}`. Suggestion
`limit` is clamped to 0–20; zero or a negative value returns an empty result
without calling LRCLIB.

When no provider is publicly enabled, public lyrics, availability, and
suggestion requests return HTTP 403 (policy forbids public display):

```json
{
  "status": "error",
  "code": "NO_PUBLIC_LYRICS_PROVIDER_APPROVED",
  "message": "No lyrics provider is enabled for public display.",
  "details": { "provider": "lrclib" }
}
```

LRCLIB transport/service failures use HTTP 503 and
`LYRICS_PROVIDER_UNAVAILABLE` with the same error envelope. Availability
returns `{"available":false}` only for a valid no-match; it uses the 503
outcome when availability cannot be determined. LRCLIB instrumental/no-lyrics
responses with null lyric fields are treated as no-match, not service failure.

LRCLIB requests send a configurable identifying User-Agent through
`LRCLIB_USER_AGENT` (default: `Pixely Platform lyrics integration/1.0`), use
bounded connect/overall timeouts, and retry 429/503 at most once only when the
server's `Retry-After` fits the two-second retry budget.

## Music YouTube provider outcomes

The public YouTube search, playlist, and playlist-video endpoints return HTTP
503 with `YOUTUBE_PROVIDER_UNAVAILABLE` if a YouTube Data API request fails.
They do not substitute local catalogue tracks for provider results. Failures
are recorded as structured application warnings. YouTube ingestion and IFrame
playback behavior are unchanged.
