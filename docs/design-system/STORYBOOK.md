# Storybook & Visual Regression Guide

## Storybook Development

- **Local Execution:** Run `npm run storybook` to start Storybook locally at `http://localhost:6006`.
- **Production Build:** Run `npm run build-storybook` to compile static assets into `storybook-static/`.
- **GitHub Pages Deployment:** Configured via `.github/workflows/deploy-storybook.yml` and static asset uploads in CI.

## Playwright Visual Regression Testing

- **Configuration:** Defined in `playwright.visual.config.ts`.
- **Execution:** Run `npm run test:visual` to execute visual regression tests against the local Storybook server.
- **Updating Baselines:** Run `npm run test:visual:update` intentionally when visual changes are approved.
- **CI Integration:** Automated in `.github/workflows/ci.yml` via the `visual-regression` job.
