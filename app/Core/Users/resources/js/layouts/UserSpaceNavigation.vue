<script setup lang="ts">import { computed } from 'vue'

import { useRoute } from 'vue-router'
import { translate } from '@shared/plugins/i18n'

const route = useRoute()

const items = computed(() => [
  { label: translate('core.ui_users.msg.dashboard', 'Dashboard'), icon: 'mdi-view-dashboard-outline', to: '/account' },
  { label: translate('core.ui_users.msg.profile', 'Profile'), icon: 'mdi-account-outline', to: '/account/profile' },
  { label: translate('core.ui_users.msg.preferences', 'Preferences'), icon: 'mdi-cog-outline', to: '/account/preferences' },
  { label: translate('core.ui_users.msg.favorites', 'Favorites'), icon: 'mdi-heart-outline', to: '/account/favorites' },
  { label: translate('core.ui_users.msg.history', 'History'), icon: 'mdi-history', to: '/account/history' },
])

function isActive(to: string): boolean {
  return route.path === to || (to !== '/account' && route.path.startsWith(`${to}/`))
}
</script>

<template>
  <v-list
    nav
    density="comfortable"
  >
    <v-list-item
      v-for="item in items"
      :key="item.to"
      :to="item.to"
      :prepend-icon="item.icon"
      :title="item.label"
      :active="isActive(item.to)"
      color="primary"
    />
  </v-list>
</template>
