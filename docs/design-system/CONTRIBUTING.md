# Contributing to the Pixely Design System

## Workflow

1. **Tokens:** Edit token values in `resources/js/design-system/tokens/design-tokens.ts`. Run `npm run generate:design-system-tokens` and commit changes.
2. **Components:** Add reusable components under `resources/js/design-system/components/` and export them in `resources/js/design-system/index.ts`.
3. **Stories:** Author accompanying `.stories.ts` files for Storybook discovery.
4. **Validation:** Run unit tests (`npm test`), token freshness check (`npm run check:design-system-tokens`), and visual regression tests (`npm run test:visual`).
