# Frontend Architecture

## Introduction

Pixely Platform's administration interface is a Vue 3 single-page application, served by Laravel and built with Vite.

The frontend follows a **domain-driven structure**: each Core module or backend extension owns a complete, self-contained frontend slice, colocated with its backend code. There is no central `resources/js/views` or `resources/js/services` holding every domain's code — each domain is a single folder containing everything about it, backend and frontend alike.

---

# Technology Stack

* Vue 3 (Composition API, `<script setup>`)
* TypeScript
* Vue Router 5 (history mode)
* Pinia 4 (state management)
* Vuetify 4 (component library and theme system)
* Vite 8 (build tool and dev server)
* Storybook 8 (isolated Vue component development and documentation)

Tailwind was removed in favour of Vuetify to avoid running two competing
design systems in parallel (see ADR-0008). Storybook is configured in
`.storybook/`; its stories cover selected shared and extension components.

---

# Directory Structure

## Domain folders (Core modules and extensions)

Every domain — whether a Core module (`Auth`, `Users`, `Roles`, `Settings`) or a backend extension (`Gallery`) — follows the identical internal structure, under its own PHP module root:

```text
app/Core/<Module>/resources/js/
app/Extensions/<Extension>/resources/js/
├── components/    # Domain-specific components (not shared across domains)
├── composables/   # Reactive helpers specific to this domain
├── docs/           # Domain-specific developer notes, not covered elsewhere
├── entities/       # Domain entity classes/factories, if richer than a plain type
├── enums/          # Domain enums (string/int unions with meaning)
├── models/         # Domain data shapes returned by the API
├── store/          # Pinia store(s) for this domain
├── styles/         # .scss files; imported by views/components, never inline
├── tests/          # Vitest unit tests for this domain
├── types/           # Domain-specific TypeScript types not tied to a Pinia store
├── utils/           # Pure helper functions specific to this domain
└── views/           # Route-level page components
```

Not every domain populates every subfolder — a domain only creates the folders it actually needs (e.g. `Auth` currently has no `enums/` or `utils/`).

## Cross-domain code (`resources/js/shared/`)

```text
resources/js/
├── app.ts            # Application entry point
├── App.vue            # Root component (delegates to the router)
├── router/             # Core route table and extension route registry helper
├── design-system/      # Shared tokens and reusable Pixely components
└── shared/
    ├── components/     # Generic, reusable UI (AdminNav, ConfirmDialog, NotifySnackbar)
    ├── composables/    # Generic composables (useApi)
    ├── layouts/        # Structural page shells (AdminLayout)
    ├── services/       # apiClient (the only HTTP client, used by every domain's store)
    ├── types/          # Shared JSON:API types (document, resource, error, pagination)
    └── views/          # Cross-domain pages that don't belong to one domain (DashboardView)
```

`shared/` holds only genuinely cross-domain code. A component, composable, or util used by a single domain lives in that domain's folder — it only moves to `shared/` once a second domain needs it.

---

# Import Aliases

Vite and TypeScript are configured with one alias per domain, so imports stay readable regardless of the physical distance between `resources/js/` and `app/Core/*/resources/js/`:

```ts
import AdminNav from '@shared/components/AdminNav.vue'
import { useAuthStore } from '@core/auth/store/auth.store'
import { useRolesStore } from '@core/roles/store/roles.store'
import { useGalleryStore } from '@extensions/gallery/store/gallery.store'
```

| Alias | Resolves to |
| --- | --- |
| `@design-system` | `resources/js/design-system` |
| `@shared` | `resources/js/shared` |
| `@core/auth` | `app/Core/Auth/resources/js` |
| `@core/users` | `app/Core/Users/resources/js` |
| `@core/roles` | `app/Core/Roles/resources/js` |
| `@core/settings` | `app/Core/Settings/resources/js` |
| `@core/websites` | `app/Core/Websites/Resources/js` |
| `@core/extensions` | `app/Core/Extensions/resources/js` |
| `@extensions/gallery` | `app/Extensions/Gallery/resources/js` |
| `@extensions/tuleap` | `app/Extensions/Tuleap/resources/js` |
| `@extensions/translations` | `app/Extensions/Translations/resources/js` |
| `@extensions/files` | `app/Extensions/Files/resources/js` |
| `@extensions/cinema-movie` | `app/Extensions/CinemaMovie/resources/js` |
| `@extensions/music` | `app/Extensions/Music/resources/js` |
| `@extensions/lyrics` | `app/Extensions/Lyrics/resources/js` |
**Every new Core module or extension must add its own alias** in both `vite.config.js` (`resolve.alias`) and `tsconfig.json` (`compilerOptions.paths`) as part of its first frontend commit.

