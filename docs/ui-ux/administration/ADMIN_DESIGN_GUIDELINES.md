# Pixely Platform Administration Design Guidelines

## 1. Premium SaaS Art Direction

The Pixely Platform administration interface follows a **Premium SaaS** design philosophy characterized by:
- **Restrained Elegance:** Clean spatial hierarchy, intentional color accents, and generous whitespace preventing visual clutter.
- **Information Density & Clarity:** High readability for complex data grids, audit logs, and configuration matrices without feeling dense or unapproachable.
- **Signature Visual Cues:** Subtle top gradient card accents (`--px-card-accent-gradient`) providing a distinctive brand signature across primary cards and headers.
- **Seamless Theming:** Instant, flicker-free switching between meticulously tuned light and dark themes using CSS custom properties mapped directly from Vuetify semantic themes.

---

## 2. Existing Pixely Brand Identity

The administration UI integrates the official Pixely brand assets:
- **Logotype & Symbol:** Utilizes `PixelyWordmark`, `PixelySymbol`, and `PixelyLogo` from the design system.
- **Primary Brand Color:** Pixely Indigo (`#6557E8` in light mode, `#B2A8FF` in dark mode) representing core platform actions, active states, and primary buttons.
- **Brand Typography:** Built upon the local Inter typeface (`@fontsource/inter`) ensuring typographic consistency and offline reliability.

---

## 3. Core Colour System

The color architecture is governed by design tokens defined in `resources/js/design-system/tokens/design-tokens.ts` and compiled into CSS custom properties in `resources/js/shared/styles/design-system.scss`:

| Semantic Token | Light Mode Value | Dark Mode Value | Role / Usage |
| :--- | :--- | :--- | :--- |
| **Primary** | `#6557E8` | `#B2A8FF` | Primary buttons, active tabs, focus rings, interactive highlights |
| **Primary Hover** | `#5546D5` | `#C4BBFF` | Hover states for primary interactive elements |
| **Primary Light** | `#F0EDFF` | `#39344F` | Tinted backgrounds, active row highlights, soft badges |
| **Background** | `#FAFAFC` | `#191A22` | Application viewport background behind cards and containers |
| **Surface** | `#FFFFFF` | `#242530` | Cards, modals, dropdown menus, table containers |
| **Surface Variant**| `#F0EDFF` | `#30313D` | Secondary cards, hovered table rows, filter bars |
| **Primary Text** | `#202238` | `#F3F2FA` | Headings, primary table cells, high-emphasis body text |
| **Secondary Text**| `#667085` | `#C1C0CF` | Subtitles, descriptions, table headers, metadata |
| **Border** | `#E4E6EF` | `#41424F` | Card outlines, divider lines, form input borders |
| **Success** | `#16865A` | `#4CC98A` | Positive status badges, success alerts, completion checkmarks |
| **Warning** | `#B76E00` | `#F0BD62` | Warning notices, pending states, cautionary badges |
| **Error** | `#D64545` | `#FF8585` | Destructive actions, validation errors, critical alerts |
| **Info** | `#3975D7` | `#82B5FF` | Informational callouts, secondary links, active indicators |

---

## 4. Extension Accent System

Extensions inject domain-specific branding through centralized `extensionAccents` tokens rather than arbitrary local hex values:

| Extension | Light Primary | Light Accent | Dark Primary | Dark Accent |
| :--- | :--- | :--- | :--- | :--- |
| **Cinema Movies** | `#032541` | `#01B4E4` | `#0D3B66` | `#38BDF8` |
| **Music Catalog** | `#168A58` | `#2FAF78` | `#53C98F` | `#8BE3B0` |
| **Gallery & Media**| `#BE123C` | `#E11D48` | `#E11D48` | `#FB7185` |
| **Blog & Content**| `#08B9F2` | `#22D3EE` | `#38BDF8` | `#7DD3FC` |
| **Store & Commerce**| `#B76E00` | `#F59E0B` | `#F59E0B` | `#FBBF24` |

These tokens power extension-specific header highlights, module badges, and authorization card accents.

---

## 5. Gradient Accent Rules

