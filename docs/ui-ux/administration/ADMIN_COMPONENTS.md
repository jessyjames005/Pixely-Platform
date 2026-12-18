# Pixely Platform Administration Shared Components Specification

This specification defines the target shared component library for the Pixely Platform administration interface, built on Vuetify 4 primitives and governed by centralized design tokens.

---

## 1. PixelyCard

### Responsibility
Base container component for administrative content, widgets, and form sections. Encapsulates the signature top gradient accent, surface background, border styling, and internal padding.

### Props
- `title` (String, optional): Card title text rendered in the header.
- `subtitle` (String, optional): Subtitle text below the title.
- `flat` (Boolean, default: `false`): Removes elevation and border shadows.
- `accent` (String, default: `'none'`): Accent style (`'none'`, `'gradient'`, `'primary'`, `'extension'`).
- `loading` (Boolean, default: `false`): Displays a linear progress loader at the top of the card.

### Slots
- `default`: Main card body content.
- `header`: Custom header content overriding title/subtitle props.
- `actions`: Footer action buttons and controls.

### Events
- None (container component).

### Variants
- **Default:** Clean surface with standard border and elevation-1.
- **Gradient Accent:** Includes top 3px gradient highlight (`--px-card-accent-gradient`).
- **Interactive:** Hover elevation lift and border highlight.

### Accessibility Requirements
- Renders as `<section>` or `<article>` with `aria-labelledby` pointing to the card title ID when a title prop is supplied.

### Usage Example
```vue
<PixelyCard title="User Overview" subtitle="Manage account details and roles" accent="gradient">
  <p>User profile information goes here...</p>
  <template #actions>
    <v-btn color="primary" variant="flat">Save Changes</v-btn>
  </template>
</PixelyCard>
```

### Testing Requirements
- Unit tests verifying prop rendering (`title`, `subtitle`, `loading`).
- Snapshot tests for light and dark theme variants.
- CSS class / token check for gradient accent positioning.

---

## 2. PixelyStatCard

### Responsibility
Displays key performance indicators (KPIs), metrics, and counts with optional trend indicators (percentage change, directional arrow) and sparkline charts.

### Props
- `title` (String, required): Metric label (e.g., "Active Users", "Storage Used").
- `value` (String | Number, required): Main numerical value.
- `icon` (String, optional): Vuetify icon identifier.
- `trend` (Number, optional): Positive or negative percentage change.
- `trendDirection` (String, default: `'up'`): `'up'` or `'down'`.
- `description` (String, optional): Contextual timeframe or subtext.

### Slots
- `icon`: Custom icon markup.
- `append`: Right-side action or sparkline slot.

### Events
- `click`: Emitted when the user clicks the stat card.

### Variants
- **Standard:** Clean metric display on surface background.
- **Highlighted:** Accent border or tinted background for primary metrics.

### Accessibility Requirements
- Semantic heading structure (`role="region"` with descriptive `aria-label`).
- Trend indicators include `aria-live="polite"` and screen-reader text (`"Increased by 12%"`).

### Usage Example
```vue
<PixelyStatCard
  title="Active Sessions"
  value="1,482"
  icon="mdi-account-group"
  :trend="8.4"
  trend-direction="up"
  description="vs last week"
/>
```

### Testing Requirements
- Test correct formatting of numeric values and trend signs.
- Verify click event emission.
- Accessibility audit of screen-reader announcement text.

---

## 3. PixelyPageHeader

### Responsibility
Standardized top-level page header providing page titles, contextual breadcrumb navigation, status badges, and primary action buttons.

### Props
- `title` (String, required): Main page title.
- `subtitle` (String, optional): Brief explanatory description.
- `breadcrumbs` (Array<{ title: string, to?: string }>, optional): Navigation breadcrumb trail.
- `badge` (String, optional): Status or version badge text.

### Slots
- `actions`: Right-aligned action buttons and toolbar controls.
- `bottom`: Extended banner or filter slot below the title.

### Events
- None.

### Variants
- **Standard:** Title, subtitle, and breadcrumbs.
- **With Actions:** Includes primary/secondary buttons in the actions slot.

