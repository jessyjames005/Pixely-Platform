# Pixely Platform Design Tokens

## Overview

The single source of truth for design tokens is `resources/js/design-system/tokens/design-tokens.ts`. This file defines semantic color palettes, typography, spacing, shape, elevation, interaction, layout token families, and extension accent palettes.

## Token Generation & Freshness Validation

To keep stylesheet rules in sync with TypeScript tokens:
1. Edit token values in `resources/js/design-system/tokens/design-tokens.ts`.
2. Run `npm run generate:design-system-tokens` to update `resources/js/shared/styles/design-system.scss`.
3. Run `npm run check:design-system-tokens` to verify that the committed stylesheet matches the source tokens (also enforced in CI and Vite/Storybook builds).

## Core Semantic Color Palettes

| Semantic Token | Light Mode (`colors`) | Dark Mode (`darkColors`) | Description |
| --- | --- | --- | --- |
| `primary` | `#6557E8` | `#B2A8FF` | Primary interactive brand color |
| `primaryHover` | `#5546D5` | `#C4BBFF` | Primary hover state |
| `primaryLight` | `#F0EDFF` | `#39344F` | Tinted background / hover container |
| `background` | `#FAFAFC` | `#191A22` | Application background |
| `surface` | `#FFFFFF` | `#242530` | Card and component container surface |
| `surfaceVariant` | `#F0EDFF` | `#30313D` | Alternative or elevated surface |
| `textPrimary` | `#202238` | `#F3F2FA` | Primary body and heading text |
| `textSecondary` | `#667085` | `#C1C0CF` | Muted descriptions and secondary text |
| `border` | `#E4E6EF` | `#41424F` | Divider and border lines |
| `success` | `#16865A` | `#4CC98A` | Success messages and positive states |
| `warning` | `#B76E00` | `#F0BD62` | Warnings and cautionary states |
| `error` | `#D64545` | `#FF8585` | Errors, validation failures, and danger actions |
| `info` | `#3975D7` | `#82B5FF` | Informational callouts and links |

## Extension Accent Palettes

Each official extension defines its own primary and accent tokens for site-specific headers, auth screens, and administrative shortcuts:

| Extension | Light Primary | Light Accent | Dark Primary | Dark Accent |
| --- | --- | --- | --- | --- |
| **Movies** (`cinema`) | `#032541` | `#01B4E4` | `#0D3B66` | `#38BDF8` |
| **Music** (`music`) | `#168A58` | `#2FAF78` | `#53C98F` | `#8BE3B0` |
| **Gallery** (`gallery`) | `#BE123C` | `#E11D48` | `#E11D48` | `#FB7185` |
| **Blog** (`blog`) | `#08B9F2` | `#22D3EE` | `#38BDF8` | `#7DD3FC` |
| **Store** (`store`) | `#B76E00` | `#F59E0B` | `#F59E0B` | `#FBBF24` |

## Additional Token Families

- **Typography (`--px-font-*`)**: Font family (Inter), type scale, and line heights.
- **Spacing (`--px-space-*`)**: 4px-based spatial scale (4px, 8px, 12px, 16px, 24px, 32px, 48px, 64px).
- **Shape (`--px-radius-*`)**: Border radii ranging from small (`4px`) to extra-large (`16px`) and pill (`9999px`).
- **Elevation (`--px-elevation-*`)**: Three restrained shadow levels for cards, dropdowns, and modals.
- **Interaction (`--px-focus-*`)**: Standardized visible keyboard focus ring.
- **Layout (`--px-content-*`, `--px-layout-*`)**: Content max-width boundaries and responsive gutters.
