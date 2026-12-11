# Pixely Platform Documentation

This directory contains the maintained technical documentation for Pixely
Platform. Sprint notes and architecture decision records describe the state and
decisions of their respective periods; implementation details should be checked
against the current source code and the current guides below.

## Start here

- [Project rules](development/PROJECT_RULES.md) — repository conventions,
  architecture boundaries, development and validation requirements.
- [Architecture principles](development/architecture-principles.md) — design
  principles that apply across Core and extensions.
- [Frontend architecture](architecture/frontend-architecture.md) — Vue
  application structure, routing, navigation and shared UI.
- [Design system](design-system/README.md) — visual tokens, component reference, thening, accessibility, responsive design, and Storybook documentation.

## Documentation map

- `api/` — API examples, query conventions and OpenAPI workflow.
- `architecture/` — platform architecture, extension contracts, lifecycle,
  update manager, diagrams and ADRs, including [ADR-0012 — extension brand
  assets](architecture/adr/ADR-0012-extension-brand-asset-contract.md).
- `brand/` — [Pixely Brand Identity](brand/README.md), core logo guidance and
  extension identity assets.
- `development/` — contributor workflow, CI and browser testing.
- `design-system/` — [UI tokens, components, theming and Storybook guide](design-system/README.md).
- `handbook/` — operational guides for Core and extension developers.

Versioned sprint architecture notes under `architecture/extensions/` record
incremental delivery decisions. They are historical references; the current
contracts and guides at the top level describe the supported implementation.

## API reference

The interactive API reference is served at `/docs/api`. The application exposes
its current OpenAPI JSON at `/docs/api/openapi.json`. The repository also keeps
`api/openapi.yml` for the local Swagger UI and its compatibility checks; consult
[OpenAPI generation](api/openapi-generation.md) before changing that workflow.