The signature **Top Gradient Accent** is applied to primary administration cards (`PixelyCard`, `ProfileIdentityCard`, and dashboard widget frames):
- **Height:** Exactly `3px` spanning the top border of the card surface.
- **Composition:** Linear gradient combining primary brand color (`primary`) transitioning into an informational highlight (`info` or extension accent).
- **CSS Rule:**
  ```scss
  position: relative;
  &::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: var(--px-card-accent-gradient, linear-gradient(90deg, #6557E8 0%, #3975D7 100%));
    border-top-left-radius: inherit;
    border-top-right-radius: inherit;
  }
  ```
- **Usage Control:** Enabled by default on primary workspace containers and profile identities; optional (`accent="gradient"`) on standard `PixelyCard` instances.

---

## 6. Typography

- **Font Family:** Inter (`@fontsource/inter`), falling back to system sans-serif (`-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif`).
- **Type Scale:**
  - Display / Page Title: `24px / 32px` (Bold - `700`)
  - Section Heading (H2): `18px / 24px` (Semi-bold - `600`)
  - Card Title / Subheading (H3): `15px / 20px` (Medium - `500`)
  - Body Text: `14px / 20px` (Regular - `400`)
  - Caption / Metadata: `12px / 16px` (Regular / Medium)
- **Monospace Code:** JetBrains Mono or system monospace for API keys, IDs, and code blocks (`--px-font-mono`).

---

## 7. Spacing

Strict adherence to a **4px base grid** (`--px-space-*`):
- `px-space-1`: `4px`
- `px-space-2`: `8px`
- `px-space-3`: `12px`
- `px-space-4`: `16px` (Standard component padding)
- `px-space-6`: `24px` (Section spacing / card padding)
- `px-space-8`: `32px` (View container margins)

---

## 8. Borders and Radius

- **Border Width:** `1px` solid utilizing `--px-admin-border`.
- **Border Radius Palette (`--px-radius-*`):**
  - Small (`sm`): `4px` (Badges, chips, inner inputs)
  - Medium (`md`): `8px` (Buttons, form controls, standard cards)
  - Large (`lg`): `12px` (Modals, primary containers, dropdown panels)
  - Extra Large (`xl`): `16px` (Dialogs, main dashboard wrappers)
  - Pill (`pill`): `9999px` (Status badges, avatar wrappers, search bars)

---

## 9. Elevation

Restrained 3-tier shadow hierarchy (`--px-elevation-*`):
- Level 1 (`--px-elevation-1`): Resting cards, table headers (`0 1px 3px rgba(32, 34, 56, 0.06)`)
- Level 2 (`--px-elevation-2`): Hovered cards, dropdown menus, floating toolbars (`0 4px 12px rgba(32, 34, 56, 0.08)`)
- Level 3 (`--px-elevation-3`): Modals, dialogs, drawers (`0 12px 32px rgba(32, 34, 56, 0.14)`)

---

## 10. Responsive Layouts

- **Breakpoints:**
  - `xs`: < 600px (Mobile stacked layout, persistent drawer collapses to temporary overlay)
  - `sm`: 600px - 959px (Tablet two-column reflow)
  - `md`: 960px - 1279px (Standard desktop layout with rail sidebar)
  - `lg+`: ≥ 1280px (Expanded sidebar, full multi-column grid & data tables)
- **Fluid Containers:** Max content width bounded by `--px-content-max-width` with responsive horizontal gutters (`--px-layout-gutter`).

---

## 11. Accessibility (a11y)

- **Contrast Ratios:** Minimum WCAG AA compliance (4.5:1 for body text, 3:1 for large text/ui components) across both light and dark themes.
- **Focus Indicators:** Explicit keyboard focus ring (`--px-focus-ring`) applied to all interactive elements (`outline: 2px solid var(--px-admin-primary); outline-offset: 2px;`).
- **ARIA Roles:** Proper labeling (`aria-label`, `aria-describedby`, `role="region"`) on custom navigation, tables, and modal dialogs.
- **Motion:** Respects `prefers-reduced-motion` media queries by disabling non-essential transitions and decorative glow animations.

---

## 12. Interaction States

- **Default:** Clean neutral surface with standard borders.
- **Hover:** Subtle surface elevation shift (`background-color: var(--px-admin-surface-variant)`) or shadow enhancement.
- **Active / Pressed:** Scale down (`scale(0.98)`) or background darkening.
- **Disabled:** Reduced opacity (`0.5`) with pointer events disabled (`cursor: not-allowed`).
- **Loading:** Skeleton placeholder loaders matching exact component geometry (`v-skeleton-loader`).
