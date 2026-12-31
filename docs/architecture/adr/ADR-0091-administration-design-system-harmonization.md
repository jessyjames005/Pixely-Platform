# ADR-0091 – Administration Design System Harmonization and Shared Architecture

## Status

Accepted

## Context

Pixely Platform features a robust technical foundation combining Laravel 13, Vue 3, TypeScript, Vuetify, and Pinia. While core modules (`DashboardView`, `UsersView`, `ProfileView`, `SettingsView`) and independent extension modules (`Tuleap`, `Gallery`, `CinemaMovie`, `Translations`, etc.) establish powerful functionality, visual and architectural fragmentation has emerged across administration views. 

Specific inconsistencies include:
1. **Card Surface Disparity:** Only profile views implemented the signature top gradient card accent, while standard administration cards relied on flat solid surfaces.
2. **Page Header Variations:** Mixed typography scaling, breadcrumb handling, and action button alignment across modules.
3. **Extension Styling Gaps:** Individual extensions occasionally loaded local SCSS files or hardcoded palette values, risking dark mode contrast regressions and branding inconsistency.
4. **Token Isolation:** Lack of a centralized mechanism for extension-specific branding colors and gradient definitions.

To deliver a cohesive, premium SaaS administration experience without rewriting the platform, we need a unified design system harmonization strategy.

## Decision

The Pixely Platform administration architecture adopts a harmonized design system standard governed by the following architectural decisions:

1. **Shared Visual Standard for Administration:**
   - All core and extension administration views will adopt unified design tokens, typography scales, spacing grids, and surface elevations defined in `design-tokens.ts` and `design-system.scss`.

2. **Gradient Accent Promotion to Design System:**
   - The signature top gradient card accent (`--px-card-accent-gradient`) is promoted to a first-class design system feature integrated into `PixelyCard` via the `accent="gradient"` prop, establishing a unified premium SaaS brand cue across primary dashboards and headers.

3. **Centralized Extension Accents:**
   - Extension-specific branding colors must be sourced exclusively from centralized `extensionAccents` tokens in `design-tokens.ts` rather than ad-hoc local stylesheets.

4. **Vuetify as Component Foundation:**
   - Vuetify remains the core component foundation. Shared administration components (`PixelyCard`, `PixelyStatCard`, `PixelyPageHeader`, `PixelyPageToolbar`, `PixelyFormSection`, `PixelyDataTable`, `PixelyEmptyState`, `PixelyStatusBadge`, `PixelyConfirmDialog`) wrap Vuetify primitives to enforce consistent behavior, accessibility, and styling.

5. **Backward Compatibility Preservation:**
   - Existing component props and classes are preserved with backward-compatible defaults and fallback mappings to prevent breaking changes across installed extensions during migration.

6. **Automated Validation via Storybook and CI Checks:**
   - System integrity will be validated continuously through `npm run check:design-system-tokens`, component unit tests (`vitest`), Storybook static builds, and automated Playwright E2E test suites.

## Consequences

### Advantages
- **Unified User Experience:** A polished, premium SaaS administration aesthetic across all core and extension modules.
- **Reduced Code Duplication:** Elimination of local card styles, custom headers, and hardcoded color values.
- **Guaranteed Theme Compliance:** Automatic light and dark theme contrast resolution through semantic CSS custom properties.
- **Robust Quality Gates:** Automated checks prevent token drift and visual regressions in CI.

### Constraints
- **Migration Discipline:** Core and extension views must be refactored lot-by-lot following the S1–S6 sprint roadmap.
- **Strict Token Adherence:** Developers must use design tokens and shared components rather than introducing custom CSS rules.
- **Dependency Management:** Component refactoring must respect existing Pinia store architectures and API contracts.
