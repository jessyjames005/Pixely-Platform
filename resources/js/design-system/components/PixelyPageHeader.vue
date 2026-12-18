<script setup lang="ts">
import type { PixelyPageHeaderProps } from './props'

withDefaults(
  defineProps<PixelyPageHeaderProps>(),
  {
    title: 'Page title',
    subtitle: 'Manage your platform resources',
    icon: 'mdi-view-dashboard',
    actionLabel: 'Add',
    showAction: true,
  },
)

const emit = defineEmits<{ action: [] }>()
</script>

<template>
  <div class="pixely-page-header mb-6">
    <nav v-if="breadcrumbs && breadcrumbs.length > 0" aria-label="breadcrumb" class="mb-2">
      <v-breadcrumbs :items="breadcrumbs" class="pa-0 text-caption">
        <template #divider>
          <v-icon icon="mdi-chevron-right" size="small" />
        </template>
      </v-breadcrumbs>
    </nav>

    <div class="d-flex align-center justify-space-between flex-wrap ga-3">
      <div class="d-flex align-center ga-3">
        <v-avatar
          rounded="lg"
          size="48"
          :style="{ backgroundColor: 'rgb(var(--v-theme-primary-light))' }"
        >
          <v-icon
            :icon="icon"
            color="primary"
          />
        </v-avatar>
        <div>
          <h1 class="text-h5 font-weight-bold mb-1">
            {{ title }}
          </h1>
          <p class="text-body-2 text-medium-emphasis mb-0">
            {{ subtitle }}
          </p>
        </div>
      </div>

      <div
        v-if="showAction || $slots.actions"
        class="d-flex ga-2"
      >
        <slot name="actions">
          <v-btn
            color="primary"
            prepend-icon="mdi-plus"
            @click="emit('action')"
          >
            {{ actionLabel }}
          </v-btn>
        </slot>
      </div>
    </div>
  </div>
</template>
