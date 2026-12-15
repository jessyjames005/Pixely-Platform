# Pixely Platform Administration Harmonization Roadmap

This document outlines the six-sprint implementation plan for standardizing and harmonizing the Pixely Platform administration interface and design system.

---

## Sprint 1: Audit and Design Specifications

### Objectives
Establish the architectural foundation, design token contracts, and comprehensive documentation for the administration harmonization project.

### Epics
- **ADMIN-E1-01:** Design System Token & Gradient Specification
- **ADMIN-E1-02:** Architectural Review & ADR Finalization

### Tasks & Subtasks

#### `ADMIN-S1-001`: Finalize Design Tokens and Gradient Mixins
- **Subtasks:**
  1. Define `--px-card-accent-gradient` token in `design-tokens.ts`.
  2. Map extension accent tokens (`extensionAccents`) for Movies, Music, Gallery, Blog, and Store.
  3. Run `npm run generate:design-system-tokens` and verify stylesheet synchronization.
- **Dependencies:** None.
- **Files/Directories:** `resources/js/design-system/tokens/design-tokens.ts`, `resources/js/shared/styles/design-system.scss`.
- **Acceptance Criteria:** Tokens compile successfully and match CSS custom properties.
- **Tests:** `npm run check:design-system-tokens`.
- **Risks:** Token name collisions with existing Vuetify variables.
- **Estimated Effort:** 2 days.

#### `ADMIN-S1-002`: Author Administration Guidelines and Component Specs
- **Subtasks:**
  1. Complete `ADMIN_DESIGN_GUIDELINES.md`, `ADMIN_COMPONENTS.md`, and `ADMIN_QUALITY_GATE.md`.
  2. Review component prop definitions against existing CRM and Core implementations.
- **Dependencies:** `ADMIN-S1-001`.
- **Files/Directories:** `docs/ui-ux/administration/`.
- **Acceptance Criteria:** All documentation files reviewed and approved by technical lead.
- **Tests:** Documentation validation against project rules.
- **Risks:** Scope creep during component specification.
- **Estimated Effort:** 3 days.

---

## Sprint 2: Shared Design-System Components

### Objectives
Build, test, and document all shared administration components in the design system and Storybook.

### Epics
- **ADMIN-E2-01:** Core Container & Header Components
- **ADMIN-E2-02:** Data Grid, Feedback & Modal Components

### Tasks & Subtasks

#### `ADMIN-S2-001`: Implement Enhanced `PixelyCard` with Gradient Accent
- **Subtasks:**
  1. Update `PixelyCard.vue` to support `accent="gradient"` prop.
  2. Implement top gradient bar styling using design tokens.
  3. Add Storybook stories for default and gradient variants in light/dark modes.
- **Dependencies:** Sprint 1 (`ADMIN-S1-001`).
- **Files/Directories:** `resources/js/design-system/components/PixelyCard.vue`, `.storybook/`.
- **Acceptance Criteria:** Card renders gradient accent correctly in light and dark themes.
- **Tests:** Storybook visual check, component unit tests (`vitest`).
- **Risks:** Dark mode contrast degradation on gradient borders.
- **Estimated Effort:** 2 days.

#### `ADMIN-S2-002`: Standardize `PixelyPageHeader` and `PixelyPageToolbar`
- **Subtasks:**
  1. Refactor `PixelyPageHeader` to support consistent breadcrumb integration and responsive action stacking.
  2. Create `PixelyPageToolbar` for search and filters.
  3. Add component unit tests and Storybook stories.
- **Dependencies:** `ADMIN-S2-001`.
- **Files/Directories:** `resources/js/design-system/components/PixelyPageHeader.vue`, `PixelyPageToolbar.vue`.
- **Acceptance Criteria:** Headers scale gracefully from mobile (<600px) to desktop viewports.
- **Tests:** Vitest component tests.
- **Risks:** Layout clipping on smaller tablet screens.
- **Estimated Effort:** 2 days.

#### `ADMIN-S2-003`: Build `PixelyDataTable`, `PixelyEmptyState`, and `PixelyConfirmDialog`
- **Subtasks:**
  1. Implement `PixelyDataTable` wrapper around Vuetify data table.
  2. Build `PixelyEmptyState` with illustration slot.
  3. Build `PixelyConfirmDialog` with focus trap and destruction safeguards.
- **Dependencies:** `ADMIN-S2-002`.
- **Files/Directories:** `resources/js/design-system/components/`.
- **Acceptance Criteria:** Components pass accessibility and keyboard navigation tests.
- **Tests:** Vitest unit tests.
- **Risks:** Focus trap edge cases in dialog overlay.
- **Estimated Effort:** 3 days.

---

## Sprint 3: Core Dashboard, Users and Profile

### Objectives
Harmonize the core dashboard, user management, and profile views using the new shared design system components.

### Epics
- **ADMIN-E3-01:** Dashboard & User Management Harmonization
- **ADMIN-E3-02:** Profile Views Harmonization

### Tasks & Subtasks

