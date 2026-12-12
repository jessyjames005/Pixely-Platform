<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import PixelyEmptyStateCentered from './PixelyEmptyStateCentered.vue'

const props = withDefaults(
  defineProps<{
    title?: string
    subtitle?: string
    items?: Array<Record<string, unknown>>
    columns?: Array<{ title: string; key: string; align?: 'start' | 'center' | 'end'; sortable?: boolean }> | string[]
    emptyMessage?: string
    loading?: boolean
    showSelect?: boolean
    itemKey?: string
  }>(),
  {
    title: 'Data Records',
    subtitle: '',
    emptyMessage: 'No records found.',
    items: () => [],
    columns: () => [],
    loading: false,
    showSelect: false,
    itemKey: 'id',
  },
)

const emit = defineEmits<{
  'update:selected': [value: Array<unknown>]
}>()

const selected = ref<Array<unknown>>([])

watch(selected, (newVal) => {
  emit('update:selected', newVal)
})

const localItems = computed(() => props.items ?? [])

const headers = computed(() => {
  if (!props.columns || props.columns.length === 0) return []
  if (typeof props.columns[0] === 'string') {
    return (props.columns as string[]).map((col) => ({
      title: col.charAt(0).toUpperCase() + col.slice(1),
      key: col,
      align: 'start' as const,
      sortable: true,
    }))
  }
  return props.columns as Array<{ title: string; key: string; align?: 'start' | 'center' | 'end'; sortable?: boolean }>
})
</script>

<template>
  <v-card
    class="pixely-data-table-card d-flex flex-column pa-0"
    elevation="0"
    border
  >
    <v-card-title
      v-if="title"
      class="d-flex align-center justify-space-between px-6 py-4 border-b bg-surface"
    >
      <div class="d-flex align-center ga-3">
        <span class="text-subtitle-1 font-weight-bold">{{ title }}</span>
        <span
          v-if="subtitle"
          class="text-caption text-medium-emphasis"
        >
          {{ subtitle }}
        </span>
      </div>
      <slot name="actions" />
    </v-card-title>

    <slot name="top" />

    <div
      v-if="!loading && localItems.length === 0"
      class="pa-8 text-center"
    >
      <PixelyEmptyStateCentered
        :title="emptyMessage"
        icon="mdi-inbox-outline"
      />
    </div>

    <v-data-table
      v-else
      v-model="selected"
      :headers="headers"
      :items="localItems"
      :item-value="itemKey"
      :show-select="showSelect"
      :loading="loading"
      class="pixely-data-table elevation-0"
      hover
      density="comfortable"
      hide-default-footer
    >
      <!-- Forward all dynamic item slots -->
      <template
        v-for="(_, slotName) in $slots"
        #[slotName]="slotProps"
      >
        <slot
          :name="slotName"
          v-bind="slotProps ?? {}"
        />
      </template>

      <!-- Default Actions Slot if none provided -->
      <template #[`item.actions`]="slotProps">
        <slot
          name="actions"
          v-bind="slotProps"
        >
          <div class="d-flex align-center ga-1">
            <v-btn
              icon="mdi-pencil"
              variant="text"
              size="small"
              color="primary"
              :title="$t('core.ui_design.msg.edit_record', 'Edit record')"
            />
            <v-btn
              icon="mdi-delete"
              variant="text"
              size="small"
              color="error"
              :title="$t('core.ui_design.msg.delete_record', 'Delete record')"
            />
          </div>
        </slot>
      </template>
    </v-data-table>

    <slot name="bottom" />
  </v-card>
</template>

<style scoped>
.pixely-data-table-card {
  border-radius: var(--px-radius-lg, 16px);
  background-color: rgb(var(--v-theme-surface));
  overflow: hidden;
}

.pixely-data-table :deep(.v-data-table-header__content) {
  font-weight: 600;
  text-transform: uppercase;
  font-size: 0.75rem;
  letter-spacing: 0.05em;
  color: rgb(var(--v-theme-on-surface-variant));
}

.pixely-data-table :deep(tr:hover) {
  background-color: color-mix(in srgb, rgb(var(--v-theme-primary)) 4%, transparent) !important;
}

.pixely-data-table :deep(th) {
  background-color: rgb(var(--v-theme-surface-light, var(--v-theme-surface)));
  border-bottom: 1px solid rgba(var(--v-border-color), var(--v-border-opacity)) !important;
}

.pixely-data-table :deep(td) {
  border-bottom: 1px solid rgba(var(--v-border-color), var(--v-border-opacity)) !important;
  padding-block: 12px !important;
}
</style>
