<script setup lang="ts">
import { onMounted, ref } from "vue";
import { useApi } from "@shared/composables/useApi";
import { useNotify } from "@shared/composables/useNotify";
import { useSettingsStore } from "../store/settings.store";
import { useAuthStore } from "@core/auth/store/auth.store";
import { translate as t } from "@shared/plugins/i18n";
import { PixelyPageHeader } from "@design-system";

const settingsStore = useSettingsStore();
const authStore = useAuthStore();
const notify = useNotify();

const { loading: platformLoading, execute: fetchPlatform } = useApi(
  settingsStore.fetchPlatformSettings,
);
const {
  loading: savingPlatform,
  error: platformError,
  execute: submitPlatform,
} = useApi(settingsStore.updatePlatformSettings);

const { loading: userSettingsLoading, execute: fetchUserSettings } = useApi(
  settingsStore.fetchUserSettings,
);
const {
  loading: savingUserSettings,
  error: userSettingsError,
  execute: submitUserSettings,
} = useApi(settingsStore.updateUserSettings);

const { execute: fetchLocales } = useApi(settingsStore.fetchLocales);

const siteName = ref("");
const platformLocale = ref("");
const userLocale = ref<string | null>(null);

onMounted(async () => {
  const calls = [fetchLocales(), fetchUserSettings()];
  if (authStore.can("settings.platform.view")) {
    calls.push(fetchPlatform());
  }
  await Promise.all(calls);

  if (settingsStore.platformSettings) {
    siteName.value = settingsStore.platformSettings.site_name;
    platformLocale.value = settingsStore.platformSettings.locale;
  }

  if (settingsStore.userSettings) {
    userLocale.value = settingsStore.userSettings.locale;
  }
});

async function handleSavePlatform(): Promise<void> {
  const res = await submitPlatform({
    site_name: siteName.value,
    locale: platformLocale.value,
  });
  if (res) {
    notify.success(t('core.settings.msg.platform_saved', 'Platform settings saved successfully.'));
  }
}

async function handleSaveUserSettings(): Promise<void> {
  const res = await submitUserSettings({ locale: userLocale.value });
  if (res) {
    notify.success(t('core.settings.msg.preferences_saved', 'User preferences saved successfully.'));
  }
}
</script>

<template>
  <div class="settings-view">
    <PixelyPageHeader
      :show-action="false"
      :title="$t('core.settings.title.settings', 'Settings')"
      :subtitle="$t('core.settings.subtitle.settings', 'Configure global platform parameters, site name, default locale and user preferences.')"
    />

    <v-card
      v-if="authStore.can('settings.platform.view')"
      elevation="0"
      border
      class="mb-6"
    >
      <v-card-title class="text-subtitle-1 font-weight-bold py-3">
        {{ $t('core.settings.title.platform_settings', 'Platform settings') }}
      </v-card-title>
      <v-card-text>
        <v-form
          class="d-flex align-end ga-4 flex-wrap"
          @submit.prevent="handleSavePlatform"
        >
          <v-text-field
            v-model="siteName"
            :label="$t('core.settings.object.platform.site_name.label', 'Site name')"
            density="compact"
            variant="outlined"
            style="max-width: 240px"
            hide-details
            :disabled="
              platformLoading || !authStore.can('settings.platform.manage')
            "
          />

          <v-select
            v-model="platformLocale"
            :items="
              settingsStore.locales.map((locale) => ({
                title: locale.label,
                value: locale.code,
              }))
            "
            :label="$t('core.settings.object.platform.locale.label', 'Default locale')"
            density="compact"
            variant="outlined"
            style="max-width: 220px"
            hide-details
            :disabled="
              platformLoading || !authStore.can('settings.platform.manage')
            "
          />

          <v-btn
            v-if="authStore.can('settings.platform.manage')"
            type="submit"
            color="primary"
            variant="flat"
            :loading="savingPlatform"
          >
            {{ $t('core.settings.action.save_platform_settings', 'Save platform settings') }}
          </v-btn>
        </v-form>

        <v-alert
          v-if="platformError"
          type="error"
          density="compact"
          class="mt-4"
        >
          {{ platformError.message }}
        </v-alert>
      </v-card-text>
    </v-card>

    <v-card
      elevation="0"
      border
    >
      <v-card-title class="text-subtitle-1 font-weight-bold py-3">
        {{ $t('core.settings.title.my_preferences', 'My preferences') }}
      </v-card-title>
      <v-card-text>
        <v-form
          class="d-flex align-end ga-4 flex-wrap"
          @submit.prevent="handleSaveUserSettings"
        >
          <v-select
            v-model="userLocale"
            :items="
              settingsStore.locales.map((locale) => ({
                title: locale.label,
                value: locale.code,
              }))
            "
            :label="$t('core.profile.preference.locale', 'Language')"
            density="compact"
            variant="outlined"
            style="max-width: 220px"
            hide-details
            clearable
            clear-icon="mdi-close"
            :disabled="userSettingsLoading"
          >
            <template #prepend-item>
              <v-list-item
                :title="$t('core.settings.msg.use_platform_default', 'Use platform default')"
                @click="userLocale = null"
              />
              <v-divider class="mt-2" />
            </template>
          </v-select>

          <v-btn
            type="submit"
            color="primary"
            variant="flat"
            :loading="savingUserSettings"
          >
            {{ $t('core.profile.action.save_preferences', 'Save preferences') }}
          </v-btn>
        </v-form>

        <v-alert
          v-if="userSettingsError"
          type="error"
          density="compact"
          class="mt-4"
        >
          {{ userSettingsError.message }}
        </v-alert>
      </v-card-text>
    </v-card>
  </div>
</template>
