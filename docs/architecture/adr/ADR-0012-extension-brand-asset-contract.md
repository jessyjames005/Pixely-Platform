# ADR-0012: Official Extension Brand Asset Contract

## Status

Accepted

## Context

P13 introduced official brand assets for the platform's public extensions.
The platform needs a consistent way to preserve the Pixely identity across
extension sites while allowing each extension to remain visually recognizable.
Keeping ad hoc copies in views or embedding separate marks in each frontend
would make asset selection and accent colors drift over time.

## Decision

1. Store each official extension identity in
   `public/brand/extensions/<slug>/` as scalable SVG assets.
2. Provide the same asset roles for each identity: `logo.svg`,
   `logo-light.svg`, `logo-dark.svg`, `logo-monochrome.svg`, `symbol.svg`, and
   `favicon.svg`. Lockup canvases remain transparent so the correct variant can
   sit on the intended surface without a baked-in panel background.
3. Keep the geometric Pixely P as the shared mark. Extension `symbol.svg`
   assets add a domain-specific pictogram badge while retaining the shared P
   silhouette.
4. Keep functional extension UI colors in `extensionAccents` in
   `resources/js/design-system/tokens/design-tokens.ts`. Logo artwork may use
   coordinated gradient shades, but frontend controls and states use the
   palette tokens.
5. Select the appropriate light/dark lockup at the consuming surface. The
   Core platform logo remains the identity in the administration shell; an
   extension mark is used only where the extension itself is identified.
6. Use Storybook as the visual catalog for the shipped SVG variants. It serves
   `public/brand/` at `/brand/` and must reference the production files rather
   than copied mock assets.

## Consequences

### Positive

- Public, administration, and compact identity surfaces can use the same
  approved source assets.
- Accent colors remain auditable in one token module, including their light and
  dark variants.
- Designers and developers can review the real logo variants and symbols in
  Storybook and the P13 identity preview board.

### Trade-offs

- A new extension identity requires the full asset set, token values, and an
  update to the Storybook identity catalog.
- Static SVG assets do not automatically update when a token changes; the logo
  artwork and the token palette must be reviewed together.

## Compatibility

This contract does not change extension discovery, routes, APIs, or runtime
loading. It documents the visual asset and token boundary used by the P13
identity work. See [Pixely Brand Identity](../../brand/README.md) for the
current palette and asset inventory.
