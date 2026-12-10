# Pixely Platform Roadmap

This roadmap defines the planned evolution of Pixely Platform from the initial platform foundation to a stable, extensible platform with a complete administration interface, developer tooling and multiple example extensions.


> **Current planning baseline — Planning Global V4.0 (refreshed 2 December 2026).**
> The V4 execution sequence below is authoritative and supersedes older sprint orders and future-capability checklists wherever they conflict. Historical checklists remain for traceability, not as a second active backlog. The current branch includes P2 and the committed P3.1–P3.3 implementation; P3 remains open pending regression validation and lot close.

## Current product and architecture baseline

- **Product:** a modular platform to create, publish and administer a complete website.
- **Deployment boundary:** one Pixely installation = one independent website. Multi-site / multi-tenant hosting inside one installation is deferred by [ADR-0010](docs/architecture/adr/ADR-0010-single-site-per-installation.md).
- **Surfaces:** `public`, `user`, `admin` and `api` are surfaces of the same installation, not tenants.
- **Languages:** multi-language interface and content remain in scope; language is not a site-isolation boundary.
- **Core:** bootstrap, shared contracts, authentication/authorization, configuration, lifecycle and genuinely cross-domain services.
- **Website Engine:** shared pages, menus, blocks, templates/layouts, preview, publication, URLs, redirects and SEO.
- **Extensions:** domain capabilities remain independently owned and integrated through explicit SDK contracts.
- **Frontend:** Vue 3, TypeScript and Vuetify with Pixely tokens, Material Design 3 principles and Storybook.
- **OpenAPI:** Dedoc Scramble generates the API specification from the application routes/controllers (`php artisan scramble:export`); the generated `docs/api/openapi.json` is not edited manually. Swagger UI is the official UI.

## Current implementation inventory and delivery status

The repository currently contains the following platform areas. Presence in the tree does not imply that every area is production-ready; maturity, test coverage, release gates, and deferred work are recorded below and in the relevant workstream sections.

### Core platform

- **Core namespaces present:** `AdminSearch` (P3.1–P3.3 delivered; P3 close pending), `Api`, `Auth`, `Contracts`, `Extensions`, `Facades`, `Kernel`, `Providers`, `Registry`, `Roles`, `Settings`, `Surface`, `Tooling`, `Translations`, `Updates`, `Users`, `Versioning`, and `Websites`.
- **Identity and access:** authentication, user/profile management, roles and permissions, session/surface authorization, and localization/settings.
- **Extension runtime:** SDK v2 contracts and capabilities, discovery and lifecycle, extension state, migrations/upgrades, configuration, permissions, and administration.
- **Distribution and operations:** signed extension Registry, package discovery, controlled installation/update flows, update history, tooling, and diagnostics.
- **Website Engine:** single-site pages, menus/navigation, blocks, publication/preview, URLs, SEO, and public rendering.
- **Shared API and UI foundations:** API/error/query infrastructure, OpenAPI/Swagger UI, Design System, Storybook, and the P2 Admin Shell.
- **AdminSearch:** authenticated search API, explicit Core and enabled-extension providers, and command-palette integration are committed. Final focused regression execution and P3 close remain pending.

### Extensions present in the repository

`CinemaMovie`, `ExamplePage`, `Files`, `Gallery`, `Lyrics`, `Music`, `Translations`, and `Tuleap`.

These extensions are at different maturity levels. CinemaMovie is the SDK reference implementation; Files, Gallery, Translations, and Tuleap provide delivered platform capabilities; Music and Lyrics are early deliveries subject to the product, reliability, and rights gates below. `ExamplePage` demonstrates the public Website Engine integration contract.

### P13 — Brand and public identity sprint

**Goal:** establish a consistent Pixely brand across extension assets, public
headers, account entry points, the Design System, and Storybook. This product
identity work is tracked independently from the V4 platform execution sequence
above.

| Lot | Scope | Status |
| --- | --- | --- |
| P13.1 / P13.2 — Brand & Tokens | Core identity and centralized platform/extension palettes | Complete |
| P13.2A — Extension Brand Assets | Five official SVG identity sets and the P13 preview board | Implemented; visual review pending |
| P13.3 / P13.5 — Public Header | Shared public header and public identity integration | Complete |
| P13.4 — Authentication & User Account | Branded public authentication and account surfaces | Pending per sprint plan |
| P13.6 / P13.7 — Integration | Remaining platform and extension integration | Pending |
| P13.8 / P13.9 — Storybook & Documentation | Brand catalog story and synchronized roadmap, changelog, ADR, and design guidance | Source updates complete; Storybook build passes with an upstream Rolldown `eval` warning; full CI remains pending |

The P13.2A asset set and application work are present in the repository. Do not
mark that lot visually approved until the brand board and the extension sites
have completed their visual review. The pending P13.4 and P13.6/P13.7 lots remain
open; this documentation update does not close the sprint.

### Current work and remaining release gates

| Workstream | Current status |
|---|---|
| P2 Admin Shell | Delivered and committed: server-filtered navigation, breadcrumbs, command palette, protected admin routes, and allowlisted extension routes. |
| P3 Global administration search | **In progress — P3.4 close pending.** P3.1–P3.3 are committed. Provider/API documentation and roadmap/changelog updates are present. Focused backend and frontend regression tests exist, but were not run as requested. Targeted frontend ESLint and `git diff --check` passed; full quality/CI validation and test execution remain pending, so P3 is not closed. |
| P4–P9 approved UI implementation sequence | **P4 user-validated; P5 Admin Shell in progress.** The authorization-guard preflight is resolved with focused regression coverage. Full CI was not rerun after P4's final correction; see the sequence below. |
| U18 stable-release preparation | U18.1–U18.4 implementation is recorded as complete; release documentation, demonstrated backup/restore, a green browser E2E run, and clean lint/static-analysis gates remain release work. |
| S3 Website Engine / S4 public extension contracts | Delivered; see the V4 sequence and corresponding sections. |
| S5–S11 Gallery and R1 | Upcoming after the stabilisation/release gates. |
| S12–S14 R2 interaction and moderation | Planned after R1. |
| S15–S18 R3 photo editing | Planned after R2 and a product/technical study. |
| After R3 | Blog, Form Builder, Online Store, Media Converter, and other extensions require the sequencing and domain assessments described below. |
| Music and Lyrics productisation | Deferred until the platform stabilisation gate and the explicit licensing/reliability assessment; not the active sprint. |

P2 validation evidence: the backend suite passed with 756 tests (1 warning, 1 skipped), and frontend Vitest passed with 77 tests across 13 files. The repository-wide PHPStan and TypeScript checks still report pre-existing errors; ESLint reports warnings, and the dedicated E2E stack was unavailable. These are known quality/release debt, not evidence that the full CI suite is green. P3 work must not introduce new failures in the changed areas.

### P3 — Global administration search (in progress)

**Goal:** extend the P2 Ctrl/Cmd+K navigation palette into a permission-aware search across administration resources from Core and enabled extensions.

P2 currently searches visible navigation destinations only. P3 adds resource results through explicit search providers; Core must not inspect arbitrary database tables or infer searchable fields. Each provider owns its searchable fields, authorization checks and destination. Settings search may expose setting names and descriptions, but never secret values or configuration contents.

#### Lots

- **P3.1 — Search API and provider contract (committed; focused validation passed):** authenticated `/api/v1/admin/search`, bounded results, explicit provider registration, and Core providers for users, roles, settings, extensions, Website Engine pages and menus. Focused feature tests passed (8 tests, 47 assertions) and targeted PHP_CodeSniffer passed. The full CI suite was not run for this lot.
- **P3.2 — Extension search providers (committed; focused validation passed):** explicit provider tags are added by each extension's existing service provider, which the Kernel registers only for enabled extensions. Providers cover Files filenames, Gallery photo titles, CinemaMovie original/translated movie titles, genre names and Cinema user names, Music track/album/artist/genre names and Music user names, Lyrics artist/title/source metadata, and enabled extension translation module/group/key labels. Separate user records require both their existing `*.users.view` permission and the main admin route's view permission; search and result summaries use names only, never email or account credentials. Other results use their corresponding resource view permission and existing admin route. CinemaMovie screenings/events are deferred because they have no admin API or admin destination. Tuleap search is deferred because it has no dedicated data-view permission: team names are personal data, retrospective text is sensitive, configuration values are prohibited, and project/milestone records originate from remote Tuleap data. ExamplePage is explicitly excluded because it owns no admin resources, navigation, permissions, or admin destination. No Tuleap or ExamplePage provider is registered. Focused API/provider tests passed (12 tests, 136 assertions across the two targeted files); targeted PHP_CodeSniffer passed. No full test suite or broader CI gate was run.
- **P3.3 — Command palette integration (committed; focused tests not run):** the existing Ctrl/Cmd+K palette queries the API with debouncing and stale-response protection, groups resource results by domain separately from visible navigation, supports accessible keyboard selection, and presents loading, empty and visible error states. Focused frontend tests are present but were not run as requested. Targeted ESLint passed; `npm run check` was unavailable in the container and type-checking reported a pre-existing locale typing error. Full quality/CI validation remains pending.
- **P3.4 — Documentation and sprint close (documentation present; validation pending):** provider/API behavior, provider inventory, security boundaries and regression-test locations are documented in `docs/development/admin-search.md` and linked from the frontend architecture guide. Focused backend and frontend regression coverage is present in the listed test files, including authorization, sensitive-data exclusion, result bounds, stale responses, safe destinations and palette option ordering. Tests were not run as requested; therefore P3.4 and the P3 sprint are not validated or closed.

**Acceptance criteria:** the resource inventory is explicit and covers the agreed Core administration resources and searchable resources in each enabled extension; every included resource has a provider; results are limited to resources the current user may view; sensitive setting values are never returned; the palette handles keyboard interaction and loading, empty and error states without hiding failures.

**Dependencies:** P3.2 and P3.3 depend on the P3.1 contract. P3.4 follows all implementation lots. The user approved this scope and lot sequence; P3 proceeds one lot at a time, with validation before starting the next lot.

### P4–P9 — Approved UI implementation sequence

**Goal:** evolve the existing admin UI through a validated Design System, shell,
dashboard, extension pilot, extension discovery/management and progressive
migration sequence. The approved order is authoritative for this UI workstream;
future lots remain planned until individually started and validated.

| Lot | Scope | Status | Dependency / gate |
|---|---|---|---|
| **P4 — Design System** | Canonical tokens and generated stylesheet, centralized theme preference resolution, stable public component imports, Storybook theme controls, focused tests and decision documentation. | **Completed & Validated.** | Approved P3.1 architecture report. |
| **P5 — Admin Shell** | Refine the approved admin shell experience using P4 public tokens and components. Preserve route, auth and SDK/navigation contracts. | **Completed & Validated.** | P4 user validation. |
| **P6 — Dashboard** | Implement the approved dashboard experience within the existing application architecture with interactive diagnostics modals. | **Completed & Validated.** | P5 validated; use the established shell and Design System. |
| **P7 — Extension pilot** | Deliver the selected extension UI pilot through supported public Design System and extension integration contracts (CinemaMovie). | **Completed & Validated.** | P5 and P6 validated. |
| **P8 — Extension Manager and Marketplace** | Implement the extension management and marketplace UI based on the validated pilot and existing extension lifecycle/distribution contracts. | **Completed & Validated.** | P7 validated. |
| **P10 — Admin Redesign Suite (P10.1–P10.9)** | Redesign and modernization of Website pages/menus, Extension Manager, Marketplace, Users & Permissions, Gallery, Settings, and global UI harmonization. | **Completed & Validated.** | P4–P8 validated. |
| **P9 / P11 — Progressive migration and Public surface redesign** | Final validation across the delivered admin sequence and public surface redesign (P11). | **In progress / Planned.** | Admin UI sequence validated. |

P4 is not a shell redesign and does not authorize changes to route/auth guards,
extension SDK contracts or navigation behavior. The P5 authorization preflight
is resolved: authenticated users without `system.admin.access` are sent to
`account.dashboard`, with focused redirect regression coverage in
`resources/js/router/routeGuard.test.ts`. P4 user validation is recorded, but
full CI was not rerun after its final theme-scope correction. Each lot remains
subject to its own acceptance and validation gate; no future lot is considered
complete by this plan.

## Verified starting point

- U16 — CinemaMovie reference extension: **complete in the roadmap and represented by the delivered code/test infrastructure**.
- U17.1 — Storybook installation and Vite/Vue/Vuetify integration: **completed**.
- U17.2 — Pixely Design System foundations and shared UI wrappers: **completed**.
- U17.3 — Stories for Core and extension components, including the Cinema calendar component: **completed**.
- U17.4 — clean Storybook production build, state/accessibility review, usage documentation and sprint close: **completed and verified via `npm run build-storybook`**.
- Extensions delivered ahead of the sequence (Nov. 2026): **Music**, **Lyrics**, **ExamplePage**, and the public Pixely Movies experience of CinemaMovie. Music and Lyrics are early deliveries; their business, licensing and technical assessment (see *After R3*) remains to be completed.
- Browser E2E (Playwright, Chromium + Firefox): **22 failures diagnosed and fixed on 30 November 2026** (navigation, personas, tabbed CinemaMovie screen, public routes, deterministic Music fixtures); to be revalidated by a green CI run. The job stays non-blocking until then.
- U18: **implementation lots U18.1–U18.4 are recorded complete**, but the release close remains open: release documentation, demonstrated backup/restore, a green browser E2E run, and clean lint/static-analysis gates are still pending.