---

# Entry Point

`app.ts` is a single Vite entry point shared by the administration SPA
(`/admin`, `/login`) and the Swagger UI documentation page (`/docs/api`, which
reuses the same bundle to expose `SwaggerUIBundle` globally). It installs
Pinia, the router, Vuetify and i18n, then conditionally mounts the Vue app only
when a `#app` element exists on the page:

```ts
const appElement = document.getElementById('app')

if (appElement) {
  createApp(App)
    .use(createPinia())
    .use(router)
    .use(vuetify)
    .use(i18nPlugin)
    .mount(appElement)
}
```

---

# Routing

Core owns the application router and declares the authentication, admin, and
public route table in `resources/js/router/index.ts`. It currently includes
Core routes plus the Core route shell. Extension route modules are kept in
their own `resources/js/routes.ts` files and registered dynamically.

`resources/js/router/extensionRouteRegistry.ts` contains a static loader
allowlist and a tested route synchronization helper. The helper is called by
the live router guard. Before
a direct `/admin/...` extension URL is resolved, the router loads the
permission-filtered `/api/v1/extensions/navigation` payload and synchronizes
only extension IDs present in that payload. API data never provides executable
import paths: only the static allowlist may load an extension route module.

The `/admin` parent is named `admin.layout`, stale/disabled/not-visible routes
are removed, loader failures are reported, and Core routes remain registered.
Server APIs and route `meta.requiresPermission` remain authorization boundaries;
navigation and route metadata are not authorization substitutes.

```text
/login                 → LoginView (@core/auth)             (public)
/admin                 → AdminLayout (@shared)              (requires authentication)
  ├── ''               → DashboardView (@shared)
  ├── 'users'           → UsersView (@core/users)
  ├── 'roles'           → RolesView (@core/roles)
  └── extension routes → static allowlist + server-filtered navigation
```

A global navigation guard (`router.beforeEach`) checks the current session
via the Auth Pinia store before entering protected routes. Client-side route
metadata improves navigation UX but does not replace server-side
authentication or authorization.

## Admin Shell Navigation

`AdminLayout` remains the admin shell orchestrator. It composes Vuetify's
navigation drawer, app bar and main content area; shell-specific visual rules
live in `resources/js/shared/styles/admin-shell.scss` and consume the P4
semantic theme aliases and Design System CSS tokens. The drawer is permanent
and can collapse to a rail on desktop; its rail preference is stored locally.
On mobile it is temporary and closes after route navigation. The shared `AdminNav`
continues to render the existing visibility-filtered navigation registry and
provides the drawer's brand lockup.

The app bar provides route-derived breadcrumbs, the global command palette,
theme and locale controls, and the user profile/logout menu. The main content
uses a shared maximum width and token-based responsive gutters. `AdminLayout`
continues to apply the user's Vuetify density preference to the shell and
descendant screens. These layout rules do not change navigation, route
registration, authorization, or extension integration contracts.

Breadcrumbs derive from visible navigation. Ctrl+K or Cmd+K and the header
Search affordance open the accessible command palette. The palette keeps leaves
from permission-filtered, enabled navigation as a separate group and adds
debounced, API-backed resource results grouped by domain. Resource destinations
are restricted to same-origin `/admin` paths. Its keyboard behavior and loading,
empty and error states remain part of the shell contract. The API contract,
provider authoring guidance, searchable inventory, security boundaries and
regression-test locations are documented in
[Global Administration Search](../development/admin-search.md).
Navigation groups are not destinations or commands. Pages outside the sidebar,
such as My Profile, use a safe current-page breadcrumb fallback rather than
inventing an unsafe group link.

A notification inbox and site switcher are deferred.
This installation is single-site, so no site selector is part of the shell.
Runtime extension entries are visible in the Admin drawer and command palette only
when their `extensionId` is present in the static bundled-route allowlist. Core
navigation entries without an `extensionId` keep their existing permission and
surface filtering and are not affected by this route-bundling restriction.

---

# State Management (Pinia)

Each domain owns one (or more) Pinia store(s) under its `store/` folder. A store is the domain's single source of truth: it holds the domain's reactive state (fetched records, pagination metadata) and exposes actions that call `apiClient` directly — there is no separate "service" layer between the store and the HTTP client.

```ts
export const useGalleryStore = defineStore('gallery', {
  state: (): GalleryState => ({ photos: [], meta: null }),
  actions: {
    async fetchPhotos(page = 1, perPage = 20) {
      const result = await apiClient.getCollection<Omit<Photo, 'id'>>('/photos', {
        'page[number]': page,
        'page[size]': perPage,
      })
      this.photos = result.resources
      this.meta = result.meta ?? null
    },
    // uploadPhoto, deletePhoto, ...
  },
})
```

