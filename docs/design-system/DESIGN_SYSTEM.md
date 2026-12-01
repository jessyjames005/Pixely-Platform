# Pixely Platform Design System

## Purpose and scope

The Design System provides shared visual foundations for the administration
SPA and extension administration UIs. Vuetify 4 is the component layer; do not
add a second component library without an Architecture Decision Record. Public
website presentation remains separate from the administration theme.

## Tokens and themes

`resources/js/design-system/tokens/design-tokens.ts` is the canonical source
for semantic color palettes consumed by Vuetify. The exported `colors` object
remains the light palette for existing consumers; `darkColors` and `themes`
expose the coordinated dark palette and both theme variants. The module also
exports JavaScript typography, spacing, shape and elevation values.
`resources/js/shared/styles/design-system.scss` separately defines the CSS
custom properties used by stylesheets; those CSS properties are not generated
from the TypeScript tokens. Keep CSS values centralized there, use the
Vuetify theme for semantic colors, and avoid copying either set into
components.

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

## Shared CSS tokens

The global token layer is `resources/js/shared/styles/design-system.scss`,
imported by `resources/js/app.ts` and Storybook. It provides:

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
uses the application Vuetify instance and shared CSS token foundation.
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