The current committed baseline is `e5f452406707c92309fa18df7fe64dd4091174c0` (`feat(admin): add P2 admin shell navigation`). This identifies the local baseline only; it does not prove a green remote CI run.

## V4 execution sequence

### U17.4 — Design System and Storybook close

**Goal:** validate and document the foundations already implemented without expanding into an unbounded visual redesign.

- [x] Run Storybook locally from a clean dependency install.
- [x] Run the production Storybook build and record the exact command/result (`npm run build-storybook`).
- [x] Review priority stories in light/dark themes and responsive layouts.
- [x] Verify relevant component states: default, hover, focus, disabled, loading, empty, error and validation.
- [x] Review keyboard navigation, visible focus, accessible names, contrast and reduced-motion behavior.
- [x] Document Storybook installation, launch, story creation, conventions and contribution workflow.
- [x] Decide whether Storybook build and selected accessibility checks are required CI gates.
- [x] Update roadmap/changelog/docs from actual results and close U17 only after evidence is available.

**Exit evidence:** reproducible successful build, priority stories usable, contributor guide complete, accessibility baseline checked, required CI green.

### U18 — Stabilisation and stable-release preparation

- [x] **Installation:** repeatable clean install; environment, storage, assets, mail, queue and scheduler verified (`php artisan about`, `migrate:status`, `pixely:sync-permissions`).
- [x] **Migrations/upgrades:** Core and extension migrations tested on existing database; fresh-install upgrade path verified; versioned upgrade/recovery behavior documented.
- [x] **Security:** review authentication, 2FA, sessions, Sanctum, RBAC, policies, API, validation and sensitive operations (feature tests: SurfaceAccess, SurfaceMiddleware, StrictErrorEnvelope).
- [x] **Extension SDK:** validate manifests, dependencies, lifecycle, routes, permissions, navigation, blocks, settings and compatibility (`make:extension`, extension command/manager unit+feature tests).
- [x] **Extension Creation & Installation Validation Checklist:**
  - **Extension Creation (`php artisan make:extension <name>`):**
    - [x] Validate extension name, slug, and namespace according to platform conventions.
    - [x] Generate valid SDK v2 manifest (`extension.json` / `composer.json` metadata).
    - [x] Scaffold backend structure (Service Provider, Controllers, Routes, Migrations).
    - [x] Scaffold API routes and OpenAPI attributes.
    - [x] Scaffold frontend structure (Vue components, views, navigation links).
    - [x] Scaffold automated tests (unit and feature test stubs).
  - **Extension Installation & Lifecycle:**
    - [x] Manifest and dependency compatibility check against core platform version.
    - [x] Database migration execution (fresh installation and existing database upgrade).
    - [x] Automatic permission synchronization (`pixely:sync-permissions`).
    - [x] State persistence and registration in `extension_states` table.
    - [x] Enable/disable lifecycle verification without breaking core functionality or existing roles.
    - [ ] Versioned upgrade step execution and rollback verification (not yet covered).
- [x] **API:** verify generated OpenAPI from PHP Attributes (`php artisan scramble:export`), official Swagger UI, error format and versioning (`SwaggerUiTest`, `StrictErrorEnvelopeTest`).
- [x] **Builds:** reproducible backend, frontend (`npm run build`) and Storybook (`npm run build-storybook`) builds were verified. The full quality gate is not green: the backend suite passed with 756 tests (1 warning, 1 skipped), frontend Vitest passed with 77 tests across 13 files, while PHPStan and `vue-tsc` report existing repository errors and ESLint reports warnings. Frontend E2E/Playwright was not run because the dedicated stack was unavailable; a green E2E CI run remains pending.
- [x] **Operations:** verify mail (Mailpit), workers, scheduler, cache, logs and health checks. Backup and demonstrated restore not yet performed.
- [ ] **Release documentation:** install/update/rollback guide, troubleshooting, release notes and feature/limitation matrix not yet written.

**Exit evidence:** backend + console test suites green; frontend + Storybook production builds green; no open critical defect from verified coverage. Pending: release documentation, backup/restore demonstration, green CI run of the frontend E2E suite, lint/static-analysis gates.

### S3 — Website Engine (single-site)

- [x] Audit existing pages, menus and public rendering before adding or duplicating capabilities.
- [x] Pages CRUD, unique slugs per installation, draft/published/scheduled states and publication rules.
- [x] Menu hierarchy (parent_id), ordering, internal/external links and validation.
- [x] Typed and safely rendered content blocks (heading, paragraph, cta, image).
- [x] Reusable layouts/templates with content/presentation separation.
- [x] Preview via authenticated API and controlled publication workflow.
- [x] URLs, redirects, 404/500 behavior, XML sitemap, robots.txt and SEO metadata.
- [x] Render cache and invalidation after publication or mutation.
- [x] Explicit language/content distinction and documented locale fallback.

**Exit evidence:** an administrator can create, edit, preview and publish a page; menus, URLs, blocks, SEO and language behavior have automated tests and documentation.

### S4 — Public Extension integration contracts

- [x] Define how extensions expose public pages, routes, blocks, navigation and SEO metadata.
- [x] Integrate CinemaMovie as the pilot without leaking its domain concepts into the Website Engine.
- [x] Implement complete TMDB v3 API route coverage and proxy endpoints for real data fetching in CinemaMovie.
- [x] Keep server-side permissions and validation authoritative.
- [x] Document rendering, asset loading, error handling and route compatibility.
- [x] Provide a minimal example extension publishing content through the Website Engine.

**Exit evidence:** CinemaMovie integrates through documented contracts without direct coupling to Website Engine internals; critical paths have backend/frontend/E2E coverage.

### S5–S11 — Gallery and first public release (R1)

- **S5 — Gallery administration:** audit existing Gallery/Files capabilities; complete album, media and administration CRUD workflows without duplicating existing functionality.
- **S6 — Media Manager:** shared storage abstraction, metadata, permissions, transformations, asynchronous jobs, quotas and orphan cleanup. Gallery consumes shared media services; it does not own platform-wide storage.
- **S7 — Gallery public alpha:** public templates, listing/detail pages, navigation and responsive behavior.
- **S8 — Theme, languages and SEO:** public theme, locale fallback, metadata, accessibility and responsive review.
- **S9 — Functional stabilisation R1:** public journeys, performance budgets, error handling and regression coverage.
- **S10 — R1 preproduction/operations:** cache, security, backup and demonstrated restore.
- **S11 — R1 delivery:** acceptance, documentation, controlled deployment and retrospective.

### S12–S14 — R2 interaction and moderation

- Reviews/ratings, comments, moderation queues and reports.
- Contact workflows and notifications where required.
- RGPD data handling, audit trails, retention and export/deletion workflows.

### S15–S18 — R3 photo editing

- Product and technical study before implementation.
- Editor UX and image operations.
- Version history, rollback and storage lifecycle.
- Performance, tests and user/developer documentation.

### After R3 — Additional extensions and shared services

- **Blog:** editorial workflows, authors, categories/tags, scheduling, multilingual content, SEO and moderation.
- **Form Builder:** typed forms, validation, submissions, anti-spam, notifications and export.
- **Online Store:** products, variants, pricing, taxes, inventory, cart, orders, delivery and refunds; use specialist payment providers rather than building a payment processor in Core.
- **Media Converter:** asynchronous conversion, formats, limits, history and retry.
- Other extensions require a separate business, licensing and technical assessment. Music and Lyrics already exist as early deliveries and are subject to that assessment (rights gate on catalogue ingestion, YouTube terms, lyrics provider licensing).

Order: CinemaMovie as SDK reference → Gallery as first complete product extension → Blog after editorial workflow validation → Online Store after security, audit and external payment integrations are mature.

### Music & Lyrics — productisation (existing extensions; planned after the platform stabilisation gate)

**Scope and ownership verified in this repository snapshot**

- `app/Extensions/Music` already owns the internal catalogue (`Track`, `Artist`, `Album`, `Genre`), catalogue ingestion, YouTube references, public music pages and a rights/visibility gate. Extend this extension rather than creating a second music catalogue.
- `app/Extensions/Lyrics` already owns lyrics retrieval, the provider aggregation service, lyrics storage and the Lyrics API. Its current provider orchestration is implemented in `LyricsAggregatorService`; this is the natural home for provider adapters, lyrics versions, transcription, lyric translation, review and synchronization.
- `app/Extensions/Translations` manages interface/content translation strings for extensions. It is **not** the destination for song-lyric translations; those must remain attached to a specific original lyrics version in `Lyrics`.
- `app/Extensions/Files` is the existing file-storage capability. Music/Lyrics should use its supported storage contracts where appropriate, not create a parallel general-purpose file manager.
- No separate Charts, Karaoke, AI or MusicMetadata extension is justified at this stage. Keep these capabilities in Music/Lyrics until a later domain boundary is demonstrated.

**Guardrails before implementation**

- Audit the existing Music and Lyrics migrations, APIs, frontend routes, tests and provider terms before changing schemas or duplicating features.
- Keep YouTube playback through the official embedded player. Never extract/download YouTube audio for transcription. Transcription must use user-supplied audio or another source for which processing rights are established.
- Treat copyright/licensing as a publication gate, separate from technical validation. A provider response or AI-generated transcript does not itself grant reproduction, translation, synchronization, export or redistribution rights.
- Preserve the existing Music ingestion rights gate (`unknown` rights must not become public). Add explicit per-action rights decisions for lyrics and derived versions.
- Use Laravel queues/jobs for costly or long-running AI, import and synchronization work; apply quotas, retries, idempotency, caching where provider terms permit, and cost monitoring.
- Keep original lyrics immutable when corrected, translated or synchronized. Every derived version must reference its source version and retain provenance.

#### MU/LX0 — Audit and stabilise the delivered Music/Lyrics foundations (P0)

- [ ] Inventory current Music and Lyrics routes, migrations, models, services, frontend pages, permissions and tests; map each existing capability to this roadmap before implementation.
- [ ] Audit every configured lyrics provider (LRCLIB, Lrcmux, Genius, YouTube Music, NetEase, Megalobiz, Musixmatch, Apple Music): official access method, terms, rate limits, attribution, storage/cache rules and permitted display/use. Disable any source whose access or reuse is not compliant.
- [ ] Replace silent provider failures and fabricated fallback suggestions/results with explicit empty/error states, structured logs and observable provider outcomes.
- [ ] Add provider contract tests, timeouts, retry/backoff, per-provider health/circuit-breaker behavior and deterministic test fixtures.
- [ ] Verify Music's source/rights/visibility rules for upload, local-file and YouTube-reference ingestion; ensure no code path treats a YouTube reference as an authorized audio file.
- [ ] Document supported provider capabilities (plain lyrics, line-timed lyrics, word-timed lyrics, metadata, languages) and a deterministic selection/quality policy.

**Exit evidence:** provider inventory and rights review documented; no fabricated data in production paths; Music/Lyrics regression tests green; provider failures are visible and isolated.

#### MU1 — Provider adapters and reliable catalogue matching (P0)

**Owner:** `Lyrics` for lyrics-provider contracts/adapters/orchestration; `Music` for canonical track identity and metadata.

- [ ] Introduce a `LyricsProviderInterface` (search, fetch, capabilities, attribution/provenance) and one adapter per approved provider; remove provider-specific HTTP logic from the aggregator.
- [ ] Keep a provider manager/aggregator in `Lyrics` with configurable priority, fallback, per-provider enablement and normalized results.
- [ ] Match provider results to the canonical `Music` track using available identifiers (ISRC where available), artist/title normalization, duration and album metadata; never rely on title alone when ambiguity exists.
- [ ] Store external provider IDs and provenance without making external IDs the platform's primary keys.
- [ ] Distinguish plain, line-synchronized and word-synchronized results; preserve raw provider payload only where provider terms allow it.
- [ ] Add duplicate detection and an explicit ambiguous-match outcome rather than attaching uncertain lyrics to the wrong track.

**Exit evidence:** adapters can be enabled/disabled independently; provider contract tests pass; ambiguous matches are not silently published; one canonical Music track can retain multiple permitted provider references.

#### MU2 — Canonical catalogue and metadata completion (P0/P1)

**Owner:** `Music` (extend existing catalogue; do not create another catalogue extension).

- [ ] Audit existing `Track`, `Artist`, `Album` and `Genre` fields and ingestion constraints before adding fields.
- [ ] Add normalized external references and identifiers (ISRC, UPC/EAN and provider IDs) with uniqueness scoped to identifier type/source.
- [ ] Enrich metadata where licensed/available: original release date/year, album release date, reissue date, duration, genre, label, country and featured artists.
- [ ] Keep original track release, album release, reissue and video publication dates distinct; YouTube publication date must never be treated as the original release date.
- [ ] Add provenance, confidence and source timestamps to imported metadata; define conflict resolution and manual override rules.
- [ ] Ensure metadata imports are idempotent and do not overwrite verified/manual values without an explicit policy.

**Exit evidence:** stable internal track/artist/album IDs; deduplication tests; provenance for imported fields; no date conflation.

#### LX1 — Lyrics versions, segments and rights model (P1)

**Owner:** `Lyrics`, with track identity and audio-source rights referenced from `Music`.

