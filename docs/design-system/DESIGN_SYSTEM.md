# Pixely Platform Design System

## Purpose and scope

The Design System provides shared visual foundations for the administration
SPA and extension administration UIs. Vuetify 4 is the component layer; do not
add a second component library without an Architecture Decision Record. Public
website presentation remains separate from the administration theme.

## Tokens and themes

`resources/js/design-system/tokens/design-tokens.ts` is the sole editable
source for semantic color palettes and the typography, spacing, shape,
elevation, interaction, and layout token families. The exported `colors`
object remains the light palette for existing consumers; `darkColors` and
`themes` expose the coordinated dark palette and both theme variants.
Vuetify consumes these palettes directly.

The token block in `resources/js/shared/styles/design-system.scss` is
generated from `stylesheetTokens` in the TypeScript module. Do not edit that
block by hand. After changing token values, run
`npm run generate:design-system-tokens`; `npm run check:design-system-tokens`
checks that the committed stylesheet matches the source, and both the Vite
and Storybook builds run that check. The surrounding stylesheet rules and
Vuetify semantic aliases remain authored CSS; they map behavior and active
theme values rather than duplicating raw token values.

| Semantic token | Light | Dark |
| --- | --- | --- |
| Primary | `#6557E8` | `#B2A8FF` |
| Primary hover | `#5546D5` | `#C4BBFF` |
| Primary light | `#F0EDFF` | `#39344F` |
| Background | `#FAFAFC` | `#191A22` |
| Surface | `#FFFFFF` | `#242530` |
| Surface variant | `#F0EDFF` | `#30313D` |
| Primary text | `#202238` | `#F3F2FA` |
| Secondary text | `#667085` | `#C1C0CF` |
| Border | `#E4E6EF` | `#41424F` |
| Success | `#16865A` | `#4CC98A` |
| Warning | `#B76E00` | `#F0BD62` |
| Error | `#D64545` | `#FF8585` |
| Info | `#3975D7` | `#82B5FF` |

Prefer Vuetify semantic colors (`primary`, `surface`, `background`, `error`,
and related values) in components. CSS aliases such as `--px-admin-primary`
map to the active Vuetify theme. Use those aliases or Vuetify theme variables
when a component needs a CSS value. Do not copy palette hex values into
component styles. The approved light warning, error and info accents are
intended as semantic indicators; pair them with theme text on tinted surfaces
rather than relying on those accent colors for small text.

The administration shell retains its existing `system`, `light` and `dark`
user preference behavior. Inter is bundled locally via `@fontsource/inter` as
the preferred typeface, with system sans-serif fallbacks; no remote font
import is used.
The public website retains its separate, minimal theme foundation.

## Extension identity tokens

`extensionAccents` in `resources/js/design-system/tokens/design-tokens.ts` is
the source for extension-specific UI colors. Public extension headers, auth
screens, and administration shortcuts should use these tokens instead of
reintroducing local palette values.

| Extension | Light primary | Light accent | Dark primary | Dark accent |
| --- | --- | --- | --- | --- |
| Movies | `#032541` | `#01B4E4` | `#0D3B66` | `#38BDF8` |
| Music | `#168A58` | `#2FAF78` | `#53C98F` | `#8BE3B0` |
| Gallery | `#BE123C` | `#E11D48` | `#E11D48` | `#FB7185` |
| Blog | `#08B9F2` | `#22D3EE` | `#38BDF8` | `#7DD3FC` |
| Store | `#B76E00` | `#F59E0B` | `#F59E0B` | `#FBBF24` |

The extension logo artwork lives in `public/brand/extensions/<slug>/`; its
controlled gradient stops may include supporting shades. Keep functional UI
colors tied to `extensionAccents`. Public Music and Movies auth pages pass the
site accent into the shared Core `AuthCard`; its focus border, label, and soft
halo inherit that accent. Music uses green, while Movies uses cyan.

See [Brand Identity](../brand/README.md) for asset variants and usage, and
[ADR-0012](../architecture/adr/ADR-0012-extension-brand-asset-contract.md) for
the shared asset contract.

## Shared CSS tokens

