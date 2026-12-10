<script setup lang="ts">
// Self-service profile screen groups account identity, editable details,
// personal preferences, and security into clear, independently scannable areas.
import { computed, onMounted, ref, toRef, watch } from 'vue'
import { useApi } from '@shared/composables/useApi'
import { useNotify } from '@shared/composables/useNotify'
import { useProfileStore } from '../store/profile.store'
import { useSettingsStore } from '@core/settings/store/settings.store'
import ProfileIdentityCard from '../components/ProfileIdentityCard.vue'
import ProfileSectionCard from '../components/ProfileSectionCard.vue'
import { useProfileEditor } from '../composables/useProfileEditor'
import '../styles/profile-view.scss'
import SecuritySettings from '@core/auth/components/SecuritySettings.vue'
import { useI18nStore } from '@shared/store/i18n.store'
import { translate as t } from '@shared/plugins/i18n'
import type { UserSettings } from '@core/settings/models/Settings'

const profileStore = useProfileStore()
const settingsStore = useSettingsStore()
const i18nStore = useI18nStore()
const notify = useNotify()
const {
  avatarFile,
  formBio,
  formName,
  formTimezone,
  initials,
  resetAvatarSelection,
  selectedAvatar,
} = useProfileEditor(toRef(profileStore, 'profile'))

const { loading, error, execute: fetchProfile } = useApi(profileStore.fetchProfile)
const { loading: saving, error: saveError, execute: submitUpdate } = useApi(profileStore.updateProfile)
const { loading: uploading, error: uploadError, execute: submitAvatar } = useApi(profileStore.uploadAvatar)
const {
  loading: loadingPreferences,
  execute: fetchPreferences,
} = useApi(settingsStore.fetchUserSettings)
const {
  loading: savingPreferences,
  error: preferencesError,
  execute: submitPreferences,
} = useApi(settingsStore.updateUserSettings)

const themeOptions = computed(() => [
  { title: t('core.profile.preference.theme_system', 'Utiliser le thème du système'), value: 'system' },
  { title: t('core.profile.preference.theme_light', 'Clair'), value: 'light' },
  { title: t('core.profile.preference.theme_dark', 'Sombre'), value: 'dark' },
])
const densityOptions = computed(() => [
  { title: t('core.profile.preference.density_default', 'Par défaut'), value: 'default' },
  { title: t('core.profile.preference.density_comfortable', 'Confortable'), value: 'comfortable' },
  { title: t('core.profile.preference.density_compact', 'Compacte'), value: 'compact' },
])
const localeOptions = computed(() => [
  { title: t('core.profile.preference.locale_auto', 'Détection automatique (langue du navigateur)'), value: null },
  { title: 'English', value: 'en' },
  { title: 'Français', value: 'fr' },
])

const preferences = ref<UserSettings>({
  locale: null,
  theme: 'system',
  density: 'default',
  email_notifications: true,
})

const commonTimezones = [
  'UTC', 'Europe/Paris', 'Europe/London', 'America/New_York',
  'America/Los_Angeles', 'Asia/Tokyo', 'Australia/Sydney',
]

onMounted(async () => {
  await fetchProfile()
  await fetchPreferences()
  syncPreferences()
})

watch(() => settingsStore.userSettings, syncPreferences)

function syncPreferences(): void {
  if (!settingsStore.userSettings) return
  preferences.value = { ...preferences.value, ...settingsStore.userSettings }
}

async function handleUploadAvatar(): Promise<void> {
  const file = selectedAvatar.value
  if (!file) return

  await submitAvatar(file)
  if (!uploadError.value) {
    notify.success(t('core.profile.msg.avatar_updated', 'Avatar mis à jour.'))
    resetAvatarSelection()
  }
}

function handleResetAvatarSelection(): void {
  resetAvatarSelection()
}

async function handleSave(): Promise<void> {
  await submitUpdate({
    name: formName.value,
    bio: formBio.value || null,
    timezone: formTimezone.value,
  })

  if (!saveError.value) {
    notify.success(t('core.profile.msg.profile_updated', 'Profil mis à jour.'))
  }
}