- [ ] Evolve the current single-record lyrics storage into versioned lyrics records linked to a canonical Music track.
- [ ] Store language, source/provider, source reference, author/editor, creation time, status, version number and synchronization level.
- [ ] Store lyric segments separately, with stable ordering and timestamps in integer milliseconds; support plain text, line-level timing and future word-level timing.
- [ ] Define workflow statuses (candidate, draft, needs review, approved, published, disputed, removed) independently from legal rights statuses.
- [ ] Add per-version rights/provenance and allowed actions (display, translate, synchronize, export, share); block publication/actions unless explicitly permitted.
- [ ] Preserve edit history and allow rollback without overwriting the original provider/AI candidate.

**Exit evidence:** multiple language/source/editor versions can coexist for one track; rights checks are enforced server-side; version and audit tests pass.

#### LX2 — AI transcription and language detection (P1; only after MU1 and rights gate)

**Owner:** `Lyrics` for workflow/transcription; `Music` for authorized source selection and track association.

- [ ] Define eligible audio sources: user upload or an independently authorized audio asset only. Do not use YouTube extraction.
- [ ] Add an asynchronous transcription job pipeline (Laravel Queue/Redis where configured), progress/status tracking, cancellation, retry and idempotency.
- [ ] Prepare authorized audio with FFmpeg (format, duration, size and resource limits); isolate temporary files and clean them up.
- [ ] Integrate a replaceable speech-to-text provider behind a service contract; evaluate model quality, supported languages, file limits, retention/privacy and cost before selecting a production model.
- [ ] Detect language per segment where possible and support multilingual tracks; store confidence as an estimate, not a guarantee.
- [ ] Save output as an unpublished candidate with provenance; require human review and rights approval before publication.
- [ ] Add quotas, cost ceilings, rate limits, failure handling and metrics (success rate, latency, cost per minute/track).

**Exit evidence:** end-to-end job tests on authorized fixtures; no public auto-publication; retry/cost controls and cleanup verified.

#### LX3 — Lyrics translation (P1; after LX1)

**Owner:** `Lyrics` (not the platform `Translations` extension).

- [ ] Add a translation service/provider contract and asynchronous translation job.
- [ ] Link every translation to an exact source lyrics version, source language and target language; never overwrite the original.
- [ ] Support an initial EN/FR/ES language set, then expand based on demand and provider quality.
- [ ] Provide clearly labelled faithful translation and optional singable adaptation modes; identify AI-generated/unreviewed content.
- [ ] Preserve segment/line alignment where available and record model/provider, prompt/config version and review status.
- [ ] Enforce separate rights permission for translation and publication; allow human correction and version history.

**Exit evidence:** translation cannot detach from its source version; original remains unchanged; language, rights and review states are tested.

#### LX4 — Manual correction and moderation workflow (P1; after LX1)

**Owner:** `Lyrics`.

- [ ] Build an editor for line add/remove/reorder, text correction, verse/chorus/repetition grouping, speaker labels and timestamps.
- [ ] Show source text and edited version side by side; preserve immutable source and full edit history.
- [ ] Add review/approval permissions, reviewer identity, dispute/report flow and audit trail.
- [ ] Distinguish voice diarization (separating voices) from real-person identification; do not infer a singer's identity from audio alone. Use verified track metadata or human confirmation for named performers.
- [ ] Provide preview against the associated authorized player/audio source.

**Exit evidence:** editor permissions and revision history tested; reviewers can approve/reject; original candidate remains recoverable.

#### LX5 — Synchronization (P1 line-level; P2 word-level)

**Owner:** `Lyrics`; player time integration is consumed by `Music`.

- [ ] Implement line-level synchronization first, using integer millisecond timestamps and LRC import/export where rights permit.
- [ ] Support manual offset adjustment, line editing, active-line highlighting and automatic scroll.
- [ ] Define a normalized internal segment format; add import/export adapters for LRC, SRT and VTT only where appropriate and licensed.
- [ ] Add word-level alignment as a later increment, with confidence and manual correction; do not block line-level delivery on word timing.
- [ ] Test drift, seeks, pause/resume, variable playback rate and missing/overlapping timestamps.

**Exit evidence:** deterministic synchronization tests and accessible player behavior; LRC round-trip tests; word-level remains explicitly optional.

#### MU3 — Player and karaoke experience (P2; after LX5 line-level)

**Owner:** `Music` for player/public experience; `Lyrics` exposes approved timed lyrics through a stable contract/API.

- [ ] Integrate the official YouTube IFrame player for YouTube tracks and the platform player only for audio sources the platform is allowed to serve.
- [ ] Add a dedicated karaoke view with synchronized lyrics, active-line highlighting, full-screen mode, text-size controls and language selection.
- [ ] Add line-by-line mode first; word-by-word mode only when reliable word timestamps exist.
- [ ] Support duet/speaker labels when reviewed metadata exists; avoid claiming real-world singer identification from diarization.
- [ ] Add playlists/favorites for karaoke only after core playback and rights rules are stable.
- [ ] Defer instrumental extraction, voice recording and performance sharing until separate rights, privacy, security and moderation assessments are complete.

**Exit evidence:** player/lyrics synchronization works across supported sources; public API exposes only approved content; responsive/accessibility/E2E tests pass.

#### MU4 — France charts, album charts and historical timeline (P2; separate from lyrics delivery)

**Owner:** `Music` (charts are music-domain data; no new extension initially).

- [ ] Audit Apple Music/Shazam and other candidate chart sources for official API availability, territory coverage, historical depth, attribution and snapshot-retention rights.
- [ ] Implement chart imports as asynchronous, idempotent jobs with source, territory, chart type, period/date and import timestamp.
- [ ] Store immutable dated chart snapshots and entries; never overwrite previous rankings when a new chart arrives.
- [ ] Add Top France tracks, daily/weekly views, position movement, new entries and exits only where the source provides comparable periods.
- [ ] Add Top Albums France/international and filters by year, decade and genre where source data supports them.
- [ ] Build a decade/year timeline (1970s onward) only from documented historical chart sources; do not fabricate historical rankings from current popularity.
- [ ] Keep chart ranking methodology and source visible to users; distinguish source ranking from in-app popularity.

**Exit evidence:** repeatable imports; historical snapshots immutable; chart values traceable to licensed sources; no invented historical positions.

#### MU5 — Observability, security and release readiness (cross-cutting; required for each lot)

- [ ] Add structured logs and metrics for provider availability, match confidence, transcription/translation jobs, queue latency, failures, retries and AI cost.
- [ ] Add API authorization, rate limits, upload validation, file-size/duration limits, temporary-file cleanup and secret management tests.
- [ ] Add unit, feature, provider-contract, frontend and Playwright E2E tests for critical user journeys.
- [ ] Document provider/API credentials, operational controls, data retention, rights workflow, user notices and incident/removal process.
- [ ] Record benchmark data and quality thresholds before enabling expensive AI jobs broadly.

**Delivery order:** MU/LX0 → MU1 → MU2 + LX1 → LX2 → LX3 + LX4 → LX5 → MU3 → MU4. MU5 is continuous and is an exit requirement for every lot. The order is dependency-driven, not a calendar commitment.

### Pre-V1.0 — Release candidate

Freeze the commercial V1.0 scope before candidate preparation. Require installation/upgrade/rollback validation, security review, UX acceptance, compatibility matrix, operational readiness, support process and complete administrator/developer/API documentation. Not every planned extension is a V1.0 requirement.

## Cross-cutting work required throughout the sequence

- Architecture dependency map and tests for Core / Shared / Website Engine / Extensions boundaries; no dependency cycles.
- Explicit event contracts, error handling, correlation IDs, transaction boundaries and contract deprecation policy.
- Threat modelling, authorization/IDOR tests, secure upload handling, rate limits, secret handling and RGPD data inventory.
- UX profiles and end-to-end task flows; information architecture, wireframes and user feedback.
- Design System foundations, components and workflow patterns; target WCAG 2.2 AA for critical journeys.
- Backend/frontend/E2E/architecture/accessibility/security checks with deterministic test data and isolated services.
- Structured logs, health checks, actionable alerts, backup/restore evidence, deployment and rollback procedures.

## Governance and status rules

- `ROADMAP.md` is the source of truth for status and upcoming work; `CHANGELOG.md` records only delivered changes.
- Each sprint starts with a short audit of code, tests, CI, ADRs and docs to avoid rebuilding existing capabilities.
- A checked box is not proof by itself. Record test commands/results and remote CI evidence before declaring a lot complete.
- Two weeks per sprint is an indicative cadence, not a delivery commitment.
- Multi-site / multi-tenant is not an active sprint item. Do not add speculative tenant columns or Teams-based isolation.


---

## v0.1.0 - Foundation

### Project & Documentation

* [x] Project vision
* [x] Project README
* [x] Project roadmap
* [x] Project changelog
* [x] Architecture documentation
* [x] Architecture Decision Records (ADR)
* [x] Documentation structure
* [x] Sprint documentation
* [x] GitHub technical documentation

### Development Environment

* [x] Windows development environment
* [x] PHP development environment
* [x] Composer
* [x] Laravel
* [x] Node.js / NPM
* [x] VS Code development environment
* [x] Docker
* [x] Docker Compose
* [x] WSL / Linux development support

### Git Workflow

* [x] Git repository
* [x] GitHub repository
* [x] `develop` branch
* [x] Feature branch workflow
* [x] SSH authentication
* [x] Remote repository configuration
* [x] Commit workflow
* [x] Push workflow

### CI/CD

* [x] Continuous integration foundation
* [x] MySQL service
* [x] Redis service
* [x] Backend unit test job
* [x] Backend functional test job
* [x] Frontend unit test job
* [ ] Frontend functional test job
* [x] Playwright end-to-end test job
* [x] Static analysis (PHPStan)
* [x] PHP code style checks (`composer cs:check`; errors block, warnings are reported)
* [x] Frontend code style checks (ESLint, Stylelint)
* [x] PHP coverage report (pcov, Clover reports merged by `scripts/coverage-gate.mjs`)
* [x] 80% minimum PHP coverage gate (default 80, overridable with the `PHP_COVERAGE_MIN` repository variable)
* [x] Production quality gate (waits for code style and the coverage gate)
* [x] CI also runs on `develop`; a newer push cancels the superseded run
* [x] Adopt the MIT license for Pixely Platform (`LICENSE`; copyright: Pixely Platform contributors)
* [ ] SonarQube Cloud integration for public-repository code-quality analysis (GitHub Actions, PHP and TypeScript/Vue; configure coverage import and Quality Gate when supported)
* [ ] Continuous deployment

---

## v0.2.0 - Kernel

### Extension Architecture

The original Module concept evolved into the Pixely Extension architecture.

* [x] Extension contract
* [x] Extension manifest
* [x] Extension registry
* [x] Extension discovery
* [x] Extension repository
* [x] Extension manager
* [x] Extension state
* [x] Extension status
* [x] Extension registration
* [x] Extension boot process
* [x] Extension enable / disable lifecycle
* [x] Extension dependency declaration
* [x] Extension dependency validation
* [x] Circular dependency detection
* [x] Extension state persistence

### Extension Configuration

* [x] `ExtensionConfigurableInterface`
* [x] Default extension configuration
* [x] Configuration access
* [x] Configuration overrides
* [x] Configuration persistence
* [x] Configuration existence checks
* [x] Configuration removal
* [x] Configuration tests

### Extension Commands

* [x] Extension enable command
* [x] Extension disable command
* [x] Persistent extension state
* [x] Extension command tests

### Kernel Tests

* [x] Unit tests for extension contracts
* [x] Unit tests for extension configuration
* [x] Unit tests for extension persistence
* [x] Feature tests for extension lifecycle
* [x] Feature tests for extension commands
* [x] Dependency validation tests

---

## v0.3.0 - Core

### Authentication

* [x] Authentication
* [x] Login
* [x] Logout
* [x] Password management (self-service password change)
* [x] Authentication API
* [x] Two-factor authentication (2FA) — TOTP authenticator app, single-use recovery codes
* [x] Forgot password / password reset flow
* [x] "Remember me" persistent session
* [x] Login and password-reset rate limiting
* [x] 2FA setup QR code (generated in the browser, no dependency)
* [ ] Email verification

### Users

* [x] User model
* [x] User management
* [x] User profile
* [x] User preferences

#### User profile

* [x] Profile fields: display name, bio/title, timezone
* [x] Avatar upload, stored via the Files Extension
* [x] "My profile" self-service screen, distinct from admin-only Users management

#### User preferences

* [x] Per-user preference storage: extended UserSetting's existing JSON blob (theme, density, email_notifications) rather than a new table, since scope stayed small
* [x] Theme preference (system/light/dark), applied via Vuetify's `useTheme()`, "system" following `prefers-color-scheme` live
* [x] Density preference (default/comfortable/compact), applied via `<v-defaults-provider>` around the admin shell
* [x] Email notifications opt-out flag — stored and toggleable; no notification-sending system exists yet to actually consume it (see Messaging, future roadmap)
* [x] Preferences UI on the "My Profile" self-service screen (not a separate nav entry)

### Roles & Permissions

* [x] Role system
* [x] Permission system
* [x] Role assignment
* [x] Permission checks
* [x] Extension-declared permissions (dynamic, not hardcoded) — sync mechanism is done; the richer Roles UI described below is not, see detailed checklist

#### Extension-declared permissions (reference: Mediboard rights screen, reviewed 2026-08)

