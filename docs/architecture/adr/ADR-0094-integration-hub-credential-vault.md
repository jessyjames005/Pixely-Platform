# ADR-0094 – Integration Hub V2: credential vault

## Status

Proposed (lot VAULT).

## Context

Connection credentials were encrypted with `APP_KEY`: one key for everything, no rotation,
no audit. Pixely runs locally today and later on self-hosted, possibly remote, servers.

## Decision

- Envelope encryption: AES-256-GCM, one data key per stored value, the connection UUID as
  authenticated data.
- A `KeyProvider` wraps the data keys. Drivers: `local` (key from the environment, refused in
  production unless `INTEGRATION_HUB_ALLOW_LOCAL_KEK=true`) and `transit` (OpenBao or
  HashiCorp Vault Transit). HTTPS is mandatory for a remote server.
- Unwrapped data keys are cached in process memory for 60 seconds.
- Every creation, rotation, revocation, deletion, migration and re-wrap is recorded, without
  secret values.
- Values written before this ADR stay readable until `integration-hub:vault migrate` is run.

## Operations

| Task | Command |
| --- | --- |
| Check the configuration | `php artisan integration-hub:vault check` |
| Migrate existing secrets | `php artisan integration-hub:vault migrate` |
| Rotate the master key (Transit) | `bao write -f transit/keys/integration-hub/rotate`, then `php artisan integration-hub:vault rewrap` |

Minimal Transit policy: `update` on `transit/encrypt/<key>`, `transit/decrypt/<key>` and
`transit/rewrap/<key>`. Prefer a renewed token file (`INTEGRATION_HUB_TRANSIT_TOKEN_FILE`)
over a long-lived token.

## Consequences

- Losing the master key, or the Transit storage, makes every secret unrecoverable: back it up.
- While the key provider is down, calls needing credentials are refused with
  `CREDENTIALS_UNAVAILABLE`; asynchronous ones are retried, at most five times.
- Changing driver requires entering the credentials again: no command re-seals across providers.
- Re-wrapping does not change data keys; rotating a credential does.
- Revocation removes the stored secret. It does not revoke it at the provider.
- A deleted connection keeps its audit trail.
