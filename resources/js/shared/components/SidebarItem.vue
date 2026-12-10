<script setup lang="ts">
import { ref, computed } from 'vue'
import { useRoute } from 'vue-router'
import { navLabel, navBadge } from '@shared/navigation/types'
import type { NavItem } from '@shared/navigation/types'

interface Props {
  item: NavItem
  depth?: number
  rail?: boolean
  open?: boolean
  onToggle?: () => void
}

const props = withDefaults(defineProps<Props>(), {
  depth: 0,
  rail: false,
  open: undefined,
  onToggle: undefined,
})

const route = useRoute()
const localOpen = ref(false)

const isOpen = computed(() => props.open ?? localOpen.value)
const isGroup = computed(() => Array.isArray(props.item.children) && props.item.children.length > 0)

const isActive = computed(() => {
  if (isGroup.value && props.item.children) {
    return props.item.children.some((child) => child.to === route.path)
  }
  return props.item.to === route.path
})

function toggle(): void {
  if (props.onToggle) {
    props.onToggle()
  } else {
    localOpen.value = !localOpen.value
  }
}

function itemClasses(): Record<string, unknown> {
  return {
    'sidebar-item': true,
    active: isActive.value,
    'py-1': true,
  }
}

function childClasses(): Record<string, unknown> {
  return {
    'sidebar-child': true,
    active: props.item.to === route.path,
  }
}
</script>

<template>
  <!-- Group header: flyout on hover when collapsed, inline toggle when expanded -->
  <template v-if="isGroup">
    <v-menu
      v-if="props.rail"
      location="end"
      :offset="8"
      open-on-hover
      transition="scale-transition"
    >
      <template #activator="{ props: menuProps }">
        <v-list-item
          v-bind="menuProps"
          :class="itemClasses()"
          :prepend-icon="item.icon"
          :title="navLabel(item)"
        >
          <template #append>
            <v-chip
              v-if="navBadge(item) !== undefined"
              size="x-small"
              variant="flat"
              color="primary"
              class="mr-2 font-weight-bold"
            >
              {{ navBadge(item) }}
            </v-chip>
            <v-icon
              icon="mdi-chevron-right"
              size="18"
            />
          </template>
        </v-list-item>
      </template>

      <v-list
        density="compact"
        class="sidebar-flyout"
      >
        <sidebar-item
          v-for="child in item.children!"
          :key="child.to"
          :item="child"
          :depth="depth + 1"
          :rail="false"
        />
      </v-list>
    </v-menu>

    <div
      v-else
      class="sidebar-group"
    >
      <v-list-item
        :class="itemClasses()"
        :prepend-icon="item.icon"
        :title="navLabel(item)"
        tabindex="0"
        role="button"
        :aria-expanded="String(isOpen)"
        @click="toggle"
        @keydown.enter.prevent="toggle"
        @keydown.space.prevent="toggle"
      >
        <template #append>
          <v-chip
            v-if="navBadge(item) !== undefined"
            size="x-small"
            variant="flat"
            color="primary"
            class="mr-2 font-weight-bold"
          >
            {{ navBadge(item) }}
          </v-chip>
          <v-icon
            :icon="isOpen ? 'mdi-chevron-down' : 'mdi-chevron-right'"
            size="18"
          />
        </template>
      </v-list-item>

      <v-list
        v-if="isOpen"
        density="compact"
        class="sidebar-children"
      >
        <sidebar-item
          v-for="child in item.children!"
          :key="child.to"
          :item="child"
          :depth="depth + 1"
          :rail="false"
        />
      </v-list>
    </div>
  </template>

  <!-- Leaf -->
  <v-list-item
    v-else
    :class="childClasses()"
    :prepend-icon="item.icon"
    :title="navLabel(item)"
    :to="item.to"
  >
    <template
      v-if="navBadge(item) !== undefined"
      #append
    >
      <v-chip
        size="x-small"
        variant="flat"
        color="primary"
        class="font-weight-bold"
      >
        {{ navBadge(item) }}
      </v-chip>
    </template>
  </v-list-item>
</template>
