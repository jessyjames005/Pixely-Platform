# Pixely Platform Brand Identity

This guide records the Pixely Brand Core and the P13 identity work. The platform
uses one geometric Pixely P mark and wordmark; extensions keep that shared
geometry while adding their own pictogram and accent palette.

## Sources of truth

- Core Pixely logos and symbols: `public/brand/logos/`.
- Extension identity assets: `public/brand/extensions/<slug>/`.
- Extension UI colors: `extensionAccents` in
  `resources/js/design-system/tokens/design-tokens.ts`.
- Design and component guidance: [Pixely Design System](../design-system/DESIGN_SYSTEM.md).
- Decision record: [ADR-0012 — Extension brand asset contract](../architecture/adr/ADR-0012-extension-brand-asset-contract.md).

The P13.2A preview board is available at
[`public/brand/extensions/p13-brand-preview.svg`](../../public/brand/extensions/p13-brand-preview.svg).
It shows the core marks, extension identities, and public/admin applications.

## Pixely core palette

The platform's identity colors are distinct from extension interface accents.
The editable source is `resources/js/design-system/tokens/design-tokens.ts`.

| Color | Hex | Use |
| --- | --- | --- |
| Pixely Navy | `#101B3A` | Wordmark, primary text, and dark identity surfaces |
| Pixely Cyan | `#08B9F2` | Brand highlights and gradient stops |
| Pixely Blue | `#1768F5` | Links and interactive highlights |
| Pixely Violet | `#7029E8` | Platform primary accent and core brand gradients |
| Pixely Blue Grey | `#53658B` | Secondary text and muted details |

## Extension accent palettes

Use the extension tokens for site-specific interface accents. The values below
are the light-theme `primary` and `accent`; the matching dark-theme values are
also defined in `extensionAccents`.

| Extension | Primary | Accent |
| --- | --- | --- |
| Pixely Movies | `#032541` | `#01B4E4` |
| Pixely Music | `#168A58` | `#2FAF78` |
| Pixely Gallery | `#BE123C` | `#E11D48` |
| Pixely Blog | `#08B9F2` | `#22D3EE` |
| Pixely Store | `#B76E00` | `#F59E0B` |

Movies uses its cyan accent for public auth focus states; Music uses its warm
green primary. Brand artwork can use controlled gradient shades alongside the
canonical UI tokens.

## Core logo variants

Core logo variants live in `public/brand/logos/` and have transparent canvases.

- `pixely-logo-color.svg`: full-color wordmark for light surfaces.
- `pixely-logo-dark-background.svg` and `pixely-logo-white.svg`: high-contrast
  versions for dark surfaces.
- `pixely-logo-monochrome.svg`: single-color use.
- `pixely-symbol-*.svg`: compact mark for application icons, favicons, avatars,
  and the collapsed administration rail.

Use `<PixelyLogo>`, `<PixelySymbol>`, and `<PixelyWordmark>` for these core
Pixely assets. These components load the platform identity; extension lockups
remain static assets under `public/brand/extensions/`. Do not substitute an
extension mark for the platform identity in the administration shell.

## Extension assets and usage

Each directory under `public/brand/extensions/` contains the same asset set:

| File | Intended use |
| --- | --- |
| `logo.svg` | Primary hybrid logo lockup |
| `logo-light.svg` | Logo on a light surface |
| `logo-dark.svg` | Logo on a dark surface |
| `logo-monochrome.svg` | Single-color lockup |
| `symbol.svg` | Shared P with the extension-specific pictogram badge |
| `favicon.svg` | Compact browser/site icon |

The logo lockups use transparent backgrounds. Public Music and Movies sign-in
and registration pages select the dark or light lockup to match the auth-panel
surface and take their UI focus accent from the extension tokens. Public headers
use the shared `PixelyPublicHeader`; administration keeps the core Pixely mark
and uses extension accents for extension-specific navigation and controls.

## Storybook and review

Storybook's **Brand / Official extension identities** story displays the actual
light/dark lockups, compact symbols, favicons, and P13.2A preview board for all
five extensions. `.storybook/main.ts` maps `public/brand/` to the Storybook
`/brand/` URL path so these examples load the same source assets as the app.

Review the preview board and Storybook in both light and dark contexts before
approving visual identity changes. SVG source is the scalable production asset;
the preview board is an illustrative specimen, not an additional logo source.
