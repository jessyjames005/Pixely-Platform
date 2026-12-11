# Extension Storybook Guidelines

## Current status

Storybook 8 is configured for Vue 3 and Vite in `.storybook/`. It discovers
stories under `resources/js/` and `app/Extensions/**/resources/js/`. The
preview installs the same Vuetify instance and shared CSS token foundation as
the application. Reusable stories currently cover selected Design System and
extension components; Storybook setup does not imply that every component or
state has a story.

The configuration also serves `public/brand/` at the Storybook `/brand/` path.
The **Brand / Official extension identities** story uses these production SVGs
to display light and dark logo lockups, compact symbols, favicons, and the P13
identity board. Prefer this story when reviewing extension brand asset changes;
it is an asset specimen, not a workflow or a second brand source of truth.

Run Storybook in the existing Node development container:

```bash
docker exec pixely_node bash -c "cd /var/www && npm run storybook"
```

Build the static Storybook in the same container with:

```bash
docker exec pixely_node bash -c "cd /var/www && npm run build-storybook"
```

## What belongs in a story

Focus on reusable components and design-system primitives, not complete
business workflows or route-level application behavior.

- Keep a story beside its component or in a colocated `stories/` directory.
- Use typed Component Story Format (CSF) with the Vue 3 renderer.
- Reuse the configured Vuetify instance and shared theme tokens so examples
  match the application.
- Keep stories deterministic: use representative local props and fixtures,
  not live API requests or production user data.
- Document component purpose, meaningful props, slots, and interaction
  expectations.

Show states relevant to each component, such as default, loading, empty,
error, disabled, validation, and responsive variants. Not every component
needs every state. Include keyboard behavior and accessible labels when they
are part of the component contract.

## Extension ownership

An extension owns components used only by its frontend. Shared components
belong to Core only when multiple domains need the same generic behavior.
Stories must not become an alternative API, authorization boundary, or
extension discovery mechanism.

Do not import components from API-provided paths or execute templates from
untrusted data. Storybook is a development tool and must not change the
production bundle.

## Related guides

- [Extension Frontend Development Guide](frontend-development.md)
- [Extension Design System Guidelines](design-system.md)
- [Pixely Platform Design System](../../design-system/DESIGN_SYSTEM.md)
- [Pixely Brand Identity](../../brand/README.md)