Today, permission sync is automatic: each extension optionally implements
`ExtensionPermissionsInterface::declaredPermissions()`, and
`ExtensionPermissionSynchronizer` (run via the `pixely:sync-permissions`
command, itself called from `RolePermissionSeeder`) creates any missing
`Permission` row — additive only, never deletes on disable/uninstall.
Gallery, Tuleap and Translations all declare their permissions this way
today. What's left is a friendlier Roles UI built on top of that data.

* [x] Extension manifest/contract method declaring the extension's permissions (object → available actions) — `ExtensionPermissionsInterface`
* [x] Automatic permission sync on extension install/enable (create missing Permission rows; never silently delete existing ones on disable/uninstall, to avoid breaking existing role assignments) — `ExtensionPermissionSynchronizer` / `pixely:sync-permissions`
* [x] Roles UI: per-module/per-object row, not a raw permission checkbox list — `RolesView.vue` groups permissions by domain (Core sub-domains vs. each extension) and renders one row per object within a group, with a dynamic set of action checkboxes (whatever actions actually exist for that object) rather than a fixed grid
* [x] Roles UI: "Accessibilité" control per row — adaptive: Interdit / Lecture seule / Lecture et écriture (segmented button) for any object that has both a `view` action and at least one other action; a plain Interdit / Autorisé toggle for objects with only one action or no `view` action at all (e.g. `system.sql.query`, `tuleap.retro.manage`) — a rigid three-state scheme doesn't fit those
* [x] "Visibilité" — deliberately not built as a separate control: a role with zero granted permissions in a domain already has that entire nav section hidden via each `NavItem`'s own `permission` field (see `AdminNav.vue`'s recursive filter), so a second, independent visibility toggle would just duplicate that and could drift out of sync with it
* [x] "Droits existants" summary view: read-only role × object access matrix, shown as a collapsible table below the roles list (reuses the same domain/object grouping and the roles/permissions already loaded — no new endpoint)

### Settings

* [x] Platform settings
* [x] User settings
* [ ] Extension settings
* [x] Persistent settings storage
* [x] Platform settings properly permission-gated (settings.platform.view/manage) — previously auth-only, fixed alongside permission-aware UI sprint

#### Extension settings (planned)

* [ ] Per-extension settings screen in the admin (distinct from the raw JSON config editor already in Extension Manager — a friendlier, field-typed UI once an extension declares a settings schema)
* [ ] Extension manifest/contract method declaring settings fields (key, type, label, default) — mirrors the planned extension-declared permissions approach

### Localization

* [x] Translation system
* [x] Locale management
* [x] Language selection
* [ ] Extension translations

---

## v0.4.0 - Administration Foundation

The Administration layer provides the first visual interface for managing the Pixely Platform.

### Administration Architecture

* [x] Administration frontend architecture
* [x] Vue.js 3 integration
* [x] TypeScript integration
* [x] Vue Router integration
* [x] API client architecture
* [x] Authentication integration
* [x] Administration layout
* [x] Administration navigation
* [x] Administration route protection

### Administration Navigation

* [ ] Collapsible administration sidebar
* [ ] Persist collapsed/expanded state
* [ ] Icon-only collapsed navigation
* [ ] Hover submenu for collapsed navigation
* [ ] Nested navigation support
* [ ] Keyboard navigation
* [ ] Responsive navigation behaviour
* [ ] Accessibility support

### Material Design System

* [x] Material Design principles
* [x] Vuetify integration
* [x] Pixely Design System
* [x] Design tokens (via Vuetify theme)
* [ ] Typography system (au-delà des defaults Vuetify)
* [ ] Spacing system (au-delà des defaults Vuetify)
* [ ] Icon system
* [x] Colour system
* [x] Theme system
* [x] Light theme
* [x] Dark theme
* [ ] Responsive design rules
* [ ] Accessibility rules
* [ ] Dedicated visual identity for the System/Tooling/Administration area (black, electric blue, white palette), distinct from the general platform theme

### UI Design & Prototyping

* [ ] UI/UX design workflow
* [ ] Figma or equivalent free design tool
* [ ] Administration wireframes
* [ ] Administration layout mockups
* [ ] Design System documentation
* [ ] Component specifications
* [ ] Responsive mockups
* [ ] Dark mode mockups
* [ ] Pixely UI/UX Kit based on Material Design 3
* [ ] Pixely UI/UX Kit foundations: colour, typography, spacing, elevation, shape, icons and motion
* [ ] Pixely UI/UX Kit components and states
* [ ] Pixely UI/UX Kit patterns: navigation, dashboards, forms, tables, dialogs, notifications and empty/error states
* [ ] Pixely UI/UX Kit responsive and dark-mode specifications
* [ ] Pixely UI/UX Kit documentation and usage guidelines
* [ ] Example web templates for Pixely administration and extension UIs
* [ ] Figma reference: Tailwind Admin Dashboard UI Kit
  - https://www.figma.com/design/WrrGik3XDPZuPSXIqruw59/Free-Figma-Admin-Dashboard-UI-Kit---Tailwind-Admin--Community-?m=auto&is-community-duplicate=1&fuid=1677103082960936720
* [ ] Figma reference: Vision UI Dashboard — React + MUI
  - https://www.figma.com/design/1CWikkF7YdXsh4bFYlaSog/Vision-UI-Dashboard-React---MUI-Dashboard--Free-Version---Community-?m=auto&is-community-duplicate=1&fuid=1677103082960936720
* [ ] UI/UX reference: Staffu
  - https://staffu.mantrakshdevs.com/documentation/

### UI Components

* [x] Buttons (v-btn)
* [x] Inputs (v-text-field)
* [x] Selects (v-select)
* [ ] Checkboxes
* [ ] Radio buttons
* [ ] Switches
* [ ] Dialogs
* [x] Alerts (v-alert)
* [ ] Notifications
* [x] Cards (v-card)
* [x] Tables (v-data-table)
* [x] Pagination (v-pagination)
* [ ] Tabs
* [ ] Breadcrumbs
* [x] Loading states (built into v-btn/v-data-table)
* [ ] Empty states
* [ ] Error states

### Storybook

Storybook provides an isolated environment for developing and documenting Vue.js components.

* [ ] Storybook installation
* [ ] Storybook Vue.js integration
* [ ] Vuetify integration
* [ ] Pixely Design System integration
* [ ] Component stories
* [ ] Component documentation
* [ ] Interactive component examples
* [ ] Accessibility checks
* [ ] Responsive component previews
* [ ] Storybook development workflow

### UI Design & Prototyping

* [ ] UI/UX design workflow
* [ ] Figma or equivalent free design tool
* [ ] Administration wireframes
* [ ] Administration layout mockups
* [ ] Design System documentation
* [ ] Component specifications
* [ ] Responsive mockups
* [ ] Dark mode mockups

### Dashboard

* [ ] Administration dashboard
* [ ] System status
* [ ] Extension status
* [ ] Platform statistics
* [ ] Dashboard widgets
* [ ] Recent activity
* [ ] Quick actions

---

## S4 — Extension SDK v2


The next SDK generation standardizes how extensions declare capabilities consumed by Core and Platform surfaces.

### Capability model

* [x] Capability enum (`navigation`, `routes`, `blocks`, `settings`, `permissions`)
* [x] Navigation capability contract
* [x] Route capability contract
* [x] Block capability contract
* [x] Typed settings capability contract
* [x] Capability registry
* [x] Extension Manager API exposes resolved capabilities
* [x] Core route registration from extension declarations
* [x] Core navigation registry from extension declarations
* [x] Block registry with namespaced identifiers, schema/surface validation, and protected API
* [x] Typed settings schema API endpoint
* [x] Public block sanitizer: allowlisted block types, bounded text, safe URL schemes, and omission of malformed/unknown blocks
* [x] Generated admin settings form
* [x] Frontend extension capability loader (typed block metadata, surface filtering, caching, and navigation loading)
* [x] Extension generator updated for SDK v2 capabilities
* [x] SDK v2 surface structure documentation
* [x] Frontend dynamic route registry
* [x] Trusted frontend block renderer contract with a local allowlist and surface enforcement

### Current SDK adoption

* Gallery: navigation + routes + permissions
* Files: navigation + routes + typed settings + permissions
* Translations: navigation + routes + permissions
* Tuleap: navigation + routes + permissions
* CinemaMovie: navigation + routes + permissions
* Existing lifecycle, dependencies, configuration and migration mechanisms remain compatible

## v0.7.0 - Database-backed Extension Registry (S5)

### Extension Runtime State

* [x] Persist extension enabled/disabled state in the `extension_states` database table
* [x] Keep extension manifests and PHP code as the source of identity, version and capabilities
* [x] Import legacy `storage/pixely/extensions.json` records idempotently without overwriting database-managed state
* [x] Keep fresh-install migrations bootable before the new table exists
* [ ] Run repository and migration/import command tests
* [x] Document the migration and rollback workflow

## U1 — Pixely Update Manager Foundation

The Update Manager provides one orchestration boundary for platform dependencies and installable extensions, plugins and themes. The official Pixely Registry is the authoritative release catalogue; Pixely, GitHub and GitLab may host release artifacts.

### Architecture and contracts

* [x] Record the official-registry and artifact-hosting decision (ADR-0009)
* [x] Document the Update Manager boundaries, lifecycle and security requirements
* [x] Define registry, artifact-source, verifier and installer contracts
* [x] Define immutable update query, release, artifact, plan and installation DTOs
* [x] Define component types, release channels and artifact providers
* [x] Add DTO invariant unit tests
* [ ] Implement registry, hosting, verification and installation adapters (U3–U5)
* [x] Implement Composer/npm dependency adapters (U2)
* [x] Implement U6.1: read-only Registry-backed extension discovery/plans and update history

## v0.5.0 - Extension SDK

The Extension SDK provides a stable foundation for building independent Pixely extensions.

### Extension Structure

* [x] Extension manifest
* [x] Extension contract
* [x] Extension service providers
* [x] Extension routes
* [x] Extension API routes
* [x] Extension models
* [x] Extension controllers

### Extension Lifecycle

* [x] Registration
* [x] Discovery
* [x] Boot
* [x] Enable
* [x] Disable
* [x] Dependency validation
* [x] State persistence

### Configuration

* [x] Default configuration
* [x] Configuration overrides
* [x] Configuration persistence
* [x] Configuration access
* [x] Configuration removal

### Database

* [x] Extension migrations
* [x] Migration versioning
* [ ] Extension database isolation
* [ ] Migration rollback
* [x] Migration status
* [ ] Migration compatibility checks

### Assets

* [ ] Extension assets
* [ ] Asset publishing
* [ ] Frontend assets
* [ ] Extension views
* [ ] Extension Vue components
* [ ] Extension frontend routes

### Versioning

* [x] Extension manifest version
* [x] Extension version compatibility
* [ ] Platform / extension compatibility rules
* [x] Extension upgrade mechanism

#### Incremental upgrade mechanism (planned — replaces "update = re-upload full zip")

Today, `update()` replaces an extension's entire directory from a new zip. The target model: an extension ships versioned upgrade steps, applied incrementally from the currently installed version up to the target version — closer to database migrations than a full package swap.

* [x] Extension declares an ordered list of version steps
* [x] Example step semantics: bugfix step (no schema change) vs schema-changing step (add columns + backfill)
* [x] Installed version tracked separately from manifest version (`extension_installed_versions`)
* [x] Update flow applies only pending steps between installed and target version, each in its own transaction, partial success preserved on failure
* [x] "Update available" detection via semver comparison (reject update if package version ≤ installed version)
* [x] Full-zip-replace flow remains for new installs; incremental steps for updates

### Developer Experience

* [x] Extension generator — `php artisan make:extension <name>` scaffolds an SDK v2 extension; validates names, avoids overwriting existing extensions, and creates backend, API, frontend, and test starters
* [ ] Extension development template
* [x] Extension testing helpers
* [x] Extension SDK documentation
* [x] Extension development guidelines
* [x] Extension frontend guidelines
* [x] Extension Design System guidelines
* [x] Extension Storybook guidelines (guidance only; Storybook integration deferred)

### Extension Quality & Testing

Every Pixely extension and platform feature must provide automated tests covering
backend, frontend and end-to-end behaviour.

* [ ] Backend unit tests
* [ ] Backend functional tests
* [ ] Frontend unit tests
* [ ] Frontend functional tests
* [ ] End-to-end tests with Playwright
* [ ] All test suites runnable locally
* [ ] All test suites runnable in CI/CD
* [ ] Test commands separated by category
* [x] Extension testing helpers
* [ ] Extension test fixtures
* [x] Extension testing documentation

#### Coverage Quality Gate

PHP backend coverage is measured with `pcov`. The unit and functional jobs each upload a Clover report, and the `coverage-gate` job merges them (a line counts as covered when either suite covers it) with `scripts/coverage-gate.mjs`, a dependency-free script, instead of the `phpcov` package, which would have required changing `composer.lock`. See `docs/development/continuous-integration.md`.

* [x] Generate PHP coverage reports
* [x] Enforce minimum 80% PHP coverage
* [x] Fail CI when coverage is below 80%
* [x] Block production eligibility when coverage is below 80%
* [ ] Measure the baseline on the first CI run; if it is below 80%, set `PHP_COVERAGE_MIN` to the measured value and raise it step by step
* [ ] Frontend (Vitest) coverage report and gate

---

## v0.6.0 - Platform API

### API Foundation

