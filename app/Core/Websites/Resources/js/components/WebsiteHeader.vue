<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { apiClient } from '@shared/services/apiClient'

interface NavigationItem {
  id: string
  title: string
  type: string
  href: string
}

const items = ref<NavigationItem[]>([])

onMounted(async () => {
  try {
    const response = await apiClient.get<{ data: NavigationItem[] }>('/website/navigation/main')
    items.value = response.data
  } catch {
    items.value = []
  }
})

function isInternal(href: string): boolean {
  return href.startsWith('/') && !href.startsWith('//')
}
</script>

<template>
  <header class="website-header border-bottom bg-surface">
    <div
      class="website-shell website-header__inner d-flex align-center justify-space-between py-4 px-6 mx-auto"
      style="max-width: 1120px;"
    >
      <RouterLink
        class="website-brand text-h6 font-weight-bold text-decoration-none text-primary d-flex align-center ga-2"
        to="/"
      >
        <v-icon icon="mdi-shape-polygon-plus" />
        Pixely Platform
      </RouterLink>

      <nav
        v-if="items.length"
        :aria-label="$t('core.ui_website.msg.main_navigation', 'Main navigation')"
        class="website-nav d-flex align-center ga-6"
      >
        <template
          v-for="item in items"
          :key="item.id"
        >
          <RouterLink
            v-if="isInternal(item.href)"
            :to="item.href"
            class="website-nav__link text-body-2 font-weight-medium text-decoration-none text-medium-emphasis"
          >
            {{ item.title }}
          </RouterLink>
          <a
            v-else
            :href="item.href"
            class="website-nav__link text-body-2 font-weight-medium text-decoration-none text-medium-emphasis"
          >{{ item.title }}</a>
        </template>
      </nav>
    </div>
  </header>
</template>
