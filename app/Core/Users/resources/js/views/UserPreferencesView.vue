<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useSettingsStore } from '@core/settings/store/settings.store'
import type { UserSettings } from '@core/settings/models/Settings'
import { translate as t } from '@shared/plugins/i18n'
import { PixelyPageHeader, PixelyCard } from '@design-system'

const settingsStore = useSettingsStore()
const saving = ref(false)
const saved = ref(false)
const preferences = ref<UserSettings>({
  locale: null,
  theme: 'system',
  density: 'default',
  email_notifications: true,
})

onMounted(async () => {
  await settingsStore.fetchUserSettings()
  if (settingsStore.userSettings) {
    preferences.value = { ...preferences.value, ...settingsStore.userSettings }
  }
})

async function save(): Promise<void> {
  saving.value = true
  saved.value = false
  try {
    await settingsStore.updateUserSettings(preferences.value)
    saved.value = true
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <div class="user-preferences-view">
    <PixelyPageHeader
      :title="t('core.user_space.preferences.title', 'Preferences')"
      :description="t('core.user_space.preferences.subtitle', 'Customize your personal interface preferences and notifications.')"
    />

    <PixelyCard
      accent="core"
      max-width="760"
    >
      <v-select
        v-model="preferences.locale"
        :items="[
          { title: t('core.ui_users.msg.automatic', 'Automatic'), value: null },
          { title: 'English', value: 'en' },
          { title: 'Français', value: 'fr' },
        ]"
        :label="t('core.user_space.preferences.locale', 'Language')"
        class="mb-4"
      />

      <v-select
        v-model="preferences.theme"
        :items="[
          { title: t('core.ui_users.msg.system', 'System'), value: 'system' },
          { title: t('core.ui_users.msg.light', 'Light'), value: 'light' },
          { title: t('core.ui_users.msg.dark', 'Dark'), value: 'dark' },
        ]"
        :label="t('core.user_space.preferences.theme', 'Theme')"
        class="mb-4"
      />

      <v-select
        v-model="preferences.density"
        :items="[
          { title: t('core.ui_users.msg.default', 'Default'), value: 'default' },
          { title: t('core.ui_users.msg.comfortable', 'Comfortable'), value: 'comfortable' },
          { title: t('core.ui_users.msg.compact', 'Compact'), value: 'compact' },
        ]"
        :label="t('core.user_space.preferences.density', 'Density')"
        class="mb-4"
      />

      <v-switch
        v-model="preferences.email_notifications"
        :label="t('core.user_space.preferences.notifications', 'Email notifications')"
        color="primary"
        class="mb-4"
      />

      <v-alert
        v-if="saved"
        type="success"
        density="compact"
        class="mb-4"
      >
        {{ t('core.user_space.preferences.saved', 'Preferences saved.') }}
      </v-alert>

      <v-btn
        color="primary"
        :loading="saving"
        @click="save"
      >
        {{ t('core.user_space.action.save', 'Save changes') }}
      </v-btn>
    </PixelyCard>
  </div>
</template>
