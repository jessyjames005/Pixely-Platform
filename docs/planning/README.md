# Pixely Platform — UI Redesign Prompts

This package contains independent Markdown prompts for the two visual redesign workstreams:

- **P10 — Admin redesign:** improve the administration interface using TailAdmin as a visual and UX reference.
- **P11 — Public redesign:** improve the public-facing website experience while supporting multiple site identities and templates.

## Architectural guardrails

These prompts assume the existing Pixely architecture must be preserved:

- Laravel backend and the existing Vue 3 + TypeScript frontend.
- Existing Vue Router, Pinia, Vuetify, Storybook, authentication, authorization, API clients and extension integration.
- Pixely Minimal remains the product identity.
- Material Design 3 principles guide accessibility and interaction quality.
- TailAdmin is a visual/UX reference, not a technical foundation to import.
- Do not add Tailwind, another CSS framework, another router, or duplicate design-system infrastructure without a separately documented proposal and explicit approval.
- PHP Attributes remain the OpenAPI source of truth; generated OpenAPI documentation must not be manually maintained.
- Backend authorization remains authoritative. Hiding a menu item is never a substitute for access control.

## Recommended execution order

1. Run **P10.1** and **P11.1** as read-only audits.
2. Review both reports and agree on priorities, dependencies and shared foundations.
3. Execute P10 and P11 incrementally. Do not start implementation lots before their prerequisites are validated.
4. After each lot, run the relevant tests, type checks, lint/build and Storybook checks available in the repository.
5. Keep each lot focused. Avoid broad unrelated refactoring.

## How to use

Open one Markdown file and give its complete content to the coding agent. Ask the agent to inspect the repository before acting. For audit prompts, do not authorize code changes. For implementation prompts, require a short plan and file list before editing.

## Important

The prompts are instructions for an agent, not evidence that a feature already exists. The agent must inspect the current repository and distinguish implemented, partial, missing and obsolete functionality. Never assume that the repository matches an old report.