async function handleSavePreferences(): Promise<void> {
  await submitPreferences({
    locale: preferences.value.locale,
    theme: preferences.value.theme,
    density: preferences.value.density,
    email_notifications: preferences.value.email_notifications,
  })

  if (!preferencesError.value) {
    if (preferences.value.locale) {
      await i18nStore.setLocale(preferences.value.locale)
    }
    notify.success(t('core.profile.msg.preferences_saved', 'Préférences enregistrées.'))
  }
}

// Extracted to script (rather than an inline $t(...) call in the
// template) because these fallback strings contain apostrophes: HTML
// attribute values have no escape syntax of their own, so a JS string
// with an apostrophe can't safely be embedded as a literal inside a
// double-quoted template attribute.
const localeTooltip = computed(() =>
  t('core.profile.preference.locale_hint', "Langue de l'interface d'administration."),
)
const densityLabel = computed(() => t('core.profile.preference.density', "Densité de l'interface"))
const densityTooltip = computed(() =>
  t('core.profile.preference.density_hint', "Espacement des éléments de l'interface (tableaux, formulaires)."),
)
</script>

<template>
  <div class="profile-page">
    <header class="profile-page__intro">
      <div>
        <p class="profile-page__eyebrow">
          {{ $t('core.profile.title.account_overview', 'Vue du compte') }}
        </p>
        <h1 class="profile-page__title">
          {{ $t('core.profile.title.profile', 'Mon profil') }}
        </h1>
        <p class="profile-page__subtitle">
          {{ $t('core.profile.msg.profile_subtitle', 'Gérez vos informations, vos préférences et la sécurité de votre compte Pixely.') }}
        </p>
      </div>
    </header>

    <v-alert
      v-if="error"
      type="error"
      density="compact"
      variant="tonal"
    >
      {{ error.message }}
    </v-alert>

    <v-skeleton-loader
      v-if="loading && !profileStore.profile"
      class="profile-page__loading"
      type="heading, card"
    />

    <template v-else>
      <v-row class="profile-page__grid">
        <v-col
          cols="12"
          md="5"
          lg="4"
        >
          <ProfileIdentityCard
            :profile="profileStore.profile"
            :initials="initials"
            :selected-avatar="avatarFile"
            :uploading="uploading"
            :upload-error="uploadError?.message"
            @update:selected-avatar="avatarFile = $event"
            @upload="handleUploadAvatar"
            @reset="handleResetAvatarSelection"
          />
        </v-col>

        <v-col
          cols="12"
          md="7"
          lg="8"
        >
          <ProfileSectionCard
            :title="$t('core.profile.title.personal_information', 'Informations personnelles')"
            :subtitle="$t('core.profile.msg.profile_details_subtitle', 'Gardez à jour les informations associées à votre compte Pixely.')"
            icon="mdi-account-edit-outline"
          >
            <template #actions>
              <v-btn
                type="submit"
                form="profile-details-form"
                color="primary"
                variant="flat"
                :loading="saving"
              >
                <v-icon
                  start
                  icon="mdi-check"
                />
                {{ $t('core.profile.action.save_changes', 'Enregistrer les modifications') }}
              </v-btn>
            </template>

            <v-form
              id="profile-details-form"
              @submit.prevent="handleSave"
            >
              <v-row>
                <v-col
                  cols="12"
                  sm="6"
                >
                  <v-text-field
                    v-model="formName"
                    :label="$t('core.entities.object.user.name.label', 'Nom')"
                    prepend-inner-icon="mdi-account-outline"
                    autocomplete="name"
                    density="comfortable"
                  />
                </v-col>
                <v-col
                  cols="12"
                  sm="6"
                >
                  <v-text-field
                    :model-value="profileStore.profile?.email"
                    :label="$t('core.entities.object.user.email.label', 'E-mail')"
                    prepend-inner-icon="mdi-email-outline"
                    autocomplete="email"
                    density="comfortable"
                    readonly
                  />
                </v-col>
                <v-col
                  cols="12"
                  sm="6"
                >
                  <v-select
                    v-model="formTimezone"
                    :items="commonTimezones"
                    :label="$t('core.entities.object.user.timezone.label', 'Fuseau horaire')"
                    prepend-inner-icon="mdi-clock-time-four-outline"
                    density="comfortable"
                  />
                </v-col>
                <v-col cols="12">
                  <v-textarea
                    v-model="formBio"
                    :label="$t('core.entities.object.user.bio.label', 'Biographie')"
                    rows="3"
                    auto-grow
                    density="comfortable"
                  />
                </v-col>
              </v-row>

              <v-alert
                v-if="saveError"
                type="error"
                density="compact"
                variant="tonal"
              >
                {{ saveError.message }}
              </v-alert>
            </v-form>
          </ProfileSectionCard>
        </v-col>

        <v-col cols="12">
          <ProfileSectionCard
            :title="$t('core.profile.title.preferences', 'Préférences')"
            :subtitle="$t('core.profile.msg.preferences_subtitle', 'Ces réglages sont personnels et n’affectent que votre propre session.')"
            icon="mdi-tune-variant"
          >
            <template #actions>
              <v-btn
                type="submit"
                form="profile-preferences-form"
                color="primary"
                variant="tonal"
                :loading="savingPreferences"
              >
                <v-icon
                  start
                  icon="mdi-content-save-outline"
                />
                {{ $t('core.profile.action.save_preferences', 'Enregistrer les préférences') }}
              </v-btn>
            </template>

            <v-form
              v-if="!loadingPreferences"
              id="profile-preferences-form"
              @submit.prevent="handleSavePreferences"
            >
              <v-row>
                <v-col
                  cols="12"
                  md="4"
                >
                  <v-select
                    v-model="preferences.locale"
                    :items="localeOptions"
                    :label="$t('core.profile.preference.locale', 'Langue')"
                    :title="localeTooltip"
                    prepend-inner-icon="mdi-translate"
                    density="comfortable"
                  />
                </v-col>
                <v-col
                  cols="12"
                  md="4"
                >
                  <v-select
                    v-model="preferences.theme"
                    :items="themeOptions"
                    :label="$t('core.profile.preference.theme', 'Thème')"
                    :title="$t('core.profile.preference.theme_hint', 'Apparence claire, sombre, ou celle du système.')"
                    prepend-inner-icon="mdi-theme-light-dark"
                    density="comfortable"
                  />
                </v-col>
                <v-col
                  cols="12"
                  md="4"
                >
                  <v-select
                    v-model="preferences.density"
                    :items="densityOptions"
                    :label="densityLabel"
                    :title="densityTooltip"
                    prepend-inner-icon="mdi-format-line-spacing"
                    density="comfortable"
                  />
                </v-col>
              </v-row>

              <div class="profile-preference-toggle">
                <div
                  class="profile-preference-toggle__icon"
                  aria-hidden="true"
                >
                  <v-icon icon="mdi-email-fast-outline" />
                </div>
                <div class="profile-preference-toggle__copy">
                  <p class="profile-preference-toggle__title">
                    {{ $t('core.profile.preference.email_notifications', 'Recevoir les notifications par email') }}
                  </p>
                  <p class="profile-preference-toggle__description">
                    {{ $t('core.profile.preference.email_notifications_hint', 'Réservé pour une future fonctionnalité de notifications.') }}
                  </p>
                </div>
                <v-switch
                  v-model="preferences.email_notifications"
                  :aria-label="$t('core.profile.preference.email_notifications', 'Recevoir les notifications par email')"
                  :title="$t('core.profile.preference.email_notifications_hint', 'Réservé pour une future fonctionnalité de notifications.')"
                  color="primary"
                  density="compact"
                  hide-details
                />
              </div>

              <v-alert
                v-if="preferencesError"
                class="mt-4"
                type="error"
                density="compact"
                variant="tonal"
              >
                {{ preferencesError.message }}
              </v-alert>
            </v-form>
            <v-skeleton-loader
              v-else
              type="list-item, list-item, list-item"
            />
          </ProfileSectionCard>
        </v-col>

        <v-col
          cols="12"
          class="profile-page__security"
        >
          <SecuritySettings />
        </v-col>
      </v-row>
    </template>
  </div>
</template>
