# Pixely Platform Theming & Theme Resolution

## Overview

Pixely Platform administration supports light and dark themes with user preference persistence (`system`, `light`, or `dark`).

## Theme Preference Management

- **Storage:** Preferences are stored via Core's `useSettingsStore`.
- **Pure Resolver (`resolveEffectiveTheme`):** Located in `resources/js/design-system/theme/theme-resolution.ts`, `resolveEffectiveTheme` takes a user preference (`system`, `light`, `dark`) and system media query match (`matchesDark: boolean`), returning `'light'` or `'dark'` without any Vue store or browser dependencies.
- **Composable (`useThemePreference`):** Located in `resources/js/shared/composables/useThemePreference.ts`, this controller resolves the saved preference to Vuetify's `pixelyLight` or `pixelyDark` theme while the admin shell is mounted. It dynamically listens to OS color scheme changes only when preference is set to `system`.

## Storybook Theme Preview

Storybook's preview toolbar exposes all three user preferences (`system`, `light`, `dark`) and simulated system appearance settings so stories can be tested in both light and dark modes.
