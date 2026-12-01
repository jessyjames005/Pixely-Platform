# Extension SDK v2 — Capability Model

## Purpose

Extension SDK v2 introduces a declarative capability model. The Core discovers what an extension provides from small, optional contracts instead of coupling the Platform to individual extension implementations.

Supported capabilities:

- `navigation` — administration/user/public navigation entries.
- `routes` — routes owned by an extension and declared for Core registration.
- `blocks` — reusable content blocks exposed by an extension.
- `settings` — typed settings metadata used by Platform configuration surfaces.
- `permissions` — extension-owned authorization permissions.

The capability registry is additive: existing extensions that do not implement a capability contract continue to work unchanged.

## Contracts

Each capability is optional:

- `ExtensionNavigationInterface`
- `ExtensionRoutesInterface`
- `ExtensionBlocksInterface`
- `ExtensionSettingsInterface`
- `ExtensionPermissionsInterface` (existing SDK contract)

The Core resolves these interfaces through `ExtensionCapabilityRegistry`.

## Design rule

Extensions declare capabilities; Core owns orchestration. In particular, route registration, authorization and surface handling remain Platform responsibilities. An extension must not bypass Core policies simply because it declares a route or navigation entry.

## Current adoption

- Gallery declares `navigation`, `routes` and `permissions`.
- Files declares `navigation`, `routes`, `settings` and `permissions`.
- Translations, Tuleap and CinemaMovie declare `navigation`, `routes` and `permissions`.
- Existing extension API route files now live under the `API/` surface directory.
- Core registers enabled extension API routes centrally and applies `api/v1` + `surface:api`.
- Admin navigation is discovered at runtime through `/api/v1/extensions/navigation` and filtered server-side by permissions.

The Extension Manager API now exposes the resolved capability list for each extension.

## Website scope

The capability model does not introduce a Website Workspace or multi-site
support. Any Website Workspace work is scoped to the one website operated by
the installation, in line with ADR-0010; it is not a tenant boundary or a
mechanism for managing multiple independent websites.


## Frontend route registry

Some built-in extensions declare frontend routes in their own
`resources/js/routes.ts` files. Core has a static loader allowlist and a
tested synchronization helper in
`resources/js/router/extensionRouteRegistry.ts`, but the application does not
currently call that helper. Runtime registration through this helper is
therefore not active yet; the current application router also declares some
extension views directly.

When Core wires the helper into the router, it must synchronize routes only
from the authenticated user's server-filtered
`/api/v1/extensions/navigation` response. API data may select a known
extension ID, but must never provide an import path or executable module.
Backend authorization remains authoritative; frontend route metadata is not
an authorization boundary.

This frontend helper is distinct from `ExtensionRoutesInterface`, which
declares backend API route files. Future integration must preserve the static
allowlist and remove stale routes when an extension is no longer available.


## Trusted frontend block renderer contract

Extension block API responses contain metadata and schema only. They never contain a Vue component name, import path, HTML template, or executable code. The frontend resolves `qualified_id` through the Core-owned `trustedBlockRenderers` allowlist. A renderer is selected only when both the block declaration and the local renderer explicitly allow the current surface. Unknown IDs and surface mismatches render a safe unavailable state.

Each trusted renderer must accept `definition`, `value`, and `surface` props (`TrustedBlockRendererProps`). Register renderers only by importing reviewed local Vue components and adding them to `trustedBlockRenderers` in Core code. Do not dynamically import a component from API data. The registry intentionally starts empty until an extension ships a concrete block component.
