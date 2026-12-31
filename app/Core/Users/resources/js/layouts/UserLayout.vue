<script setup lang="ts">
import { useRouter } from 'vue-router'
import { useAuthStore } from '@core/auth/store/auth.store'
import { useSettingsStore } from '@core/settings/store/settings.store'
import { PixelyLanguageSwitcher } from '@design-system'
import UserSpaceNavigation from './UserSpaceNavigation.vue'

const authStore = useAuthStore()
const router = useRouter()
const settingsStore = useSettingsStore()

// Remember the quick switch as the user's own preference (best effort: the
// language is already applied app-wide).
function persistLocale(locale: string): void {
  settingsStore.updateUserSettings({ locale }).catch(() => undefined)
}

async function logout(): Promise<void> {
  await authStore.logout()
  await router.push({ name: 'login' })
}
</script>

<template>
  <v-app>
    <v-navigation-drawer permanent>
      <div class="pa-4 text-h6">
        Pixely
      </div>
      <UserSpaceNavigation />
      <template #append>
        <v-list nav>
          <v-list-item
            to="/"
            prepend-icon="mdi-web"
            :title="$t('core.ui_users.title.public_website', 'Public website')"
          />
          <v-list-item
            prepend-icon="mdi-logout"
            :title="$t('core.ui_users.title.log_out', 'Log out')"
            @click="logout"
          />
        </v-list>
      </template>
    </v-navigation-drawer>

    <v-app-bar>
      <v-app-bar-title>{{ $t('core.ui_users.title.user_space', 'User Space') }}</v-app-bar-title>
      <v-spacer />
      <PixelyLanguageSwitcher
        class="mr-3"
        @change="persistLocale"
      />
      <span class="text-body-2 mr-4">{{ authStore.user?.email }}</span>
    </v-app-bar>

    <v-main>
      <v-container
        class="py-6"
        fluid
      >
        <router-view />
      </v-container>
    </v-main>
  </v-app>
</template>
