# Pixely Platform — Brand Core (v0.1) & Harmonization (P13)

This documentation formalizes the approved **Pixely Brand Core v0.1** and **P13 Brand Harmonization** integration into Pixely Platform, establishing the visual identity direction: geometric P symbol, detached pixel, cyan/blue/violet gradient, and sans-serif typography.

## Brand Asset Locations

- Public assets directory: `public/brand/`
  - Logos: `public/brand/logos/`
  - Favicons: `public/brand/favicons/` (and `public/favicon.svg`)
- Source documentation: `docs/brand/`

## Brand Colour Palette

Centralized in `resources/js/design-system/tokens/design-tokens.ts`:

| Token / Name | Hex Code | Intended Usage |
|---|---|---|
| **Pixely Navy** | `#101B3A` | Dark backgrounds, primary text, high-contrast surfaces, admin light-theme wordmark |
| **Pixely Cyan** | `#08B9F2` | Accents, information states, gradient highlights |
| **Pixely Blue** | `#1768F5` | Secondary brand color, links, interactive elements |
| **Pixely Violet** | `#7029E8` | Primary brand accent (`primary`), primary buttons, Music extension accent, branding highlights |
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
   - Use for favicons, application icons, avatars, and compact administration sidebar rail representation.

### Administration Navigation Branding
- **Expanded Sidebar**: Uses the full Pixely Platform logo on the navy administration rail.
- **Collapsed Sidebar (Rail)**: Displays the standalone geometric P symbol (`<PixelySymbol>`).
- **Administration Content**: Keeps light, softly tinted surfaces and uses extension accent colours on extension shortcuts.

### Public Platform & Extension Branding
- **Platform Home (`/`)**: Uses the full color horizontal Pixely Platform logo, cyan-to-blue-to-violet accents, and a light surface with restrained geometric decoration.
- **Public Extension Headers**: Use the white Pixely Platform logo on the extension's accent background, followed by the extension name.
- **Extension Cards**: Use distinct extension pictograms and the canonical accent from `extensionAccents`; keep the Pixely P logo itself shared across the platform.
- **Responsive Layout**: The platform hero and extension grid collapse to a single or two-column layout on narrow screens.

### Extension Branding Rules & Official Assets (P13.2A)
Each extension preserves the common Pixely visual identity:
- Common Pixely geometric P symbol (`PixelySymbol`).
- Extension-specific accent colours centralized in `design-tokens.ts` (`extensionAccents`).
- Official SVG extension brand assets located under `public/brand/extensions/`:
  - **Pixely Movies** (`public/brand/extensions/movies/`): Navy / Cyan accent (`#032541` / `#01b4e4`)
  - **Pixely Music** (`public/brand/extensions/music/`): Violet accent (`#7029E8`)
  - **Pixely Gallery** (`public/brand/extensions/gallery/`): Rose accent (`#be123c`)
  - **Pixely Blog** (`public/brand/extensions/blog/`): Cyan / Turquoise accent (`#08b9f2`)
  - **Pixely Store** (`public/brand/extensions/store/`): Amber / Gold accent (`#b76e00`)

Each extension asset directory contains:
1. `logo.svg` — Primary color hybrid logo lockup.
2. `logo-light.svg` — Optimized for light backgrounds.
3. `logo-dark.svg` — Optimized for dark/navy backgrounds.
4. `logo-monochrome.svg` — Single-color variant.
5. `symbol.svg` — Standalone extension symbol.
6. `favicon.svg` — Square favicon.

The compact symbols retain the shared geometric Pixely P and add a small
extension-specific pictogram within the lower-right badge area. The combined
[P13 identity preview](../../public/brand/extensions/p13-brand-preview.svg)
shows the primary logo variants, extension marks, and public/admin identity
applications.

## Vue Components

The design system provides three reusable branding components exported via `@design-system`:

- `<PixelyLogo variant="color|dark-background|white|monochrome" size="..." />`
- `<PixelySymbol variant="color|white|monochrome" size="..." />`
- `<PixelyWordmark variant="navy|white|auto" size="..." />`

## Storybook & Validation

Storybook stories cover all logo variants, wordmarks, standalone symbols, and hybrid extension identities across light and dark themes.
