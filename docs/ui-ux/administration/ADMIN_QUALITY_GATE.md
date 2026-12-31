# Pixely Platform Administration Quality Gate

Every administration view, core module, and installed extension admin screen must successfully pass the following mandatory quality gates before being marked complete for production delivery.

---

## 1. Visual Consistency
- **Design Token Compliance:** Zero hardcoded hex colors or inline font values; all styling must derive from centralized design tokens (`--px-admin-*`, `--px-space-*`, `--px-radius-*`).
- **Card & Header Standards:** Primary cards utilize `PixelyCard` with top gradient accents (`--px-card-accent-gradient`) where applicable; page headers use standardized `PixelyPageHeader`.
- **Typography & Spacing:** Adherence to Inter type scale and 4px-based grid spacing rules.

## 2. Functional Integrity
- **CRUD Operations:** All create, read, update, and delete actions successfully communicate with backend API endpoints with proper loading feedback and error handling.
- **State Persistence:** Form states, table pagination, filter selections, and user preferences persist correctly across sessions.
- **Extension Contracts:** Extensions adhere to navigation, routing, and block capability contracts without bypassing core authorization middleware.

## 3. Responsive Behaviour
- **Fluid Layouts:** Views adapt seamlessly across small mobile screens (<600px), tablet viewports (600px - 959px), and large desktop displays (≥960px).
- **Navigation Shell:** Mobile navigation correctly collapses into temporary overlay drawers; desktop navigation supports rail and expanded modes without clipping.
- **Data Grids:** Tables and lists remain usable on narrow viewports via horizontal scrolling or responsive card reflow.

## 4. Dark and Light Themes
- **Theme Resolution:** Views render correctly under both light (`pixelyLight`) and dark (`pixelyDark`) Vuetify themes.
- **Contrast & Legibility:** All text and UI elements meet minimum WCAG AA contrast standards in both themes.
- **No Hardcoded Surfaces:** Backgrounds and borders use semantic Vuetify/design-system variables rather than static white/black values.

## 5. Accessibility (a11y)
- **Keyboard Navigation:** All interactive elements (buttons, inputs, tables, dialogs) are reachable and operable via keyboard (`Tab`, `Shift+Tab`, `Enter`, `Escape`).
- **Focus Rings:** Visible focus indicators (`--px-focus-ring`) appear on all focused elements.
- **ARIA Attributes:** Proper use of `aria-label`, `aria-describedby`, `role="dialog"`, and `role="region"` across custom components.

## 6. Loading and Error States
- **Skeleton Loaders:** Data-fetching views display appropriate `v-skeleton-loader` placeholders during asynchronous loading.
- **Empty States:** Empty lists and search results display `PixelyEmptyState` with helpful guidance and call-to-action buttons.
- **Error Feedback:** API failures and validation errors trigger standardized toast notifications (`useNotify`) or inline form alerts rather than silent failures.

## 7. Automated Tests
- **Design Token Sync:** `npm run check:design-system-tokens` passes successfully.
- **Type Checking:** `npm run typecheck` passes with zero TypeScript errors.
- **Linting:** `npm run lint` passes without warnings.
- **Component Unit Tests:** Vitest unit tests cover new or refactored component props, events, and states.
- **E2E Smoke Tests:** Playwright test suites verify core navigation and CRUD flows.

## 8. No Regressions
- **Backward Compatibility:** Existing core and extension APIs remain unbroken; deprecated properties are supported via fallback props.
- **Isolation:** Extension styles do not leak into or disrupt core administration views.
- **Performance:** Page load times and bundle sizes remain within performance budgets.
