# ADR-0011: Design System Token and Theme Contract

## Status

Accepted

## Context

ADR-0008 records the selection of Vuetify as Pixely's administration component
foundation. The implementation subsequently had semantic palettes in
TypeScript while the matching CSS custom-property scales were maintained
separately. Theme preference resolution also lived in the admin shell, and
there was no stable import entry point for Design System consumers.

The approved P4 scope consolidates those contracts without changing Vuetify,
the admin shell layout, or any Core/extension API.

## Decisions

1. `resources/js/design-system/tokens/design-tokens.ts` is the only editable
   source for Design System token values. The marked token block in
   `resources/js/shared/styles/design-system.scss` is generated from that
   module. `npm run generate:design-system-tokens` regenerates it, and
   `npm run check:design-system-tokens` detects stale output. Vite and
   Storybook builds run the freshness check.
2. The persisted user preference remains `system`, `light`, or `dark` in
   Core's existing settings store. The Design System owns only the pure
   `ThemePreference` type and resolver from preference to `pixelyLight` or
   `pixelyDark`; it does not depend on Core Settings or Vuetify integration.
   The application-specific controller belongs in
   `resources/js/shared/composables/useThemePreference.ts`. Operating-system
   change events affect the active theme only in `system` mode and are cleaned
   up with the admin shell. The controller restores the Vuetify theme baseline
   captured when admin mounts, so public routes do not inherit an admin
   preference. Failed saves do not optimistically change the active theme;
   callers provide explicit error feedback.
3. `@design-system` is the stable public frontend entry point. Its supported
   component, component-prop type and pure theme type/resolver exports are
   explicitly curated; extension-specific implementations and application
   settings controllers are not exposed through it.
4. Storybook uses the production theme resolver and exposes toolbar controls
   for each saved preference plus simulated system-light and system-dark
   appearances.

## Consequences

### Positive

* TypeScript tokens and generated CSS cannot silently drift during supported
  Vite or Storybook builds.
* User theme preference, effective Vuetify theme, and system appearance have
  one shared resolution contract.
* Platform consumers have a stable public import path, and stories can
  exercise both system appearances without changing the saved preference.

### Trade-offs

* The generated token block is a checked-in artifact; token changes require
  running the generator and including its output.
* The public entry point deliberately omits auth-page and CRM-specific
  components. Those internal surfaces remain owned by their current domains.

## Compatibility

This decision preserves existing CSS custom-property names and values,
Vuetify theme names, the profile preference controls, and Core/extension API
contracts. Saved theme preferences affect only the admin shell; public routes
retain the pre-admin Vuetify theme baseline. ADR-0008 remains the historical
record of choosing Vuetify and removing Tailwind; this ADR only clarifies the
token, theme and import contracts built on that choice.
