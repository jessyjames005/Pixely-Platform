<script setup lang="ts">
import { ref } from 'vue'
import { useVisibleNav } from '@shared/navigation/useVisibleNav'
import SidebarItem from './SidebarItem.vue'

const props = defineProps<{ rail: boolean }>()
const { visibleItems } = useVisibleNav()

const openGroup = ref<string | null>(null)

function handleToggle(item: string): void {
  openGroup.value = openGroup.value === item ? null : item
}
</script>

<template>
  <!-- Keep a stable brand anchor in both the expanded drawer and rail. -->
  <div
    class="admin-nav-brand"
    :class="{ 'admin-nav-brand--rail': props.rail }"
  >
    <v-avatar
      class="admin-nav-brand__mark"
      rounded="lg"
      size="40"
    >
      <v-icon
        icon="mdi-view-dashboard-outline"
        size="22"
        aria-hidden="true"
      />
    </v-avatar>
    <div
      v-if="!props.rail"
      class="admin-nav-brand__copy"
    >
      <span class="admin-nav-brand__name">Pixely</span>
      <span class="admin-nav-brand__caption">Platform</span>
    </div>
  </div>
  <v-divider />
  <v-list nav>
    <sidebar-item
      v-for="item in visibleItems"
      :key="item.to"
      :item="item"
      :rail="props.rail"
      :open="props.rail ? false : openGroup === item.to"
      :on-toggle="props.rail ? undefined : () => handleToggle(item.to)"
    />
  </v-list>
</template>
