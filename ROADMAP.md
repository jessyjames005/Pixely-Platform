# Pixely Platform Roadmap

This roadmap defines the planned evolution of Pixely Platform from the initial platform foundation to a stable, extensible platform with a complete administration interface, developer tooling and multiple example extensions.


> **Current planning baseline — Planning Global V4.0 (refreshed 11 December 2026).**
> The V4 execution sequence below is authoritative and supersedes older sprint orders and future-capability checklists wherever they conflict. Historical checklists remain for traceability, not as a second active backlog. The current branch includes P2 and the committed P3.1–P3.3 implementation; P3 remains open pending regression validation and lot close.

## Current product and architecture baseline

- **Product:** a modular platform to create, publish and administer a complete website.
- **Deployment boundary:** one Pixely installation = one independent website. Multi-site / multi-tenant hosting inside one installation is deferred by [ADR-0010](docs/architecture/adr/ADR-0010-single-site-per-installation.md).
- **Surfaces:** `public`, `user`, `admin` and `api` are surfaces of the same installation, not tenants.
- **Languages:** multi-language interface and content remain in scope; language is not a site-isolation boundary.
- **Core:** bootstrap, shared contracts, authentication/authorization, configuration, lifecycle and genuinely cross-domain services.
- **Website Engine:** shared pages, menus, blocks, templates/layouts, preview, publication, URLs, redirects and SEO.
- **Extensions:** domain capabilities remain independently owned and integrated through explicit SDK contracts.
- **Frontend:** Vue 3, TypeScript and Vuetify with Pixely tokens, Material Design 3 principles, Storybook 8, and Playwright visual regression testing.
- **OpenAPI:** Dedoc Scramble generates the API specification from the application routes/controllers (`php artisan scramble:export`); the generated `docs/api/openapi.json` is not edited manually. Swagger UI is the official UI.

## Current implementation inventory and delivery status

The repository currently contains the following platform areas. Presence in the tree does not imply that every area is production-ready; maturity, test coverage, release gates, and deferred work are recorded below and in the relevant workstream sections.

### Core platform

- **Core namespaces present:** `AdminSearch`, `Api`, `Auth`, `Contracts`, `Extensions`, `Facades`, `Kernel`, `Providers`, `Registry`, `Roles`, `Settings`, `Surface`, `Tooling`, `Translations`, `Updates`, `Users`, `Versioning`, and `Websites`.
- **Identity and access:** authentication, user/profile management, roles and permissions, session/surface authorization, and localization/settings.
- **Extension runtime:** SDK v2 contracts and capabilities, discovery and lifecycle, extension state, migrations/upgrades, configuration, permissions, and administration.
- **Distribution and operations:** signed extension Registry, package discovery, controlled installation/update flows, update history, tooling, and diagnostics.
- **Website Engine:** single-site pages, menus/navigation, blocks, publication/preview, URLs, SEO, and public rendering.
- **Shared API and UI foundations:** API/error/query infrastructure, OpenAPI/Swagger UI, Design System, Storybook, Playwright visual regression tests, and the P2 Admin Shell.
- **AdminSearch:** authenticated search API, explicit Core and enabled-extension providers, and command-palette integration are committed. Final focused regression execution and P3 close remain pending.

### Extensions present in the repository

`CinemaMovie`, `ExamplePage`, `Files`, `Gallery`, `Lyrics`, `Music`, `Translations`, and `Tuleap`.

These extensions are at different maturity levels. CinemaMovie is the SDK reference implementation; Files, Gallery, Translations, and Tuleap provide delivered platform capabilities; Music and Lyrics are early deliveries subject to the product, reliability, and rights gates below. `ExamplePage` demonstrates the public Website Engine integration contract.

### P13 — Brand and public identity sprint

**Goal:** establish a consistent Pixely brand across extension assets, public
headers, account entry points, the Design System, Storybook, visual regression testing, and comprehensive documentation. This product
identity work is tracked independently from the V4 platform execution sequence
above.

| Lot | Scope | Status |
| --- | --- | --- |
| P13.1 / P13.2 — Brand & Tokens | Core identity and centralized platform/extension palettes | Complete |
| P13.2A — Extension Brand Assets | Five official SVG identity sets and the P13 preview board | Implemented; visual review pending |
| P13.3 / P13.5 — Public Header | Shared public header and public identity integration | Complete |
| P13.4 — Authentication & User Account | Branded public authentication and account surfaces | Pending per sprint plan |
| P13.6 / P13.7 — Integration | Remaining platform and extension integration | Pending |
| P13.8 — Storybook & Visual Regression | GitHub Pages deployment, Playwright automated visual regression testing (`toHaveScreenshot`, responsive viewports), and CI integration | **Completed & Verified** |
| P13.9 — Design System Documentation | Comprehensive documentation hub (`docs/design-system/`) covering tokens, components, theming, accessibility, responsive design, Storybook, and contributing | **Completed & Verified** |

The P13.2A asset set and application work are present in the repository. Do not
mark that lot visually approved until the brand board and the extension sites
have completed their visual review.

### Current work and remaining release gates

| Workstream | Current status |
| --- | --- |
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

## Verified starting point

- U16 — CinemaMovie reference extension: **complete in the roadmap and represented by the delivered code/test infrastructure**.
- U17.1 — Storybook installation and Vite/Vue/Vuetify integration: **completed**.
- U17.2 — Pixely Design System foundations and shared UI wrappers: **completed**.
- U17.3 — Stories for Core and extension components, including the Cinema calendar component: **completed**.
- U17.4 / P13 — Design System, Storybook, Playwright visual regression, and comprehensive documentation: **completed and verified**.
- Extensions delivered ahead of the sequence (Nov. 2026): **Music**, **Lyrics**, **ExamplePage**, and the public Pixely Movies experience of CinemaMovie. Music and Lyrics are early deliveries; their business, licensing and technical assessment (see *After R3*) remains to be completed.
- Browser E2E (Playwright, Chromium + Firefox): **22 failures diagnosed and fixed on 30 November 2026** (navigation, personas, tabbed CinemaMovie screen, public routes, deterministic Music fixtures); to be revalidated by a green CI run. The job stays non-blocking until then.
- U18: **implementation lots U18.1–U18.4 are recorded complete**, but the release close remains open: release documentation, demonstrated backup/restore, a green browser E2E run, and clean lint/static-analysis gates are still pending.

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
* [x] Playwright visual regression test job (`visual-regression` job in CI)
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