#### `ADMIN-S3-001`: Harmonize Dashboard (`DashboardView.vue`)
- **Subtasks:**
  1. Replace legacy stat cards with `PixelyStatCard`. [Completed]
  2. Wrap metric grids and extension shortcuts in gradient-accented `PixelyCard` containers with official extension branding logos. [Completed]
  3. Standardize page header using `PixelyPageHeader`. [Completed]
  4. Add public resource preview cards (`PixelyCard` with extension accents) for Movies, Music, and Converter. [Completed]
- **Dependencies:** Sprint 2 (`ADMIN-S2-003`).
- **Files/Directories:** `resources/js/shared/views/DashboardView.vue`.
- **Acceptance Criteria:** Dashboard reflects premium SaaS art direction with zero visual glitches and robust logo fallback handling. [Passed]
- **Tests:** Vitest component tests, Vitest test suite (`npm run test`).
- **Risks:** Data fetch timing issues during dashboard mount.
- **Estimated Effort:** 2 days.

#### `ADMIN-S3-002`: Harmonize User Management (`UsersView.vue`)
- **Subtasks:**
  1. Refactor user listing table to use `PixelyCard` container wrapper. [Completed]
  2. Standardize search toolbar, actions, and pagination layout. [Completed]
  3. Integrate confirmation dialogs and error handling. [Completed]
- **Dependencies:** `ADMIN-S3-001`.
- **Files/Directories:** `app/Core/Users/resources/js/views/UsersView.vue`.
- **Acceptance Criteria:** User CRUD workflows operate seamlessly with unified table and modals. [Passed]
- **Tests:** Vitest user view tests.
- **Risks:** Pagination state loss when filtering.
- **Estimated Effort:** 3 days.

#### `ADMIN-S3-003`: Harmonize Profile Views (`ProfileView.vue` & Sub-components)
- **Subtasks:**
  1. Align `ProfileIdentityCard` and `ProfileSectionCard` with shared `PixelyCard` token architecture. [Completed]
  2. Harmonize `UserPreferencesView.vue`, `UserHistoryView.vue`, and `UserFavoritesView.vue` with `PixelyPageHeader` and `PixelyCard`. [Completed]
  3. Verify theme preference persistence and security forms. [Completed]
- **Dependencies:** `ADMIN-S3-001`.
- **Files/Directories:** `app/Core/Users/resources/js/views/`, `resources/js/design-system/components/`.
- **Acceptance Criteria:** Profile pages maintain signature gradient styling while leveraging design tokens. [Passed]
- **Tests:** Vitest store and component tests.
- **Risks:** CSS scoping conflicts with legacy profile SCSS.
- **Estimated Effort:** 2 days.

---

## Sprint 4: Core RBAC, Settings and Extensions Management

### Objectives
Harmonize Roles & Permissions, Platform Settings, and the Extensions Manager.

### Epics
- **ADMIN-E4-01:** RBAC & Settings Harmonization
- **ADMIN-E4-02:** Extensions Manager Harmonization

### Tasks & Subtasks

#### `ADMIN-S4-001`: Harmonize Roles & Permissions (`RolesView.vue`, `PermissionsView.vue`)
- **Subtasks:**
  1. Refactor permission tables and role cards with `PixelyCard` and `PixelyPageHeader`. [Completed]
  2. Standardize access level toggles and confirmation dialogs. [Completed]
- **Dependencies:** Sprint 3.
- **Files/Directories:** `app/Core/Roles/resources/js/views/RolesView.vue`, `PermissionsView.vue`.
- **Acceptance Criteria:** Role permission matrixes are cleanly aligned and fully responsive. [Passed]
- **Tests:** Vitest RBAC tests.
- **Risks:** Complex grid overflow on medium viewports.
- **Estimated Effort:** 2 days.

#### `ADMIN-S4-002`: Harmonize Platform Settings (`SettingsView.vue`)
- **Subtasks:**
  1. Structure configuration groups using `PixelyCard` with core accents. [Completed]
  2. Standardize input controls, locale selects, and error feedback with `PixelyPageHeader`. [Completed]
- **Dependencies:** `ADMIN-S4-001`.
- **Files/Directories:** `app/Core/Settings/resources/js/views/SettingsView.vue`.
- **Acceptance Criteria:** Settings form sections are neatly categorized with consistent spacing. [Passed]
- **Tests:** Settings persistence tests.
- **Risks:** Unsaved form state handling during navigation.
- **Estimated Effort:** 2 days.

#### `ADMIN-S4-003`: Harmonize Extensions Manager (`ExtensionsView.vue`, `MarketplaceView.vue`)
- **Subtasks:**
  1. Standardize extension card layouts with extension accent tokens (`PixelyCard` with core/extension accents). [Completed]
  2. Refactor dependency graph viewer and extension management views with `PixelyPageHeader` and design system components. [Completed]