### Accessibility Requirements
- Renders primary `<h1>` for the page title.
- Breadcrumbs wrapped in `<nav aria-label="breadcrumb">`.

### Usage Example
```vue
<PixelyPageHeader
  title="User Management"
  subtitle="Create, edit, and assign roles to platform users"
  :breadcrumbs="[{ title: 'Dashboard', to: '/admin' }, { title: 'Users' }]"
>
  <template #actions>
    <v-btn color="primary" prepend-icon="mdi-plus">Add User</v-btn>
  </template>
</PixelyPageHeader>
```

### Testing Requirements
- Verify breadcrumb link routing.
- Check responsive stacking on mobile viewports (<600px).

---

## 4. PixelyPageToolbar

### Responsibility
Provides standardized search input, filter dropdowns, bulk-action buttons, and view toggle controls above data tables and lists.

### Props
- `modelValue` (String): Search input binding (v-model).
- `searchPlaceholder` (String, default: `'Search records...'`): Placeholder text.
- `filters` (Array<{ key: string, label: string, items: Array }>, optional): Filter configuration.
- `loading` (Boolean, default: `false`): Action progress indicator.

### Slots
- `filters`: Custom filter components.
- `bulk-actions`: Actions available when items are selected.
- `append`: Far-right controls (export, refresh, view mode).

### Events
- `update:modelValue`: Emitted on search input change.
- `filter-change`: Emitted when a filter selection changes.
- `refresh`: Emitted when refresh button is clicked.

### Variants
- **Default:** Search bar + filter dropdown + actions slot.
- **Compact:** Minimized padding for dense sub-views.

### Accessibility Requirements
- Search input explicitly labeled (`aria-label="Search records"`).
- Keyboard accessible filter menus and buttons.

### Usage Example
```vue
<PixelyPageToolbar
  v-model="searchQuery"
  search-placeholder="Search users by name or email..."
  @refresh="fetchUsers"
>
  <template #append>
    <v-btn icon="mdi-filter-variant" variant="text" />
  </template>
</PixelyPageToolbar>
```

### Testing Requirements
- Test debounce behavior on search input.
- Verify event propagation for filter changes and refreshes.

---

## 5. PixelyFormSection

### Responsibility
Structures complex administration forms into clear thematic blocks with headings, descriptions, and divider lines.

### Props
- `title` (String, required): Section heading.
- `description` (String, optional): Explanatory text detailing the form fields in this section.
- `collapsible` (Boolean, default: `false`): Allows collapsing the section content.

### Slots
- `default`: Form input controls (`v-text-field`, `v-switch`, etc.).
- `actions`: Section-specific action buttons.

### Events
- `update:collapsed`: Emitted when collapse state changes.

### Accessibility Requirements
- Section heading uses appropriate heading level (`<h2>` or `<h3>`) linked via `aria-describedby`.

### Usage Example
```vue
<PixelyFormSection title="Security Settings" description="Configure password complexity and two-factor authentication requirements.">
  <v-switch label="Require Two-Factor Authentication" v-model="form.require2fa" />
  <v-text-field label="Minimum Password Length" type="number" v-model="form.minPasswordLength" />
</PixelyFormSection>
```

### Testing Requirements
- Verify collapse/expand toggle mechanics.
- Form accessibility and label association check.

---

## 6. PixelyDataTable

### Responsibility
Unified data table wrapper enforcing consistent styling, pagination, sorting, row selection, loading skeletons, and empty state handling across all administration modules.

### Props
- `headers` (Array, required): Table column definitions.
- `items` (Array, required): Data records array.
- `loading` (Boolean, default: `false`): Loading state indicator.
- `itemsPerPage` (Number, default: `15`): Pagination limit.
- `selectable` (Boolean, default: `false`): Enables row checkboxes.
- `search` (String, optional): Global search filter.

### Slots
- `item.[column]` (scoped): Custom cell rendering per column.
- `no-data`: Custom empty state override.
- `bottom`: Custom pagination footer.

### Events
- `update:options`: Emitted on sort, pagination, or page change.
- `row-click`: Emitted when a table row is clicked.
- `selection-update`: Emitted when selected rows change.

### Variants
- **Default:** Standard bordered table with pagination.
- **Dense:** Compact row height for high-density audit logs and system tables.