* [x] API route architecture
* [x] Extension-owned API routes
* [x] API middleware
* [x] JSON API responses
* [x] API versioning
* [x] API error format
* [x] API query parser
* [x] API query applier
* [x] API pagination
* [x] API filtering
* [x] API sorting
* [x] API relationships / includes

### REST API

* [x] Gallery listing endpoint
* [x] Gallery detail endpoint
* [x] Gallery upload endpoint
* [x] Gallery update endpoint
* [x] Gallery delete endpoint
* [x] Generic extension API conventions
* [x] API pagination
* [x] API filtering
* [x] API sorting
* [ ] API relationship documentation
* [ ] API validation standardisation

### JSON:API Migration (future)

The current API response format (`{ data }`, `{ data, meta }`, `{ error }`) is stable and used across the frontend. A future migration to strict JSON:API compliance is planned but deferred to avoid blocking frontend progress.

* [ ] JSON:API resource object format (`type`, `id`, `attributes`, `relationships`)
* [ ] JSON:API error array format (`errors[]` with `status`, `code`, `title`, `detail`, `source`)
* [ ] JSON:API `links` (self, pagination `next`/`prev`)
* [ ] `Content-Type: application/vnd.api+json` content negotiation
* [ ] Rewrite `ApiResponse` / `ApiCollectionResponse` / `ApiError` for JSON:API
* [ ] Update `openapi.yml` schemas for JSON:API
* [ ] Update frontend API client and types for JSON:API
* [ ] Migration tests

### API Authentication

* [ ] API authentication
* [ ] API tokens
* [ ] Token permissions
* [ ] Extension API permissions
* [ ] Personal access token management UI (create, name, scope, revoke, last-used tracking)

### OpenAPI

OpenAPI documentation is maintained through extension-owned API definitions and generated centrally by the platform.

Each extension provides its own OpenAPI API definition. The platform collects these definitions, validates them, and generates the public OpenAPI specification.

The generated docs/api/openapi.yml is an output artifact and must not be maintained manually.

* [x] OpenAPI specification structure
* [x] Initial openapi.yml
* [x] Extension-owned OpenAPI API definitions
* [x] Extension OpenAPI definition discovery
* [x] Extension OpenAPI definition validation
* [x] OpenAPI path validation
* [x] OpenAPI operation validation
* [x] Required operationId validation
* [x] Required responses validation
* [x] Duplicate OpenAPI path detection
* [x] Duplicate operationId detection
* [x] Merge extension OpenAPI definitions
* [x] Generate openapi.yml
* [x] Validate generated openapi.yml
* [x] OpenAPI validation Artisan command
* [x] Automated OpenAPI generation tests
* [x] Automated OpenAPI validation tests
* [ ] OpenAPI relationship documentation
* [ ] OpenAPI authentication documentation
* [ ] OpenAPI examples
* [ ] Document OpenAPI generation workflow
* [ ] Document extension OpenAPI definition workflow

### Swagger UI

Swagger UI is the primary interactive interface for exploring and testing the generated API documentation.

* [ ] Swagger UI integration
* [ ] Swagger UI Docker integration
* [ ] Connect Swagger UI to generated `openapi.yml`
* [ ] Interactive API exploration
* [ ] API request testing
* [ ] Authentication testing
* [ ] Swagger UI development workflow
* [ ] Swagger UI documentation

### API Examples

* [ ] API examples
* [ ] Gallery API examples
* [ ] Filtering examples
* [ ] Sorting examples
* [ ] Pagination examples
* [ ] Relationship examples
* [ ] Error response examples

### Public SDK

* [ ] Public API SDK
* [ ] PHP SDK
* [ ] JavaScript / TypeScript SDK
* [ ] SDK authentication
* [ ] SDK documentation

---

## v0.7.0 - Administration Platform

### Extension Manager

* [x] Extension registration
* [x] Extension discovery
* [x] Extension state management
* [x] Enable extension
* [x] Disable extension
* [x] Install extension
* [x] Uninstall extension
* [x] Update extension
* [x] Extension version management
* [x] Dependency visualization
* [x] Extension details page
* [x] Extension configuration page
* [x] Extension-defined navigation tabs
* [x] Favourite tabs/sections per administrator
* [x] Permission-aware UI

#### Extension Manager UI (reference: Mediboard modules screen, reviewed 2026-08)

* [x] Two tabs — adapted to "Enabled (N)" / "Disabled (N)": Pixely has no catalog of known-but-absent modules the way Mediboard does; an extension discovered on disk is registered and already installed by definition, so "Installed/Not installed" doesn't map to anything real here
* [x] Table columns: name, dependencies, Configurer button, version, Enabled toggle, actions (details/config/update/uninstall)
* [ ] "Type" column — not built: nothing in `ExtensionManifest` categorizes extensions today, and every row in this table is an extension by definition (Core modules aren't toggleable entries here), so there's no second dimension to show yet
* [ ] "Visible" toggle — not built: a disabled extension's nav entries already disappear entirely (`AdminNav.vue` hides anything gated on a disabled extension's permissions), so a second, independent visibility flag would need new state with no clear use case driving it yet
* [x] "Activer la suppression" safety toggle — already existed, kept as-is
* [ ] Bulk "Update all modules (N)" action — not built: Pixely has no update-availability detection (updates are manual zip uploads per extension via `ExtensionInstallController`, there's no external registry to diff versions against)
* [x] Per-extension "Configurer" button opens the extension configuration page/modal — already existed, kept as-is

### User Management

* [ ] User listing
* [ ] User creation
* [ ] User editing
* [ ] User deletion
* [ ] User profile
* [ ] Role management
* [ ] Permission management

### Settings

* [ ] Administration settings
* [ ] Extension configuration UI
* [ ] Platform configuration UI
* [ ] User preferences UI
* [ ] Language selection
* [ ] Theme selection

### Administration Infrastructure

* [ ] Reusable administration data tables
* [x] Reusable CRUD forms (modal-based, applied to Users/Roles/Gallery)
* [ ] Form validation system (client-side rules in place per form; no shared reusable rule set yet)
* [x] Notification system (toast: info, success, warning, error)
* [x] Confirmation dialogs (destructive action confirmation)
* [ ] Error handling
* [x] API loading states
* [ ] API error states
* [ ] Permission-aware UI
* [ ] Global settings/configuration search (find any setting across platform + extensions)
* [ ] Translation management interface (view/edit every translation key, platform and extensions, in one place)

#### Translation Management UI (reference: Mediboard translation screen, reviewed 2026-08)

* [ ] Filter by module (Core, or a specific installed extension), target language, and reference language
* [ ] Per-category completion percentage (e.g. "70.69% — 5297/7493 terms"), with a visible progress indicator
* [ ] Inline-editable translation rows: key on the left, editable text field with the current translation on the right
* [ ] Warning indicator on a row with a suspect/incomplete translation
* [ ] Save per category/section rather than only a single global save
* [ ] Applies uniformly to Core strings and to any installed extension's own translation files

# Platform Build & Maintenance

The platform should provide a visual build and maintenance interface allowing administrators or developers to monitor and execute common application maintenance operations.

### Build System

* [ ] Visual build interface
* [ ] Display current application version
* [ ] Display current environment
* [ ] Display build status
* [ ] Display build progress
* [ ] Display build steps
* [ ] Display build output / logs
* [ ] Display build errors
* [ ] Display build duration
* [ ] Display build completion status

### Composer Dependency Management

* [ ] Display installed Composer packages
* [ ] Display current package versions
* [ ] Detect available package updates
* [ ] Display packages requiring updates
* [ ] Display package version changes before update
* [ ] Execute Composer dependency update
* [ ] Execute targeted package updates
* [ ] Display Composer update progress
* [ ] Display Composer output / logs
* [ ] Detect Composer update errors
* [ ] Verify application after dependency updates

### Cache Management

* [ ] Visual cache management interface
* [ ] Clear application cache
* [ ] Clear configuration cache
* [ ] Clear route cache
* [ ] Clear view cache
* [ ] Clear compiled framework cache
* [ ] Provide a single "Clear All Caches" operation
* [ ] Display cache operation progress
* [ ] Display cache operation result
* [ ] Display cache operation errors

### Application Build Pipeline

* [ ] Define a central application build pipeline
* [ ] Execute build steps sequentially
* [ ] Display each build step status
* [ ] Display pending steps
* [ ] Display running step
* [ ] Display completed steps
* [ ] Display failed steps
* [ ] Allow build cancellation where technically possible
* [ ] Preserve build logs
* [ ] Provide build history
* [ ] Display build start and completion timestamps

### Maintenance Operations

* [ ] Application maintenance mode
* [ ] Enable maintenance mode before destructive operations
* [ ] Disable maintenance mode after successful operations
* [ ] Automatic recovery after failed operations
* [ ] Display maintenance operation history
* [ ] Permission-aware maintenance actions
* [ ] Confirmation dialogs for destructive operations

### Platform Health Dashboard (reference: Symfony-style Health Dashboard, reviewed 2026-08)

* [ ] Overview tab: PHP (version, server count, timezone, architecture, SAPI), Database (engine, version, storage engine, uptime), Cache (APCu/Redis/OPcache hit rate and memory usage side by side), Framework (Laravel version, debug mode, environment, maintenance/EOL dates if tracked)
* [ ] "Last hour" live panel: response time trend, request count, error rate, slow query count, failed authentication count — each with a small sparkline
* [ ] Alerts tab: surfaced platform-level warnings (e.g. approaching EOL, cache memory near limit, elevated error rate)
* [ ] Log cross-referencing tab ("Croisement des journaux"): correlate entries across log sources for a given time window
* [ ] General server info tab

### Developer / Administration UI

* [ ] Build dashboard
* [ ] Maintenance dashboard
* [ ] Composer package management page
* [ ] Cache management page
* [ ] Build history page
* [ ] Build logs viewer
* [ ] Real-time build progress
* [ ] Notifications for completed operations
* [ ] Error reporting interface

### Security

* [ ] Restrict build operations to authorised users
* [ ] Restrict Composer operations to authorised users
* [ ] Restrict cache operations to authorised users
* [ ] Protect maintenance operations
* [ ] Audit administrative operations
* [ ] Prevent arbitrary command execution through the UI
* [ ] Validate and whitelist executable maintenance operations

### Long-Term Goal

The administration interface should provide a visual equivalent of the application's maintenance and build workflow.

For example:

```text
Application Build
──────────────────────────────────────────────

✓ Checking environment
✓ Installing Composer dependencies
✓ Clearing application cache
● Building application
○ Running tests
○ Generating OpenAPI documentation
○ Building frontend assets

Progress: ███████████████░░░░░░░░ 62%

Current operation:
Building application...

[ View logs ]

──────────────────────────────────────────────
```

The system should make long-running maintenance and build operations observable without requiring administrators to execute CLI commands manually.

---

## v0.8.0 - Developer Sample Extension

The Sample Extension is a complete reference implementation designed to demonstrate how developers can build a Pixely extension.

The initial sample is a **Cinema / Movie Catalogue**.

### Sample Extension Foundation

* [ ] Sample extension manifest
* [ ] Sample extension registration
* [ ] Sample extension service provider
* [ ] Sample extension configuration
* [ ] Sample extension migrations
* [ ] Sample extension models
* [ ] Sample extension controllers
* [ ] Sample extension API
* [ ] Sample extension administration routes
* [ ] Sample extension Vue.js integration

### Movie Catalogue

* [ ] Movie model
* [ ] Movie title
* [ ] Movie description
* [ ] Movie release date
* [ ] Movie duration
* [ ] Movie language
* [ ] Movie age rating
* [ ] Movie poster
* [ ] Movie trailer
* [ ] Movie status
* [ ] Movie creation
* [ ] Movie editing
* [ ] Movie deletion
* [ ] Movie listing
* [ ] Movie detail

### Directors

* [ ] Director model
* [ ] Director creation
* [ ] Director editing
* [ ] Director deletion
* [ ] Director assignment to movies
* [ ] Director administration interface

### Actors

* [ ] Actor model
* [ ] Actor creation
* [ ] Actor editing
* [ ] Actor deletion
* [ ] Actor assignment to movies
* [ ] Actor administration interface
* [ ] Character / role information

### Trailers & Media

* [ ] Trailer model
* [ ] Trailer URL
* [ ] Multiple trailers
* [ ] Trailer administration
* [ ] Video preview
* [ ] Poster management
* [ ] Media relationships

### Favourites

* [ ] Favourite model
* [ ] Add movie to favourites
* [ ] Remove movie from favourites
* [ ] Favourite listing
* [ ] Favourite API
* [ ] Favourite administration interface

### Sample Extension API

* [ ] Movie listing endpoint
* [ ] Movie detail endpoint
* [ ] Movie creation endpoint
* [ ] Movie update endpoint
* [ ] Movie deletion endpoint
* [ ] Director endpoints
* [ ] Actor endpoints
* [ ] Favourite endpoints
* [ ] Trailer endpoints
* [ ] API filtering
* [ ] API sorting
* [ ] API pagination
* [ ] OpenAPI documentation

### Sample Extension Administration

The Sample Extension is intentionally implemented primarily as an administration example.

* [ ] Movie administration dashboard
* [ ] Movie listing
* [ ] Movie creation form
* [ ] Movie editing form
* [ ] Movie deletion
* [ ] Movie detail view
* [ ] Director management
* [ ] Actor management
* [ ] Trailer management
* [ ] Favourite management
* [ ] Poster upload
* [ ] Image preview
* [ ] Video preview
* [ ] Form validation
* [ ] API integration
* [ ] Loading states
* [ ] Empty states
* [ ] Error states
* [ ] Permission-aware actions

### Developer Examples

* [ ] Complete extension example
* [ ] Backend / frontend interaction example
* [ ] API consumption example
* [ ] CRUD example
* [ ] Relationships example
* [ ] File upload example
* [ ] Media management example
* [ ] Form validation example
* [ ] Filtering example
* [ ] Sorting example
* [ ] Pagination example
* [ ] Permissions example
* [ ] Configuration example
* [ ] Vue.js component example
* [ ] Storybook component example
* [ ] Design System usage example

---

## v1.0.0 - Gallery Extension

The Gallery Extension is the first complete Pixely Platform extension and the first major functional extension.

### Gallery Foundation

* [x] Gallery extension
* [x] Gallery manifest
* [x] Gallery service provider
* [x] Gallery web routes
* [x] Gallery API routes
* [x] Gallery photo model
* [x] Gallery database structure

### Gallery Web

* [x] Gallery web route
* [ ] Gallery listing page
* [ ] Photo detail page
* [x] Photo upload interface
* [ ] Photo editing interface
* [ ] Photo deletion interface
* [ ] Gallery administration interface
* [ ] Gallery administration dashboard

### Gallery API

* [x] `GET /api/v1/gallery`
* [x] `GET /api/v1/gallery/{photo}`
* [x] `POST /api/v1/gallery/upload`
* [x] `PUT /api/v1/gallery/{photo}`
* [x] `DELETE /api/v1/gallery/{photo}`
* [x] Gallery pagination
* [x] Gallery filtering
* [x] Gallery sorting

### Gallery Upload

* [x] Image validation
* [x] Image storage
* [x] Photo database persistence
* [x] Stored file verification
* [x] Stored file deletion
* [x] Upload API tests
* [ ] Image resizing
* [ ] Thumbnail generation
* [ ] Image optimization

### Albums

* [ ] Album model
* [ ] Album creation
* [ ] Album editing
* [ ] Album deletion
* [ ] Album / photo relationship
* [ ] Album API
* [ ] Album interface
* [ ] Album administration

### Photos

* [x] Photo model
* [x] Photo creation
* [x] Photo retrieval
* [x] Photo update
* [x] Photo deletion
* [ ] Photo metadata
* [ ] Photo visibility
* [ ] Photo ordering

### Comments

* [ ] Comment model
* [ ] Comment creation
* [ ] Comment editing
* [ ] Comment deletion
* [ ] Comment moderation
* [ ] Comment API
* [ ] Comment administration

### Tags

* [ ] Tag model
* [ ] Photo tagging
* [ ] Tag management
* [ ] Tag API
* [ ] Tag administration

### Search

* [ ] Photo search
* [ ] Album search
* [ ] Tag search
* [ ] Search API
* [ ] Search filters
* [ ] Administration search interface

### EXIF

* [ ] EXIF extraction
* [ ] EXIF storage
* [ ] Camera information
* [ ] GPS metadata
* [ ] EXIF privacy controls
* [ ] EXIF administration

---

## v1.0.1 - Tuleap Extension (sprint management dashboard)

A business-tooling extension built on top of the platform: a sprint
management dashboard that proxies a team's Tuleap instance (projects,
milestones, burndown, sprint history) alongside data the extension owns
locally (team roster, CAF/capacity, sprint objectives, retrospectives).
Ported from a standalone Node.js/Vue prototype (`Dashboard_Tuleap/`) that
predates the Pixely extension model.