The global stylesheet token layer is
`resources/js/shared/styles/design-system.scss`, imported by
`resources/js/app.ts` and Storybook. Its generated block provides:

| Family | Prefix | Examples |
| --- | --- | --- |
| Typography | `--px-font-*` | Font family, type scale, line heights |
| Spacing | `--px-space-*` | 4px-based spacing scale |
| Shape | `--px-radius-*` | Small to extra-large radii, pill |
| Elevation | `--px-elevation-*` | Three restrained shadow levels |
| Interaction | `--px-focus-*` | Visible keyboard focus ring |
| Layout | `--px-content-*`, `--px-layout-*` | Content width and responsive gutters |
| Admin semantic aliases | `--px-admin-*` | Active theme background, surface, text, primary and border |

Use these tokens for new platform-owned UI rather than adding arbitrary
one-off values. Prefer Vuetify semantic colors and spacing utilities where
they express the design intent.

## Theme preference

The account preference remains `system`, `light`, or `dark` and is persisted
through Core's existing `useSettingsStore`. The pure
`resolveEffectiveTheme` function and literal `ThemePreference` type live in
the Design System and have no Core Settings dependency. The
application-specific controller in
`resources/js/shared/composables/useThemePreference.ts` resolves the saved
preference to Vuetify's `pixelyLight` or `pixelyDark` theme while the admin
shell is mounted. It watches operating-system color-scheme changes only while
the saved preference is `system`, removes its media query listener when the
admin shell unmounts, and restores the pre-admin Vuetify theme baseline when
leaving admin. Public routes therefore keep their separate theme foundation.
Preference updates are applied only after persistence succeeds.
The profile preference form continues to show save errors inline; the shell's
quick theme control reports failed saves through the shared error notification.

`resolveEffectiveTheme` is also used by Storybook. The preview toolbar exposes
all three user preferences and a simulated system light/dark setting, so a
story can test either operating-system appearance while the preference is
`system`.

## Public frontend imports

Import supported Design System components, token exports and theme types from
the stable `@design-system` entry point:

```ts
import { PixelyCard, colors, resolveEffectiveTheme } from '@design-system'
```

The supported public component exports are explicitly listed in
`resources/js/design-system/components/index.ts`. Auth-page and CRM-specific
components remain outside that entry point; extensions should not import
another extension's internal implementation through it.
`PixelyCardProps` and `PixelyStatCardProps` are supported public types exported
alongside their components.

## Component conventions

1. Prefer Vuetify components and existing shared components over duplicated
   controls.
2. Keep domain-specific components inside their owning Core domain or
   extension. Put cross-domain components in the Design System or `shared/`
   only when they genuinely serve multiple domains.
3. Keep reusable styling in SCSS under the relevant `styles/` directory.
4. Ensure keyboard focus is visible, controls have accessible names, and
   color is not the only way to convey state.
5. Respect the user's reduced-motion preference.
6. Preserve both light and dark theme support when adding colors or surfaces.

## Responsive baseline

- Small screens: up to 600px.
- Medium screens: 601px–960px.
- Large screens: above 960px.

These are project guidance values, not a replacement for Vuetify's responsive
display utilities. Prefer `useDisplay()` and Vuetify grid/layout components
where possible.

## Storybook and validation status

Storybook 8 is configured for Vue 3 and Vite in `.storybook/`, with stories
discovered in `resources/js/` and extension frontend directories. Its preview
uses the application Vuetify instance, shared CSS token foundation and
production theme resolver.
The **Brand / Official extension identities** story shows the five production
SVG identity sets and the P13.2A preview board. Storybook serves the brand
directory from `public/brand/` at `/brand/` via `.storybook/main.ts`.
Reusable component stories exist for selected Design System and extension
components; this does not mean every component or state is documented.

The theme palette has not had a complete contrast or accessibility audit.
Follow the accessibility guidance above, but do not claim WCAG conformance or
that every legacy screen has been migrated without separate evidence and
review.

## Product scope

Any future Website Workspace work is for the one website operated by a Pixely
installation, as defined by ADR-0010. It is not a multi-site or tenant
workspace. The Design System does not itself implement a Website Workspace,
marketplace or dashboard metrics.
