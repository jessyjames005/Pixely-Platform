# Pixely Platform Responsive Design Guidelines

## Breakpoints

Pixely Platform follows Vuetify's responsive layout breakpoints:

| Breakpoint | Screen Width | Description |
| --- | --- | --- |
| `xs` | `< 600px` | Small screens / mobile devices |
| `sm` / `md` | `601px – 960px` | Tablets and medium viewports |
| `lg` and above | `> 960px` | Desktops and large viewports |

## Best Practices

- Prefer Vuetify's `useDisplay()` composable and grid components (`v-container`, `v-row`, `v-col`) over hardcoded media queries.
- Ensure layout gutters (`--px-layout-gutter`) adapt cleanly across viewports.
- Validate component rendering across desktop (`1440 × 900`), tablet (`768 × 1024`), and mobile (`390 × 844`) via Playwright visual regression tests.