### Tuleap Foundation

* [x] Tuleap extension, manifest, service provider
* [x] Tuleap database structure (Tuleap projects/milestones cache, sprint config, CAF, retro actions, app config, generic cache table)
* [x] `TuleapRepositoryInterface` / `TuleapRepository` (local persistence)
* [x] `TuleapServiceInterface` / `TuleapService` (Tuleap API proxy + business logic — was incomplete/non-instantiable before this sprint)
* [x] `TuleapUnavailableException` / `TuleapApiException` (rendered via the platform-standard `ApiError` envelope)

### Tuleap API

* [x] `GET /api/v1/tuleap/ping`
* [x] `GET /api/v1/tuleap/projects` (paginated, 30-day cache)
* [x] `GET /api/v1/tuleap/projects/{id}`
* [x] `GET /api/v1/tuleap/projects/{id}/members`
* [x] `GET /api/v1/tuleap/projects/{id}/milestones`
* [x] `GET /api/v1/tuleap/milestones/{id}/stats` (alerts: stale, no points, no assignee, no GitLab link, orphaned analysis)
* [x] `GET /api/v1/tuleap/milestones/{id}/burndown`
* [x] `GET /api/v1/tuleap/projects/{id}/sprint-history` (predictability, commitment respect, capacity — cached per sprint)
* [x] Local CRUD: team members, sprint config, CAF, retro actions, app config, cache management
* [ ] Automated feature tests for the Tuleap API (not written yet — no PHP/Docker available to run `php artisan test` while building this)

### Tuleap Frontend

* [x] Dashboard (KPIs, alerts, burndown, per-person breakdown)
* [x] Sprint Planning (objective, confidence, CAF, theoretical vs. actual capacity)
* [x] Sprint Review (predictability, commitment respect, burndown, type breakdown)
* [x] Retrospective (5-column Kanban + automatic carry-over of missed action-plan items)
* [x] Sprint Analytics / Tendances (historical trend chart, detail table)
* [x] Team Settings (roster, CAF)
* [x] System Settings (Tuleap access-token configuration, cache management)
* [x] Shared components: StatCard, AvatarStack, AlertsPanel, BurndownChart (hand-rolled SVG, no charting library), ProjectSprintSelector
* [ ] Full-screen "presentation mode" (confetti, animated counters) — deliberately not ported, cosmetic rather than reporting
* [ ] Microsoft Whiteboard retrospective import — deliberately not ported, would need the `jszip` dependency plus parsing of a proprietary export format
* [ ] Tuleap login via username/password — replaced by direct personal access token entry, consistent with the existing `ConfigController` design

---

# v1.1.0 - Platform Tooling & Developer Experience

This milestone gathers operational and developer-facing tools that support running, debugging, and extending Pixely once the core administration platform is stable. Each sub-area is independent and can be scheduled as its own sprint.

## System Observability

