# Pixely Platform — Brand Core (v0.1)

This documentation formalizes the approved **Pixely Brand Core v0.1** integration into Pixely Platform, establishing the visual identity direction: geometric P symbol, detached pixel, cyan/blue/violet gradient, and sans-serif typography.

## Brand Asset Locations

- Public assets directory: `public/brand/`
  - Logos: `public/brand/logos/`
  - Favicons: `public/brand/favicons/` (and `public/favicon.svg`)
- Source documentation: `docs/brand/`

## Brand Colour Palette

Centralized in `resources/js/design-system/tokens/design-tokens.ts`:

| Token / Name | Hex Code | Intended Usage |
|---|---|---|
| **Pixely Navy** | `#101B3A` | Dark backgrounds, primary text, high-contrast surfaces |
| **Pixely Cyan** | `#08B9F2` | Accents, information states, gradient highlights |
| **Pixely Blue** | `#1768F5` | Secondary brand color, links, interactive elements |
| **Pixely Violet** | `#7029E8` | Primary brand accent, primary buttons, branding highlights |
| **Pixely Blue Grey** | `#53658B` | Secondary text, muted borders, subtle UI elements |

## Logo Variants & Usage Rules

1. **Main Logo (`pixely-logo-color.svg`)**:
   - Use on light backgrounds for public websites and public-facing surfaces.
2. **Dark Background Logo (`pixely-logo-dark-background.svg`)**:
   - Use on navy or deep dark backgrounds.
3. **White Logo (`pixely-logo-white.svg`)**:
   - Use on dark backgrounds requiring high contrast white branding.
4. **Monochrome Logo (`pixely-logo-monochrome.svg`)**:
   - Use in single-color or print contexts where full color is unavailable.
5. **Standalone P Symbol (`pixely-symbol-*.svg`)**:
   - Use for favicons, application icons, avatars, and compact spaces where the full logo does not fit.

### Administration Navigation Note
For the administration navigation menu, the design specification requires the **Pixely wordmark without the P symbol**.
*Important*: The dedicated wordmark-only SVG variant is planned for a subsequent Brand Core update. Per project rules, we do not fabricate it or use the complete logo as a permanent substitute; text rendering (`Pixely`) is used temporarily while documenting this pending asset requirement.

## Vue Components

The design system provides three reusable branding components exported via `@design-system`:

- `<PixelyLogo variant="color|dark-background|white|monochrome" size="..." />`
- `<PixelySymbol variant="color|white|monochrome" size="..." />`
- `<PixelyWordmark />`

Example usage in Vue SFC:
```vue
<script setup lang="ts">
import { PixelyLogo, PixelySymbol } from '@design-system'
</script>

<template>
  <PixelyLogo variant="color" width="180" />
  <PixelySymbol variant="color" size="32" />
</template>
```

## Favicon and Metadata

- The SVG favicon (`public/favicon.svg`) is integrated into application views (`resources/views/app.blade.php` and `resources/views/welcome.blade.php`).

## Remaining Branding Work

- Await the official standalone wordmark SVG asset in a future Brand Core release for the administration header.