Views call store actions directly, typically wrapped in `useApi` for loading/error state:

```ts
const galleryStore = useGalleryStore()
const { loading, error, execute: fetchPhotos } = useApi(galleryStore.fetchPhotos)
```

Cross-domain reads (e.g. `UsersView` assigning a role needs the list of roles) import the other domain's store directly via its alias — `import { useRolesStore } from '@core/roles/store/roles.store'` — rather than duplicating data fetching.

---

# API Access Layer (`shared/services/apiClient.ts`)

The single centralized HTTP client, used by every domain's Pinia store. Responsibilities:

* prefixes all requests with `/api/v1`;
* always sends `credentials: 'include'` (required for the Sanctum session cookie);
* attaches the `X-XSRF-TOKEN` header from the `XSRF-TOKEN` cookie on every request;
* serializes JSON bodies, and passes `FormData` through untouched (for file uploads);
* normalizes every non-2xx response into a thrown `ApiClientError` (status, code, title, detail, source), built from the API's `{ errors: JsonApiError[] }` JSON:API document;
* exposes `fetchCsrfCookie()` to prime the Sanctum CSRF cookie before login.

Shared types (`shared/types/api.ts`) mirror the backend's strict JSON:API document contract exactly (`JsonApiDocument`, `JsonApiResource`, `JsonApiError`, `JsonApiCollectionResult`, `PaginationMeta`) and are JSON:API compliant.

---

# Composables (`shared/composables/useApi.ts`)

A generic composable that wraps any async function (typically a Pinia store action) and exposes `data`, `loading`, `error`, and an `execute(...)` function. Used by every view calling a store action, so loading/error handling is never duplicated in component logic.

```ts
const { data, loading, error, execute } = useApi(usersStore.fetchUsers)
onMounted(() => execute(1, 20))
```

---

# UI Components and Design System

Vuetify is the primary component library. Selected reusable Pixely composites
and their stories live under `resources/js/design-system/`; this does not
replace Vuetify with a parallel component library.

The semantic light and dark palettes are maintained in
`resources/js/design-system/tokens/design-tokens.ts`. The Vuetify instance in
`resources/js/shared/plugins/vuetify.ts` consumes those values for its
`pixelyLight` and `pixelyDark` themes. The global SCSS foundation in
`resources/js/shared/styles/design-system.scss` supplies spacing/shape/
elevation tokens and theme-aware admin aliases. Inter is bundled locally
through `@fontsource/inter` and preferred by the font stack.
Prefer Vuetify semantic colors and utilities or these shared tokens over
hard-coded palette values. The administration shell retains system, light and
dark user preferences; the public website has a separate theme foundation.

# UX Conventions

To keep every admin screen consistent, a small set of shared UX primitives is used everywhere rather than each domain inventing its own pattern.

## Page structure

```text
[Page title]                          [+ Primary action button]
[v-card: domain's list/table]
```

One primary action button per page, top-right of the title. No form ever sits permanently above a list.

## Create / edit → dialog, never inline

Clicking the primary action ("New X") or a row's edit icon opens a `v-dialog` containing the form. The form only exists inside the dialog. On success: close the dialog, refresh the list, show a success toast.

## Delete → shared confirm dialog, never `window.confirm()`

`shared/composables/useConfirmDialog.ts` exposes a single, app-wide confirmation dialog (`shared/components/ConfirmDialog.vue`, mounted once in `App.vue`). Any view calls:

```ts
const confirmed = await confirm({
  title: 'Delete role',
  message: `Delete role "${role.name}"? This cannot be undone.`,
  confirmText: 'Delete',
})

if (!confirmed) return
```

`window.confirm()` must never be used anywhere in the codebase.

## Feedback → toast, except form validation errors

`shared/composables/useNotify.ts` exposes a single, app-wide toast (`shared/components/NotifySnackbar.vue`, mounted once in `App.vue`):

```ts
notify.success('User created.')
notify.error('Something went wrong.')
```

Action outcomes (create/update/delete success or failure) use a toast. **Exception**: form validation errors (e.g. "email already taken") stay inline in the dialog, near the field, as a `v-alert` — the user needs to see the error while still looking at the form they're correcting, not in a corner toast.

## Row actions → consistent icons, consistent colours

| Action | Icon           | Colour             |
| ------- | --------------- | -------------------- |
| Edit     | `mdi-pencil`      | default (no colour) |
| Delete    | `mdi-delete`       | `error`               |
| View/details | `mdi-eye`      | default (no colour) |

Primary actions (save, create) use `color="primary"`. Secondary actions (cancel, refresh) use `variant="text"` or `variant="tonal"` with no colour. Destructive actions use `color="error"`, never `primary`.

