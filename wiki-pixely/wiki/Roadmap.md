> _This page is generated from [`ROADMAP.md`](https://github.com/jessyjames005/Pixely-Platform/blob/develop/ROADMAP.md). Edit it in the repository, not in the wiki: wiki edits are overwritten._

# Pixely Platform Roadmap

This roadmap defines the planned evolution of Pixely Platform from the initial platform foundation to a stable, extensible platform with a complete administration interface, developer tooling and multiple example extensions.


> **Current planning baseline — Planning Global V4.0 (11 December 2026).**
> This V4 section is the authoritative execution sequence and supersedes older proposed sprint orders and future-capability checklists wherever they conflict. Historical milestone checklists below are retained for traceability; they are not a second active backlog. Implementation status is based on the supplied repository snapshot and must be revalidated against CI before a release is declared.

## Current product and architecture baseline

- **Product:** a modular platform to create, publish and administer a complete website.
- **Deployment boundary:** one Pixely installation = one independent website. Multi-site / multi-tenant hosting inside one installation is deferred by [ADR-0010](ADR-0010).
- **Surfaces:** `public`, `user`, `admin` and `api` are surfaces of the same installation, not tenants.
- **Languages:** multi-language interface and content remain in scope; language is not a site-isolation boundary.
- **Core:** bootstrap, shared contracts, authentication/authorization, configuration, lifecycle and genuinely cross-domain services.
- **Website Engine:** shared pages, menus, blocks, templates/layouts, preview, publication, URLs, redirects and SEO.
- **Extensions:** domain capabilities remain independently owned and integrated through explicit SDK contracts.
- **Frontend:** Vue 3, TypeScript and Vuetify with Pixely tokens, Material Design 3 principles, Storybook 8, and Playwright visual regression testing.
- **OpenAPI:** PHP Attributes are the source of truth; `zircote/swagger-php` generates `docs/api/openapi.yml`; Swagger UI is the official UI. Never maintain the generated YAML manually.

## Verified starting point (repository snapshot)

- U16 — CinemaMovie reference extension: **complete in the roadmap and represented by the delivered code/test infrastructure**.
- U17.1 — Storybook installation and Vite/Vue/Vuetify integration: **completed**.
- U17.2 — Pixely Design System foundations and shared UI wrappers: **completed**.
- U17.3 — Stories for Core and extension components, including the Cinema calendar component: **completed**.
- U17.4 / P13 — Design System, Storybook, Playwright visual regression, and comprehensive documentation (`docs/design-system/`): **completed and verified**.
- Extensions delivered ahead of the sequence (Nov. 2026): **Music**, **Lyrics**, **ExamplePage**, and the public Pixely Movies experience of CinemaMovie. Music and Lyrics are early deliveries; their business, licensing and technical assessment (see *After R3*) remains to be completed.
- Browser E2E (Playwright, Chromium + Firefox): **22 failures diagnosed and fixed on 30 November 2026** (navigation, personas, tabbed CinemaMovie screen, public routes, deterministic Music fixtures); to be revalidated by a green CI run. The job stays non-blocking until then.
- U18: **lots U18.1–U18.4 completed** (installation, migrations, security/API, extension SDK, quality/CI). Release documentation and demonstrated backup/restore remain pending for final closure.

## P13 — Brand, Public Identity, Visual Regression & Documentation Sprint

| Lot | Scope | Status |
| --- | --- | --- |
| P13.1 / P13.2 — Brand & Tokens | Core identity and centralized platform/extension palettes | Complete |
| P13.2A — Extension Brand Assets | Five official SVG identity sets and the P13 preview board | Implemented; visual review pending |
| P13.3 / P13.5 — Public Header | Shared public header and public identity integration | Complete |
| P13.4 — Authentication & User Account | Branded public authentication and account surfaces | Pending per sprint plan |
| P13.6 / P13.7 — Integration | Remaining platform and extension integration | Pending |
| P13.8 — Storybook & Visual Regression | GitHub Pages deployment, Playwright automated visual regression testing (`toHaveScreenshot`, responsive viewports), and CI integration | **Completed & Verified** |
| P13.9 — Design System Documentation | Comprehensive documentation hub (`docs/design-system/`) covering tokens, components, theming, accessibility, responsive design, Storybook, and contributing | **Completed & Verified** |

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