### Accessibility Requirements
- Semantic `<table>`, `<thead>`, `<tbody>`, `<th>` markup with `scope="col"`.
- Keyboard navigation support for pagination and interactive cell elements.

### Usage Example
```vue
<PixelyDataTable
  :headers="userHeaders"
  :items="users"
  :loading="loadingUsers"
  selectable
  @row-click="handleRowClick"
>
  <template #item.status="{ item }">
    <PixelyStatusBadge :status="item.status" />
  </template>
</PixelyDataTable>
```

### Testing Requirements
- Verify sorting, pagination, and selection callbacks.
- Check empty state rendering when `items` array is empty.

---

## 7. PixelyEmptyState

### Responsibility
Displays polished placeholder illustrations, messaging, and action buttons when lists, search results, or tables contain no records.

### Props
- `icon` (String, default: `mdi-folder-open-outline`): Display icon.
- `title` (String, required): Empty state heading (e.g., "No users found").
- `description` (String, optional): Helpful explanatory guidance or next steps.
- `actionText` (String, optional): Label for call-to-action button.

### Slots
- `action`: Custom action button or slot overriding `actionText`.
- `illustration`: Custom SVG illustration.

### Events
- `action`: Emitted when action button is clicked.

### Accessibility Requirements
- Container marked with `role="status"` or `role="region"` with clear aria text.

### Usage Example
```vue
<PixelyEmptyState
  icon="mdi-account-search-outline"
  title="No users match your criteria"
  description="Try adjusting your search query or filter settings."
  action-text="Reset Filters"
  @action="resetFilters"
/>
```

### Testing Requirements
- Verify action event emission.
- Test visual appearance in both light and dark themes.

---

## 8. PixelyStatusBadge

### Responsibility
Consistent status indicator chip for entity states (e.g., active, pending, suspended, error, published, archived).

### Props
- `status` (String, required): Status key (`'active'`, `'pending'`, `'suspended'`, `'error'`, `'published'`, `'draft'`).
- `label` (String, optional): Custom display label (defaults to capitalized status).
- `dot` (Boolean, default: `true`): Displays a status indicator dot.

### Variants
- **Success:** Green tint for active/published states.
- **Warning:** Amber tint for pending/draft states.
- **Error:** Red tint for suspended/error states.
- **Info:** Blue tint for informational/processing states.

### Accessibility Requirements
- Screen reader announces status text clearly alongside visual badge.

### Usage Example
```vue
<PixelyStatusBadge status="active" label="Active" />
<PixelyStatusBadge status="pending" label="Pending Verification" />
```

### Testing Requirements
- Verify correct color token mapping per status value.
- Accessibility contrast check for light and dark themes.

---

## 9. PixelyConfirmDialog

### Responsibility
Standardized confirmation modal dialog for destructive actions (e.g., user deletion, extension uninstallation, setting reset) preventing accidental data loss.

### Props
- `modelValue` (Boolean, required): Dialog open/closed binding (v-model).
- `title` (String, required): Confirmation title (e.g., "Delete User Account?").
- `message` (String, required): Detailed warning message explaining consequences.
- `confirmText` (String, default: `'Confirm'`): Confirmation button text.
- `confirmColor` (String, default: `'error'`): Confirmation button color.
- `loading` (Boolean, default: `false`): Async action progress indicator.

### Slots
- `default`: Additional custom warning content or input challenge.

### Events
- `update:modelValue`: Emitted when dialog closes.
- `confirm`: Emitted when user clicks the confirmation button.
- `cancel`: Emitted when user cancels.

### Accessibility Requirements
- Focus trapped within modal dialog (`role="dialog"`, `aria-modal="true"`).
- Esc key triggers cancel; Enter key triggers confirm (when appropriate).

### Usage Example
```vue
<PixelyConfirmDialog
  v-model="showDeleteDialog"
  title="Delete User"
  message="Are you sure you want to delete Jane Doe? This action cannot be undone."
  confirm-text="Delete Account"
  confirm-color="error"
  :loading="deleting"
  @confirm="executeDelete"
/>
```

### Testing Requirements
- Verify focus trap and keyboard navigation (Esc/Enter).
- Test confirmation and cancel event emission.