- **Dependencies:** `ADMIN-S4-002`.
- **Files/Directories:** `app/Core/Extensions/resources/js/views/ExtensionsView.vue`, `MarketplaceView.vue`.
- **Acceptance Criteria:** Extension management screens display proper branding and status badges. [Passed]
- **Tests:** Extension lifecycle & registry tests.
- **Risks:** Marketplace API mock failures during test runs.
- **Estimated Effort:** 3 days.

---

## Sprint 5: Website Administration and Installed Extensions

### Objectives
Harmonize CMS pages, menus, files media view, and installed extension administration views (Tuleap, Translations, Media Converter, Cinema Movie, Gallery).

### Epics
- **ADMIN-E5-01:** Website Engine Administration
- **ADMIN-E5-02:** Extension Modules Harmonization

### Tasks & Subtasks

#### `ADMIN-S5-001`: Harmonize Website Pages and Menus (`WebsitePagesView.vue`, `WebsiteMenusView.vue`) — Completed (P5-A)
- **Subtasks:**
  1. Refactor CMS page list and menu builder to use `PixelyDataTable` and `PixelyPageHeader`.
  2. Standardize block composition toolbars.
- **Dependencies:** Sprint 4.
- **Files/Directories:** `resources/js/admin/views/WebsitePagesView.vue`, `WebsiteMenusView.vue`.
- **Acceptance Criteria:** CMS management matches core administration visual standards.
- **Tests:** Website engine integration tests.
- **Risks:** Tree-view menu drag-and-drop styling regressions.
- **Estimated Effort:** 3 days.

#### `ADMIN-S5-002`: Harmonize Files Media Registry (`FilesView.vue`) — Completed (P5-B)
- **Subtasks:**
  1. Align media grid and upload dropzone with design system tokens and empty states (`PixelyEmptyState`).
- **Dependencies:** `ADMIN-S5-001`.
- **Files/Directories:** `resources/js/admin/views/FilesView.vue`.
- **Acceptance Criteria:** Media manager supports smooth drag-and-drop uploading with consistent feedback.
- **Tests:** File upload Vitest tests.
- **Risks:** Large file handling memory overhead in tests.
- **Estimated Effort:** 2 days.

#### `ADMIN-S5-003`: Harmonize Extension Admin Modules (Tuleap, Translations, MediaConverter, Cinema) — Completed (P5-C)
- **Subtasks:**
  1. Audit extension administration views (`app/Extensions/Tuleap/resources/js/views/`, etc.).
  2. Apply extension accent tokens and standard `PixelyCard` wrappers.
  3. Replace legacy headers with `PixelyPageHeader`.
- **Dependencies:** `ADMIN-S5-002`.
- **Files/Directories:** `app/Extensions/*/resources/js/views/`.
- **Acceptance Criteria:** All extension admin modules inherit core design system standards without breaking domain functionality.
- **Tests:** Extension test suites (`rtk php artisan test`, Vitest).
- **Risks:** Extension-specific CSS overrides conflicting with core tokens.
- **Estimated Effort:** 4 days.

---

## Sprint 6: Quality Assurance and Final Validation

### Objectives
Execute comprehensive quality gates, automated test suites, visual regression checks, and final deployment documentation.

### Epics
- **ADMIN-E6-01:** Automated Testing & Token Validation
- **ADMIN-E6-02:** Storybook Audit & Final Sign-Off

### Tasks & Subtasks

#### `ADMIN-S6-001`: Run Design Token & Code Quality Checks
- **Subtasks:**
  1. Execute `npm run check:design-system-tokens`.
  2. Execute linting (`npm run lint`), typechecking (`npm run typecheck`), and PHP/JS test suites.
- **Dependencies:** Sprint 5.
- **Files/Directories:** Entire repository.
- **Acceptance Criteria:** Zero errors, zero warnings, 100% token synchronization.
- **Tests:** All CI commands passing successfully.
- **Risks:** Uncaught type mismatches in component props.
- **Estimated Effort:** 1 day.

#### `ADMIN-S6-002`: Execute E2E Playwright Test Suite
- **Subtasks:**
  1. Run Playwright E2E tests against the administration views.
  2. Verify dark/light theme switching and responsive drawer behavior.
- **Dependencies:** `ADMIN-S6-001`.
- **Files/Directories:** `tests/e2e/`, `playwright.config.ts`.
- **Acceptance Criteria:** All E2E test scenarios pass successfully.
- **Tests:** `npx playwright test`.
- **Risks:** Flaky E2E network timeouts.
- **Estimated Effort:** 2 days.

#### `ADMIN-S6-003`: Storybook Visual Audit and Documentation Wrap-Up
- **Subtasks:**
  1. Inspect all administration component stories in Storybook.
  2. Verify accessibility compliance and keyboard navigation across modals and tables.
  3. Prepare final release notes and pull request description.
- **Dependencies:** `ADMIN-S6-002`.
- **Files/Directories:** `.storybook/`, `docs/ui-ux/administration/`.
- **Acceptance Criteria:** Storybook builds cleanly without warnings; all components documented.
- **Tests:** Storybook static build test.
- **Risks:** Missing stories for edge-case component variants.
- **Estimated Effort:** 2 days.