* [x] System log viewer (Laravel log files, filterable by level/date)
* [x] Redis cache browser (keys, values, TTL, manual eviction)
* [x] Read-only database browser (tables, columns, row preview)
* [x] Ad-hoc raw SQL query tool (read-only, permission-gated, validated single-SELECT)
* [ ] Object relationship viewer (visualize a model's internal + cross-extension relationships)

### Database Explorer (dedicated admin-only extension)

A dedicated extension, admin-only, complementing the raw SQL tool with a guided, visual, step-based interface — no SQL knowledge required to inspect or query data safely. Reference: a Mediboard-style query builder (screenshots reviewed 2026-08).

#### Query Builder — step wizard (`v-stepper`, 6 steps)

* [ ] Step 1 — Choix des classes: pick a main class/table, then add joined classes/tables via their relationships (tabbed view per joined class)
* [ ] Step 2 — Colonnes à afficher: pick displayed fields per class (tabbed field picker with search), drag-and-drop reordering of selected columns, per-column display label editable inline
* [ ] Step 3 — Contraintes: WHERE clause builder, AND/OR groups, "Ajouter une contrainte" opens a field-picker modal (tabbed by class) → then an operator select per field (`=`, `!=`, `<`, `<=`, `>`, `>=`, `like`, `between`, `in`, `is null`, `is not null`) with the matching value input(s)
* [ ] Step 4 — Options supplémentaires: two panels, "Groupement" (GROUP BY builder) and "Ordonnancement" (ORDER BY builder, numbered priority when multiple columns)
* [ ] Step 5 — Contraintes post-groupement: HAVING clause builder, same constraint UI as step 3, applied after GROUP BY
* [ ] Step 6 — Validation: read-only generated SQL preview (syntax highlighted), "Exécuter la requête" button, and a query-plan explanation table (selection type, table, access type, possible keys, chosen key, key length, reference, row count, extra info) — i.e. a friendly `EXPLAIN` rendering
* [ ] Live visual/drag-and-drop preview of the constructed query at every step, not just the final one

#### Query execution

* [ ] Configurable maximum execution time per query (admin-wide setting)
* [ ] Optional override to allow unlimited execution time (explicit opt-in, off by default)
* [ ] Execute and display results in a table
* [ ] Query timeout enforcement server-side, not just a UI setting

#### Saved query library

* [ ] Query list page: search by name, filter by last-execution date range, toggle "Toutes" / "Mes requêtes"
* [ ] "Nouvelle requête" (start the step wizard) and "Importer une requête" (import a previously exported query definition)
* [ ] Each saved query shows: name, owner (with a distinguishing colour/avatar), version count, "Aperçu" (preview), download, and history actions
* [ ] Query versioning: multiple versions per query, one marked "Active"; version history browsable
* [ ] Query locking: a query can be explicitly locked ("Verrouiller la requête") to prevent further edits
* [ ] Per-query statistics (execution count/history, expandable)

#### Query properties / export configuration

* [ ] CSV export format settings per query: field separator, field delimiter, encoding (e.g. UTF-8, ISO-8859-1)
* [ ] Toggle: show column names on the first line
* [ ] Toggle: translate result fields on execution/export (i.e. apply platform localization to displayed values, not just labels)
* [ ] Per-query access token(s), for triggering/exporting a saved query without interactive login (scoped, revocable)
* [ ] "Export de vue" — export the query as a reusable database view definition

#### Permissions

* [ ] New permissions following the established convention: `database-explorer.queries.view`, `database-explorer.queries.manage`, `database-explorer.queries.delete`, `database-explorer.queries.execute` (separate from `manage`, since running a query and being able to edit/save one are different risk levels)
* [ ] Query access tokens carry their own scope, independent of the creating user's session permissions

## Scheduled Tasks & Data Export

* [ ] Scheduled task registry (cron-style, visible in administration)
* [ ] Scheduled data export jobs (recurring exports to file/storage)
* [ ] Task execution history and failure alerts

## Data Import / Export

* [ ] CSV import
* [ ] CSV export
* [ ] XML import
* [ ] XML export
* [ ] SQL dump import
* [ ] SQL dump export
* [ ] Import validation and dry-run preview
* [ ] Export/import audit trail (who exported/imported what, when)

## PDF Generation

* [ ] PDF generation service (Core, reusable by any extension)
* [ ] Print-friendly data views (e.g. print a Gallery album, a user list)
* [ ] Fillable/editable PDF content
* [ ] PDF template system (extension-defined templates)

## Form Builder

* [ ] Dynamic form builder (field types, choices, validation rules)
* [ ] Form-to-report generation (submitted data rendered as a report)
* [ ] Form data retrieval into a document (PDF/CSV export of submissions)

## Messaging

* [ ] Messaging Core abstraction (source-agnostic)
* [ ] POP3/IMAP mailbox integration
* [ ] Message broker integration (Redis Pub/Sub)
* [ ] Message broker integration (RabbitMQ)
* [ ] Message broker integration (Kafka)
* [ ] Messaging configuration UI (choose/configure the active source)

## Audit & History

* [ ] Data change history (what changed, old/new value, per record)
* [ ] User activity journal (creations, deletions, updates, filterable by user/date/object)
* [ ] Audit log administration UI

## Design References

Reviewed as visual/UX references for the future Pixely Design System (not to be adopted wholesale — used for inspiration on layout, navigation, and component patterns):

* Vuestic Admin
* AdminLTE-based free Vue templates (dashboardpack.com demos)
* Colorlib Vuetify admin templates (colorlib.com/wp/vuetify-templates)

---

# Historical Future Extensions — reassessed by the V4 sequence above

Pixely Platform is designed to support multiple independent extensions.

## Blog Extension

* [ ] Articles
* [ ] Categories
* [ ] Tags
* [ ] Comments
* [ ] Publishing workflow
* [ ] Blog API
* [ ] Blog administration
* [ ] Blog frontend

## Shop Extension

* [ ] Products
* [ ] Categories
* [ ] Cart
* [ ] Orders
* [ ] Payments
* [ ] Shop API
* [ ] Shop administration
* [ ] Shop frontend

## Media Extension

* [ ] Media library
* [ ] File management
* [ ] Storage abstraction
* [ ] Image processing
* [ ] File metadata
* [ ] Media administration

## Music Extension

* [x] Track/album/artist/genre data model and rights gate
* [x] Catalog ingestion service
* [x] Admin API & management
* [ ] **Public Experience (`/pixely-music`):**
  - Public track, album, artist library and music video streaming / playback.
  - Read-only public proxy API (`/api/v1/public/music/...`) with rate limiting and strict rights enforcement (unknown rights never exposed).
* [ ] **Authenticated User Space & Advanced Actions (requires login: full registration form or OAuth 2.0):**
  - Personal playlists creation and management.
  - Favorites / liked tracks.
  - Video & music conversion and download to MP3 / MP4 (integrated with Media Converter extension).

## Media Conversion Extension

* [ ] Video → MP3 conversion
* [ ] Video → MP4 (re-encode/transcode)
* [ ] Document → PDF conversion (Word, LibreOffice formats)
* [ ] PDF → editable document conversion
* [ ] Conversion job queue and status tracking
* [ ] Conversion API
* [ ] Conversion administration

## Transport Extension

* [ ] Ride request (taxi / Uber-style / VTC)
* [ ] Map display with live itinerary
* [ ] Distance (km) and duration estimation
* [ ] Toll estimation
* [ ] Transport provider integration(s)
* [ ] Transport API
* [ ] Transport administration

## Internationalization (i18n)

Frontend translation foundation — the Translations extension's admin
tool (file discovery/read/write, per-module lang directories) already
existed, but nothing in the admin UI actually consumed it: every view
had hardcoded English or French strings baked in directly, with no
mechanism to switch language at all.

* [x] `TranslationRepository` moved from the Translations extension into Core (`App\Core\Translations\Services`) — it only ever depended on `ExtensionManager` and other Core classes, so it was misplaced: Core must never depend on an extension, and this repository is needed for basic i18n to function regardless of whether the Translations *management* extension is even installed
* [x] Public, unauthenticated `GET /api/v1/locales/{locale}` (`LocaleCatalogController`, Core) — merges every module's every translation group for a locale into one nested `{module: {group: {key: value}}}` payload. Deliberately separate from the Translations extension's own gated API (`translations.strings.view/manage`, for the *editing* screen) — this one has to work before login too, since the login screen itself needs translated text
* [x] Frontend: `useI18nStore` (Pinia) loads and caches the catalog; a lightweight custom `$t(key, fallback, replacements?)` — no vue-i18n dependency, a flat key lookup with `:name`-style placeholder substitution was all that was needed. Registered as a global property (`$t(...)` directly in any template, no per-component import) plus an exported `translate` function for use inside `<script setup>` as `t(...)`
* [x] Locale resolution: browser language guess on first load (so the login screen is translated too) → the user's own saved `locale` preference (Users → My Profile → Preferences, already existed as a UserSetting field) once authenticated and loaded
* [x] Convention: **not invented for this sprint** — `.claude/skills/PP_translation/SKILL.md` already specified one (missed at first, corrected once found). Every key is `<module>.<group>.<category>.<name>`: module = `core` or an extension id, group = the lang file name, category is one of `object` (an entity's field label, e.g. `core.entities.object.role.name`, nesting a `.hint` sibling key for its tooltip — the one category allowed to nest), `action` (a button/link, e.g. `core.roles.action.edit_role`), `title` (a page/dialog/section heading), `msg` (a toast, confirm-dialog body, or any other display text), `preference` (a user preference field), or `permission` (a human-readable label for one exact permission string — not built out yet, see below). A handful of truly universal words (Save, Cancel, Delete, View, Manage...) live once in `core.common.action.*` / `core.common.msg.*` rather than being repeated in every group
* [x] Convention: every new UI string gets an entry in **both** `lang/en/<group>.php` and `lang/fr/<group>.php` at the time it's written, not after — going forward, adding only one locale's file is treated as an incomplete change
* [x] Tooltips/descriptions: plain HTML `title="..."` attributes (native browser tooltip) on interactive elements, translated the same way as any other string, rather than a separate Vuetify `v-tooltip` per element
* [x] Fully retrofitted as the reference implementation: `ProfileView.vue` (including a new language selector, wired to switch `$t` immediately on save) and `RolesView.vue` (page header, role cards, the users-with-roles table, the Droits existants matrix, and the full Edit Role dialog including the dynamically-grouped permission labels)
* [ ] `permission.<name>` category (one human-readable label per exact permission string, e.g. `permission.gallery_photos_manage`) — not built at all. The Roles UI's Accessibilité control shows a generic action word (View/Manage/Delete) next to the object name instead, which reads fine and didn't need this category yet; a flatter permission list (the pre-existing Permissions screen, `PermissionsView.vue`) would benefit from it more directly
* [x] Corrected the `object.*` structure to match the pattern already used (if sparsely) by `app/Extensions/Gallery/lang/{en,fr}/gallery.php`, found only after building `entities.php` the wrong way once: `object.<object>.<property>` resolves to a nested array with a `label` sub-key (and an optional `hint` sibling), not a bare string — every `object.*` reference needs `.label` appended
* [x] `LoginView.vue` and every nav label (`AdminNav.vue` + all 9 `nav.ts` files: Dashboard, Users, Roles & Permissions, Settings, Extensions, Gallery, Files, Tuleap, Translations) fully translated — `NavItem.label` can now be a function (`() => t(...)`) re-evaluated on every render so the sidebar updates immediately on a locale switch; `Tuleap` and `Files` extensions gained `ExtensionTranslatableInterface` (they didn't have it, so their lang files would never have been discovered)
* [ ] Retrofitting every other admin view (Tuleap's 7 views themselves, Extensions, Files, Settings, Users, Gallery, Permissions) — large, mechanical, repetitive work, not attempted yet beyond the reference views above

## Files Extension

A reusable file-handling extension, meant to be a dependency of other extensions (Gallery, future Shop, etc.) rather than each one reimplementing upload rules independently.

* [x] Configurable max upload size (global default + per-consuming-extension override)
* [x] Allowed file type whitelist (by extension and/or MIME type — e.g. png, jpg, zip, doc)
* [x] Configurable max number of files per upload batch
* [x] Thumbnail generation
* [ ] Image resize (on upload, and on-demand by requested dimensions)
* [x] Shared storage/validation service consumed by other extensions via a declared dependency (e.g. Gallery `requires: ['files']`)
* [x] Files API (upload, list, delete) usable standalone — `FileController`, permissions `files.view`/`files.manage`/`files.delete` declared via `ExtensionPermissionsInterface`, its own `files` table tracking every upload made through this API specifically. Gallery photos and the profile avatar keep their own separate storage (`photos.filename`, `users.avatar_filename`) and are not retroactively migrated into this registry — only new uploads made through the standalone API are tracked here
* [x] Files administration screen — grid view with image thumbnails/type icons, upload, delete, pagination (`/admin/files`)

### Planned consumers

* [x] Gallery Extension: photo upload delegates validation/thumbnailing to Files Extension instead of its own ad-hoc logic
* [ ] Shop Extension (future): product images use Files Extension the same way

## Translations Extension

Implements the Translation Management UI already specified under Administration Infrastructure (v0.7.0) as an actual installable extension, not a hardcoded Core feature — consistent with ADR-0001 ("Pixely is a Platform, not an Application").

* [x] Same feature set as already detailed in "Translation Management UI" (module/language filter, completion percentage, inline editing, per-category save)
* [x] Applies uniformly to Core strings and any installed extension's own translation files, discovered dynamically rather than hardcoded per module

### File List UI

* [ ] Visual file list
* [ ] Image thumbnails
* [ ] File type icons
* [ ] File name and metadata
* [ ] File size display
* [ ] Upload progress
* [ ] Upload status
* [ ] File actions
* [ ] Multi-file selection
* [ ] Drag and drop upload
* [ ] Vuetify Inset File List inspired design
* [ ] Responsive file list
* [ ] Empty state
* [ ] Error state

---

# Long-Term Platform Goals — unprioritized backlog

> These goals are directional and are not active sprint commitments. The ordered V4 sequence and current work table above take precedence.

### Extension Ecosystem

* [ ] Extension marketplace
* [ ] Extension installation
* [ ] Extension updates
* [ ] Extension dependency resolution
* [ ] Extension compatibility checks
* [ ] Extension security validation
* [ ] Extension ratings
* [ ] Extension documentation
* [ ] Extension developer portal

### Platform

* [ ] Multi-language platform
* [ ] Multi-site / multi-tenant hosting (deferred by ADR-0010; reopen only after a confirmed business requirement)
* [ ] Configuration management
* [ ] Event system
* [ ] Job / queue system
* [ ] Notification system
* [ ] Caching
* [ ] Logging and monitoring
* [ ] Audit system
* [ ] Backup system

### Database Architecture & Scalability

* [ ] Configurable external database connections: register multiple named connections (supported drivers, host/port/database, TLS options) through secure configuration rather than hard-coded connection details
* [ ] Connection management UI and API: test connectivity, display health/status, enable/disable a connection, and restrict management to authorised administrators
* [ ] Secure credential handling: keep secrets out of source control and logs; use environment/secret configuration and encrypted-at-rest storage where persisted credentials are required
* [ ] Per-connection schema versioning: track applied migration identifiers and versions independently for each managed database
* [ ] Versioned database migrations: ordered, repeatable and auditable upgrades, migration locks, preflight checks, dry-run/plan output, and clear failure reporting
* [ ] Safe migration policy: backups or verified recovery points before production migrations; document rollback limits for destructive or data-transforming migrations
* [ ] Primary/read-replica configuration for production: route writes and consistency-sensitive reads to the primary, and eligible read-only queries to configured replicas
* [ ] Replica health and lag monitoring, configurable fallback to the primary when a replica is unavailable or too far behind, and clear logging/metrics for routing decisions
* [ ] Tests for multiple connections, migration history isolation, read/write routing, replica failure, and stale-read-sensitive operations
* [ ] Operational documentation covering setup, credentials, replication prerequisites, migration procedures, recovery, and troubleshooting

### Frontend Platform

* [ ] Vue.js 3 platform architecture
* [ ] TypeScript architecture
* [ ] Vuetify integration
* [ ] Pixely Design System
* [ ] Storybook component library
* [ ] Material Design guidelines
* [ ] Theme system
* [ ] Dark mode
* [ ] Accessibility standards
* [ ] Responsive administration
* [ ] Reusable administration components

### Developer Platform

* [ ] Complete Extension SDK
* [ ] Extension generator
* [ ] Developer documentation
* [ ] API documentation
* [ ] Swagger UI
* [ ] OpenAPI generation
* [ ] CLI tooling
* [ ] Extension testing framework
* [ ] Frontend extension tooling
* [ ] Storybook extension tooling
* [ ] Sample extensions
* [ ] Developer tutorials
* [ ] Extension development cookbook

### Quality

* [ ] Unit test coverage
* [ ] Feature test coverage
* [ ] API test coverage
* [ ] Frontend test coverage
* [ ] Component test coverage
* [ ] Storybook component testing
* [x] Static analysis
* [x] Code style enforcement
* [ ] Security analysis
* [ ] Performance testing
* [ ] Accessibility testing
* [x] CI/CD pipeline

---

# Archived Execution Order — October 2026 snapshot (superseded by V4)

> Historical traceability only. Do not use this sequence to determine current priorities; use the V4 execution sequence and current work table above.

DONE (out of the original sequence)
 │
 ▼
Incremental extension upgrade mechanism (versioned steps, not full zip replace)
 │
 ▼
Extension Manager (registration/discovery/state/CRUD, nav tabs, favourites, permission-aware UI, Enabled/Disabled tabs) — complete, see detailed checklist for the 3 sub-items deliberately not built (Type column, Visible toggle, bulk Update-all)
 │
 ▼
Files Extension (upload/validation/thumbnailing, consumed by Gallery and the profile avatar upload — standalone Files API + admin screen still pending)
 │
 ▼
Translations Extension
 │
 ▼
Users: profile (avatar upload, bio, timezone) — self-service screen shipped
 │
 ▼
Tuleap Extension (sprint management dashboard) — delivered out of band, see v1.0.1
 │
 ▼
Users: preferences (theme, density, notification opt-outs) — shipped on the My Profile screen
 │
 ▼
Extension-declared permissions sync mechanism (manifest + automatic sync) — already done, corrects a previous roadmap mistake that had this marked as not started
 │
 ▼
Roles UI redesign (card grid matching the Material 3 reference layout, Edit Role modal grouping permissions by Core/Extension with a per-role user list) — shipped; also fixed RolesView.vue being entirely missing (the router imported a file that didn't exist, breaking the admin build)
 │
 ▼
Roles UI: Accessibilité control (adaptive 2/3-state) + Droits existants summary — shipped; Visibilité deliberately not built as a separate mechanism, see detailed checklist
 │
 ▼
Extension Manager UI (Enabled/Disabled tabs, adapted from Mediboard's Installed/Not-installed — Pixely has no not-yet-installed catalog) — shipped; Type column, Visible toggle and bulk Update-all deliberately not built, see detailed checklist
 │
 ▼
Files API (standalone) + Files administration screen — shipped; tracks new uploads made through its own API only, Gallery/avatar uploads keep their separate storage and aren't retroactively migrated into it
 │
 ▼
Extension settings screen — shipped: the config dialog now renders a form generated from each extension's declared defaults (field type inferred from the default value's own JS type: boolean/number/string/string-array get a proper widget, anything else falls back to a per-field JSON textarea) instead of one big raw JSON blob; also fixed GET /extensions/{id}/config returning only stored overrides (empty for a never-configured extension) instead of merging in the declared defaults
 │
 ▼
CURRENT
 │
 ▼
Sample Cinema Extension + frontend training
 │
 ▼
Gallery Administration (visual, albums, tags, search, EXIF)

# Archived Progress Snapshot — October 2026 (superseded by V4)

> Historical implementation snapshot only. Its feature descriptions and next-development focus predate CinemaMovie, Music/Lyrics, U18, Storybook, and the P2 Admin Shell.

The Pixely Platform currently has a functional extension foundation with:

* Extension contracts and manifests, discovery, lifecycle management
* Incremental (versioned-steps) upgrade path, applied per-transaction, partial success preserved on failure
* Extension state persistence (atomic, lock-protected)
* Extension Manager: install/enable/disable/uninstall/update, version management, dependency visualization, nav tabs, per-admin favourites, permission-aware UI
* Files Extension: upload size/type/batch validation, thumbnail generation, consumed by Gallery and by the profile avatar upload as a shared dependency
* Translations Extension: full translation management UI, applies to Core and any installed extension's own translation files
* Gallery extension (CRUD, upload, pagination, filtering, sorting, automated tests)
* Tuleap extension (sprint management dashboard — see v1.0.1): Tuleap API proxy, sprint stats/burndown/history, local team & retro data, 7 admin views
* Users: self-service profile screen (avatar, bio, timezone)
* Users: personal preferences (theme, density, email notifications), applied platform-wide via Vuetify's theme/defaults system
* Roles & permissions administration, including nested/child menu support, a card-based Roles UI (per-role user list with active/inactive status, Edit Role modal grouping permissions by domain with an adaptive Accessibilité control), and a read-only Droits existants matrix
* Extension Manager UI: Enabled/Disabled tabs (adapted from Mediboard's Installed/Not-installed, which doesn't map to Pixely's model), kept the existing dependency chips, config dialog, and uninstall safety toggle
* Files extension: standalone API (upload/list/delete, its own `files` table) and admin screen (`/admin/files`), on top of the shared upload/validation service Gallery and the profile avatar already used
* Files extension: standalone API (upload/list/delete, its own `files` table) and admin screen (`/admin/files`), on top of the shared upload/validation service Gallery and the profile avatar already used
* Extension settings: config dialog now generates its form from each extension's declared defaults instead of a raw JSON textarea; `GET /extensions/{id}/config` now merges declared defaults with stored overrides instead of returning only the (possibly empty) overrides
* API query parsing, filtering, sorting, pagination, relationships
* Automated tests for the Gallery API

The current API query layer is stable and its Gallery API tests are green. The
Tuleap extension's backend logic has not yet been exercised by automated
tests or run against a live Tuleap instance — see the Tuleap API checklist
above. Extension-declared permissions actually are synced dynamically
already (`ExtensionPermissionSynchronizer`, used by Gallery, Tuleap and
Translations) — a previous roadmap update had incorrectly marked this as
not started; the Roles UI on top of that data (card grid, grouped Edit Role
modal, Accessibilité control, Droits existants matrix) has now shipped too.
The grouping uses each permission name's domain segment
(`<domain>.<object>.<action>`) rather than the `is_core` flag — `is_core`
also gets set on a couple of Translations permissions that pre-date it
becoming a full extension, which would have grouped them under Core
incorrectly.

The next development focus is:

1. Build the Sample Cinema Extension as a developer reference.
2. Continue the Gallery Extension with its visual administration interface.
3. Automated tests for the Tuleap extension's backend.

The development process should continue through clearly defined sprints, with each sprint having:

* A defined objective
* A limited scope
* Step-by-step implementation tasks
* Automated tests
* Documentation updates
* A final validation
* A Git commit at the end of the sprint

The roadmap should be updated progressively as each sprint is completed.


## Platform Foundation Status (2026-10-09)

### Completed foundations
- [x] **S0 — Multi-Surface Foundation:** `PUBLIC`, `USER`, `ADMIN`, and `API` surface context/resolution, middleware, route metadata, authorization boundaries, and extension surface declarations.
- [x] **S1 — Website Engine Foundation:** page and menu persistence, CRUD, slugs, publishing workflow, SEO metadata, navigation provider/API, public page rendering, safe content blocks, default content seeder, theme tokens, and public error pages.
- [x] **S3 — User Space:** authenticated `/account` surface, dashboard/profile/preferences, generic favorites/history, API endpoints, pagination, ownership isolation, validation, timestamps, rate limiting, and automated tests.
- [x] **Admin navigation foundation** and **extension generator foundation**.
- [x] **User management foundation** and JSON:API migration foundations (resource objects, error responses, links, content negotiation, response classes, OpenAPI integration, frontend types, and tests).
- [x] **Swagger UI foundation**; verify full interactive API exploration during release validation.

### Current execution order
1. S0 — Multi-Surface Foundation — **Complete**
2. S1 — Website Engine Foundation — **Complete**
3. S3 — User Space — **Complete**
4. S4 — Extension SDK v2 — **Current**
5. S5 — Theme & Design System
6. S6 — Gallery Full-Surface
7. S7 — Media & Asset Management
8. S8 — Search & Discovery
9. S9 — Notifications
10. S10 — Jobs & Queue Platform
11. S11 — Music
12. S12 — Camping
13. S13 — Media Converter
14. S14 — Observability
15. S15 — Security Hardening
16. S16 — Performance & Scalability
17. S17 — Backup & Disaster Recovery
18. S18 — Developer Experience
19. S19 — Documentation & Developer Portal
20. S20 — Pixely Platform v1
21. S21 — External Database Connections & Read Replication

### S21 — External Database Connections & Read Replication (planned)

**Goal:** allow Pixely to connect safely to additional databases, manage their schema evolution, and reduce production read load by routing eligible reads to database replicas.

* [ ] Define supported database drivers and a typed configuration contract for named connections
* [ ] Implement secure connection registration, connection testing, health status, and permission-gated administration
* [ ] Keep credentials in environment/secret configuration; never expose secrets through APIs, UI responses, logs, or exception messages
* [ ] Implement a per-connection migration ledger so schema versions and applied migrations remain isolated between databases
* [ ] Add migration planning/preflight checks, locking, failure recovery guidance, and an explicit policy for destructive migrations
* [ ] Implement primary/write and replica/read connection roles; keep writes and consistency-sensitive reads on the primary
* [ ] Route only eligible read-only queries to healthy replicas, with configurable lag thresholds and fallback to the primary
* [ ] Expose replica health and replication lag through authorised diagnostics/monitoring
* [ ] Add automated tests for connection isolation, migration versioning, routing, replica unavailability, and consistency-sensitive reads
* [ ] Document deployment configuration, database permissions, replication setup, migration operations, and recovery procedures

> **Safety rule:** read replicas are not independent write targets. Pixely must never route writes to a read replica. Migration execution against external databases must be explicit, permission-gated, and auditable.

### S4 — Extension SDK v2 execution order
1. Capability model and capability registry
2. Migrate existing extensions to the SDK v2 structure
3. Fresh-install extension generator
4. Automatic route and navigation registration
5. Block registry and settings schema API (initial implementation complete)
6. Trusted block renderer contract and generated settings form (both contracts implemented; concrete extension renderers can be added when blocks are introduced)
7. Frontend capability loader (initial implementation complete)
8. Frontend dynamic route registry — implemented
9. Coverage and production-quality gate

> **Quality gate:** PHP statement coverage must reach at least 80% before an extension is considered production-ready. Run PHP and Node validation in the project's Docker environment before merging.

## U2 — Composer and npm Dependency Adapters

* [x] Add process-runner and dependency-updater contracts
* [x] Add Composer and npm adapters with constrained updates, check, dry-run and audit operations
* [x] Add unit tests for command construction and failure handling
* [ ] Integrate Composer/npm operations, lockfile snapshots/recovery, and cross-container orchestration (future U6 scope; deferred)

## U6 — Unified Update Command and History (historical status: partially delivered; remaining scope deferred)

### U6.1 — Read-only extension discovery and history

* [x] Add `pixely:updates` for read-only, Registry-backed extension update discovery and compatible update plans
* [x] Persist machine-readable reports in the existing extension update history directory and expose them through `pixely:update:reports`
* [x] Surface Registry failures as failed command outcomes and failed history records

### Deferred U6 scope

* [ ] Integrate Composer/npm dependency operations and lockfile snapshots/recovery
* [ ] Add cross-container orchestration for PHP and Node operations
* [ ] Define and implement update execution/application under a separately approved scope; `pixely:updates` cannot apply or install updates

## U12 — Extension Update & Installation System (complete)

**Goal:** allow an administrator to download, verify, preflight, and explicitly install or update an extension release with traceable outcomes and best-effort file rollback reporting.

### Completed lots

* [x] U12.1 — Download an exact extension release into private quarantine
* [x] U12.2 — Verify artifact size, SHA-256, and Ed25519 signature
* [x] U12.3 — Preflight package metadata and compatibility without executing package PHP
* [x] U12.4 — Require explicit approval before installing or replacing a quarantined release
* [x] U12.5 — Reuse the existing migration and versioned upgrade pipeline
* [x] U12.6 — Report filesystem rollback failures and database recovery limitations
* [x] U12.7 — Record U12 operation outcomes and expose protected audit history

### Sprint close

* [x] U12.8 — Run the focused integration/regression suite, review the final documentation, and prepare the sprint pull request description.

### U13 — Advanced extension dependency management (complete)

**Goal:** plan and apply locally available extension updates as a dependency-aware batch while preserving explicit operator control. Dependency packages are never downloaded, installed, or removed automatically.

#### Planned lots

* [x] U13.1 — Resolve the complete set of local update candidates against installed and candidate versions; reject unsatisfied requirements, conflicts, and cycles; return a deterministic dependency-first execution order.
* [x] U13.2 — Use the global plan for `pixely:update --dry-run` and report the proposed order and blockers.
* [x] U13.3 — Require explicit confirmation before applying the planned batch; block dependents of failed updates, continue independent candidates, and report partial outcomes.

### Sprint close

* [x] U13.4 — Run the focused regression suite, reconcile the roadmap and changelog, review technical documentation, and prepare the sprint pull request description.

### U14 — Central Registry and extension catalogue (complete)

**Goal:** provide an operator-controlled, signed-manifest Registry with public release resolution and package discovery.

#### Completed lots

* [x] U14.1 — Import trusted local schema-v1 manifests into immutable relational package and release records.
* [x] U14.2 — Expose public release listing and exact resolution with SemVer filtering, encrypted cursors, Problem Details, and per-IP/per-client rate limits.
* [x] U14.3 — Add public package search and discovery with type filters, cursor pagination, and latest-release summaries.
* [x] U14.4 — Run Registry regression and quality checks, reconcile sprint documentation, and prepare the pull request description.

#### Deferred U14 scope

* Publishing and upload workflows, Registry accounts and moderation.
* Search by categories, ratings, download statistics, or compatibility-filtered runtime versions.
* Conditional `304` responses, cursor expiration, and bounded SemVer scans for large release histories.

### Proposed follow-on sprints

* [x] U15 — Extension SDK: developer tools and documentation — **Complete**
* [x] U16 — Sample Cinema: complete reference extension — **Complete**
* U17 — Design System, UI/UX Kit & Storybook Integration — **Complete**
* U18 — Stable release preparation

### U15 — Extension SDK: developer tools and documentation

#### Completed lots

* [x] U15.1 — Harden the existing extension generator, reject unsafe names, and use Pixely's extension migration runner rather than Laravel migration auto-discovery.
* [x] U15.2 — Discover extension backend tests through PHPUnit, add reusable API test helpers, and document local/CI test execution.
* [x] U15.3 — Document the SDK, extension development workflow, capabilities, lifecycle, dependencies, and migrations.
* [x] U15.4 — Document extension frontend, Design System, and Storybook guidance.

#### Deferred U15 scope

* A separate downloadable/development template beyond the `make:extension` generator.
* Storybook package/configuration, runnable stories, and CI integration; this sprint documents intended usage only.


### U16 — Sample Cinema: complete reference extension

**Goal:** deliver CinemaMovie as an end-to-end reference implementation of the Pixely extension SDK, including its catalogue domain, administration workflows, media integration, API and browser-level regression coverage.

#### Completed lots

* [x] U16.1 — Scaffold the CinemaMovie extension on SDK v2, declare its capabilities, permissions, dependency and versioned upgrade path.
* [x] U16.2 — Implement the movie and genre catalogue domain, bilingual translations, validation, persistence and authenticated JSON:API resources.
* [x] U16.3 — Implement movie and genre administration workflows, permission-aware actions, movie/genre assignment and Files media relationships.

#### U16.4 — End-to-end coverage and sprint close

* [x] Add isolated Playwright execution infrastructure, reusable page objects and administrator persona setup.
* [x] Add Chromium and Firefox coverage for authentication, CinemaMovie administration access, movie create/edit/delete and bilingual genre create/delete workflows.
* [x] Document local E2E setup, safe database isolation, browser execution, CI reporting and the CinemaMovie reference extension.
* [x] Run the complete browser suite and the focused backend/frontend regression and quality checks; resolve any failures.
* [x] Reconcile final sprint documentation and prepare the pull request description.

U16 is complete, with all backend, frontend, regression, security audit, and test gates validated successfully.


### U17 — Design System, UI/UX Kit & Storybook Integration

**Goal:** implement the Pixely Design System component kit and Storybook environment for isolated UI/UX development, documentation, and component validation.

#### Lots

* [x] U17.1 — Storybook Installation & Configuration: install Storybook for Vite/Vue 3 (`@storybook/vue3-vite`), configure addons, build pipeline, and Vuetify 3 theme integration.
* [x] U17.2 — UI/UX Design System Component Library: implement design tokens, typography, colors, layout primitives, and shared component wrappers.
* [x] U17.3 — Storybook Stories for Core & Extension Components: write interactive stories for core components and extension widgets (e.g. CinemaCalendarAgenda).
* [x] U17.4 — Validation, Documentation & Sprint Close: build Storybook, verify component states, document usage guidelines, and prepare sprint delivery.
