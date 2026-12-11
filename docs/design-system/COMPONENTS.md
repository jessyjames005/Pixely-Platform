# Pixely Platform Component Reference

## Overview

The Design System provides reusable Vue 3 / Vuetify 4 components exported via `@design-system` (`resources/js/design-system/index.ts`). All components support TypeScript, light/dark themes, and accessibility best practices.

---

## Core Brand Components

### `PixelyLogo`
- **Import:** `import { PixelyLogo } from '@design-system'`
- **Purpose:** Renders the full Pixely logo lockup (wordmark + symbol).
- **Props:**
  - `variant` (string, default: `'color'`): Options `'color'`, `'white'`, `'dark'`, `'monochrome'`.
  - `height` (string | number, default: `32`): Height in pixels or CSS units.
- **Slots:** None.

### `PixelySymbol`
- **Import:** `import { PixelySymbol } from '@design-system'`
- **Purpose:** Renders the compact Pixely geometric P mark.
- **Props:**
  - `size` (string | number, default: `32`): Width and height.
- **Slots:** None.

### `PixelyWordmark`
- **Import:** `import { PixelyWordmark } from '@design-system'`
- **Purpose:** Renders the Pixely typography wordmark.
- **Props:**
  - `height` (string | number, default: `24`): Height in pixels.
- **Slots:** None.

---

## Navigation & Layout Components

### `PixelyPublicHeader`
- **Import:** `import { PixelyPublicHeader } from '@design-system'`
- **Purpose:** Responsive header component for public extension and authentication pages.
- **Props:**
  - `title` (string): Header title or brand name.
  - `logoUrl` (string): Optional custom logo URL.
  - `accentColor` (string): Extension accent color.
- **Slots:** `actions`, `nav`.

---

## Cards & Containers

### `PixelyCard`
- **Import:** `import { PixelyCard } from '@design-system'`
- **Purpose:** Standard platform card container with consistent elevation and border styling.
- **Props:**
  - `title` (string): Card header title.
  - `subtitle` (string): Card subtitle.
  - `flat` (boolean, default: `false`): Render flat without shadow.
- **Slots:** `default`, `actions`, `header`.

### `PixelyStatCard`
- **Import:** `import { PixelyStatCard } from '@design-system'`
- **Purpose:** Displays key metrics with label, value, trend indicator, and icon.
- **Props:**
  - `title` (string): Metric label.
  - `value` (string | number): Metric value.
  - `icon` (string): MDI icon name.
  - `trend` (number): Percentage trend (+/-).
- **Slots:** None.

### `PixelyEmptyState`
- **Import:** `import { PixelyEmptyState } from '@design-system'`
- **Purpose:** Informative placeholder when lists or search results are empty.
- **Props:**
  - `title` (string): Empty state heading.
  - `description` (string): Explanatory text.
  - `icon` (string): MDI icon name.
- **Slots:** `actions`.

---

## Form Controls & Utilities

### `PixelyPasswordField`
- **Import:** `import { PixelyPasswordField } from '@design-system'`
- **Purpose:** Secure password input with toggleable visibility icon.
- **Props:** Standard Vuetify text field props (`label`, `modelValue`, `rules`, etc.).

### `PixelyPageHeader`
- **Import:** `import { PixelyPageHeader } from '@design-system'`
- **Purpose:** Consistent page title banner with breadcrumbs and primary action slot.
- **Props:**
  - `title` (string): Page title.
  - `description` (string): Page description.
- **Slots:** `actions`, `breadcrumbs`.

### `PixelyCodeBlock`
- **Import:** `import { PixelyCodeBlock } from '@design-system'`
- **Purpose:** Syntax-highlighted code display component.
- **Props:**
  - `code` (string): Code content.
  - `language` (string, default: `'typescript'`): Language identifier.
- **Slots:** None.

---

## CRM & Specialized Components

The Design System also bundles specialized modules under `@design-system/crm` and `@design-system/calendar` for analytics, data tables (`PixelyDataTable`), trend lines (`PixelyTrendLine`), and calendar scheduling.
