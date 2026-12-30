# ADR-0093 – Integration Hub V2: prerequisites for migrating business extensions

## Status

Proposed (lot IH4-0). Complements ADR-0092.

## Context

Tuleap, CinemaMovie, Music, Lyrics and MediaConverter must reach external systems
through the Integration Hub. The current SDK and connector do not yet allow it:

- the SDK has no way for an extension to find its connection;
- responses are limited to 5 MB and are read into memory;
- the connector authenticates with HTTP headers only (`api_key`, `bearer`, `basic`);
- a refused result exposes the status in the error code and the body only inside the error message;
- the SSRF protector rejects every private address;
- only asynchronous executions are recorded.

## Decisions

### 1. Connections are resolved by a stable key

- New SDK contract `ConnectionResolverInterface::resolve(string $key): ?ConnectionReference`.
- New nullable unique column `consumer_key` on connections (`lrclib`, `tmdb`, `youtube`, `tuleap`).
- The Core provides a delegating proxy and a Null resolver, as for the client.
- Extensions never create connections and never handle credentials. An administrator does.

Rejected: a connection UUID stored in each extension's settings (manual and error-prone),
and extensions creating connections (they would handle secrets).

This is a naming convention, not isolation: PHP cannot prevent one extension from using another key.

### 2. Authentication stays header based

| Provider | Credential |
| --- | --- |
| LRCLIB | none |
| TMDB | `bearer`, using the API Read Access Token (replaces the `api_key` query parameter) |
| YouTube | `api_key` with header `X-Goog-Api-Key` (replaces the `key` query parameter) |
| Tuleap | `api_key` with header `X-Auth-AccessKey` (access keys only) |

The legacy Tuleap `X-Auth-Token` + `X-Auth-UserId` pair is dropped. Administrators using it
must create an access key. Provider behaviour is confirmed with a real call in each migration lot.

### 3. Private network access is an explicit, per-connection opt-in

- New flag `allow_private_network`, off by default, guarded by a dedicated permission.
- It allows RFC 1918 and IPv6 unique-local addresses for that connection only.
- Loopback, link-local (including cloud metadata) and multicast stay blocked.
- Changing the destination of a connection resets the flag.

Needed for an on-premises Tuleap. If Tuleap is publicly reachable, this decision is not implemented.

### 4. Refused results carry status and body

The connector adds `status` and `body` to the metadata of refused HTTP results, so that an
extension can map provider errors without parsing a message. No SDK signature changes.
Extensions must not log the body.

### 5. Large files and local processes

- `dispatch()` keeps its 5 MB limit.
- New SDK contract `IntegrationDownloadClientInterface`: stream a public URL to a local path,
  without connection or credentials, with SSRF validation, address pinning, no redirects,
  a size limit and a progress callback. MediaConverter uses it for direct URLs.
- `yt-dlp` and `ffmpeg` remain local processes owned by MediaConverter. `yt-dlp` does reach the
  network: it is an explicit, documented exception to the gateway rule, restricted by
  `SourceUrlPolicy` and listed in the architecture test.

### 6. A disabled Hub degrades the feature, not the extension

- No hard `requires` on `integration-hub`: local features keep working.
- Features needing a provider report that the Hub or the connection is not configured.
- No fallback to a direct HTTP call.
- Each migration lot documents the upgrade steps: enable the Hub, create the connection,
  import the existing secret, then upgrade the extension.

### 7. Deferred capabilities

OAuth2, webhooks, Hub-side rate limiting and circuit breaking are not required by the five
migrations and are not built. Quota and retry logic already in an extension stays there.

### 8. Migrations use synchronous dispatch

The five extensions call `dispatch()` synchronously. These calls are not recorded as
executions: the history planned in IH5-OPS covers asynchronous executions only.

## Consequences

- A new lot, **IH4-SDK**, implements decisions 1, 3, 4 and 5 before any migration. It changes
  the public SDK (additive) and `app/Core/IntegrationHub`.
- Order: IH4-SDK, VAULT, IH4-LYRICS, then the other migrations.
- Secrets held today in `.env` (TMDB, YouTube) or in the Tuleap configuration table are imported
  into the Vault in the corresponding lot.
