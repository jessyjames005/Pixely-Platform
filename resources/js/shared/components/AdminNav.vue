<script setup lang="ts">
/**
 * AdminNav component.
 * Renders the administration navigation drawer brand and navigation items.
 * Adheres to P13 Administration branding rules (wordmark only, theme-aware navy/white variants, standalone symbol on rail).
 */
import { ref } from 'vue'
import { useVisibleNav } from '@shared/navigation/useVisibleNav'
import SidebarItem from './SidebarItem.vue'
import PixelyWordmark from '@design-system/components/PixelyWordmark.vue'
import PixelySymbol from '@design-system/components/PixelySymbol.vue'

const props = defineProps<{ rail: boolean }>()
const { visibleItems } = useVisibleNav()

const openGroup = ref<string | null>(null)

function handleToggle(item: string): void {
  openGroup.value = openGroup.value === item ? null : item
}
</script>

<template>
  <!-- Keep a stable brand anchor in both the expanded drawer and rail adhering to P13 rules. -->
  <div
    class="admin-nav-brand"
    :class="{ 'admin-nav-brand--rail': props.rail }"
  >
    <div
      v-if="props.rail"
      class="admin-nav-brand__symbol-container"
    >
      <PixelySymbol
        variant="color"
        size="32"
        alt="Pixely P Symbol"
      />
    </div>
    <div
      v-else
      class="admin-nav-brand__copy"
    >
      <PixelyWordmark
        variant="auto"
        size="22px"
        alt="Pixely"
      />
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