## Empty / loading / error states

* Loading: `:loading` on `v-data-table`.
* Empty: a `#no-data` slot with a clear message ("No {objects} yet. Create one to get started.") instead of a silently blank table.
* Load error: a `v-alert` at the top of the card, not a full-page block.

## Form validation

Required/simple rules (required, email format, min length) are enforced client-side via Vuetify's `:rules` on each field. Server-side rules that can't be known client-side (e.g. uniqueness) surface as an inline `v-alert` in the dialog after submission.

## Density and dialog sizing

* Form fields: `density="compact"` (implicit Vuetify default used across the admin).
* Dialogs: `max-width` sized to the form's actual field count — around 480px for a simple form, up to ~600-900px for forms with several grouped fields.

## Adopted so far

Users, Roles, and Gallery follow every convention above. Settings has no list/delete flow yet, so `ConfirmDialog`/row-action icons don't currently apply there — apply them if/when Settings gains a list-based sub-section (e.g. per-locale settings).

## Theme

`resources/js/shared/plugins/vuetify.ts` defines two themes, `pixelyLight` and `pixelyDark`, registered with `createVuetify()`. Icons use Material Design Icons (`@mdi/font`), imported once in `app.ts`.

```ts
export const vuetify = createVuetify({
  theme: {
    defaultTheme: 'pixelyLight',
    themes: { pixelyLight, pixelyDark },
  },
  defaults: {
    VBtn: { rounded: 'lg' },
    VCard: { rounded: 'lg', elevation: 1 },
  },
})
```

Global component defaults (e.g. button/card rounding) are set once in the `defaults` block rather than repeated as props across every usage.

## Component mapping

The previous hand-built components have been fully replaced:

| Previous (removed)   | Vuetify equivalent                          |
| ---------------------- | --------------------------------------------- |
| `BaseButton`             | `v-btn`                                        |
| `BaseCard`               | `v-card`                                       |
| `BaseTable` + `BasePagination` | `v-data-table` (+ `v-pagination` when paging is server-driven, since `v-data-table` itself only paginates client-side data) |
| `BaseFileInput`          | `v-file-input`                                 |
| Layout shell             | `v-app` / `v-app-bar` / `v-navigation-drawer` / `v-main` |

`AdminNav.vue` is a thin custom navigation wrapper; selected reusable UI
patterns are also provided by the Pixely Design System. Domain views should
prefer Vuetify and those shared components over one-off controls.

## Styling

Per-domain `.scss` files (introduced during the earlier domain restructure) have been removed everywhere a Vuetify component fully replaced the custom markup — Vuetify's theme covers colours/spacing, so component-level `.scss` is now the exception, only added for layout tweaks Vuetify doesn't cover out of the box (e.g. `class="d-flex ga-4"` utility classes are preferred first).            |

---

# Styling (SCSS)

Component styling lives in `.scss` files under each domain's `styles/` folder, imported from the view or component that needs it:

```ts
import '../styles/gallery.scss'
```

A `.vue` file contains markup and logic only — no `<style>` block. This keeps styling reviewable and toolable independently of component logic, and is a deliberate departure from the scoped-CSS-in-SFC approach used earlier in the project.

---

# Testing

Vitest is configured to discover tests both in `resources/js/shared/` and in every domain's `tests/` folder:

```js
test: {
  environment: 'happy-dom',
  globals: true,
  include: [
    'resources/js/**/*.test.ts',
    'app/**/resources/js/**/*.test.ts',
  ],
}
```

Current frontend tests cover shared API helpers, navigation visibility, and
the extension route-registry helper. Continue adding focused tests for
behavior changes, including error and permission cases; do not treat the
presence of registry-helper tests as evidence that the helper is wired into
the live router.

---

# Design Principles

## One folder, one domain

Everything needed to understand or modify a domain's frontend behaviour lives under that domain's own root — no jumping between a central `views/`, a central `services/`, and a central `types/` to piece together how one feature works.

## No business logic in `shared/` components

Domain rules live in a domain's store or view, never in `shared/components/`.

## Store as the single source of truth per domain

A domain's Pinia store is the only place that calls `apiClient` for that domain's data. Views never call `apiClient` directly.

## Typed by default

Every API interaction is typed end-to-end, from the store action's return type down to the `TableColumn`/props consuming it.

---

# Future Improvements

* Store and view test coverage per domain.
* JSON:API migration for `shared/types/api.ts` and `shared/services/apiClient.ts`.
* Route-level code splitting.
* A generator/template for scaffolding a new domain's folder structure automatically (mirrors the Extension SDK's planned "Extension generator").
