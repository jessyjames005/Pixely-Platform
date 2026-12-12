<script setup lang="ts">
// Main admin app shell: navigation drawer + top bar (user menu with
// avatar, profile link, logout) + content area. Also where the user's
// density defaults are applied, since every admin screen mounts through it.
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useDisplay } from 'vuetify'
import { useRoute, useRouter } from 'vue-router'
import '../styles/admin-shell.scss'
import AdminNav from '../components/AdminNav.vue'
import { useAuthStore } from '@core/auth/store/auth.store'
import { useProfileStore } from '@core/users/store/profile.store'
import { useSettingsStore } from '@core/settings/store/settings.store'
import { useI18nStore } from '@shared/store/i18n.store'
import { translate as t } from '@shared/plugins/i18n'
import { useNotify } from '@shared/composables/useNotify'
import { useThemePreference } from '@shared/composables/useThemePreference'
import { useVisibleNav } from '@shared/navigation/useVisibleNav'
import {
  deriveBreadcrumbs,
  moveCommandSelection,
  normalizeAdminDestination,
  searchCommandDestinations,
} from '@shared/navigation/navigationShell'
import {
  flattenAdminSearchGroups,
  useAdminSearch,
  type AdminSearchDomain,
} from '@shared/navigation/useAdminSearch'

interface PaletteOption {
  label: string
  to: string
}

const SEARCH_DOMAIN_LABELS: Record<AdminSearchDomain, { key: string; fallback: string }> = {
  users: { key: 'core.nav.title.search_group_users', fallback: 'Users' },
  roles: { key: 'core.nav.title.search_group_roles', fallback: 'Roles' },
  settings: { key: 'core.nav.title.search_group_settings', fallback: 'Settings' },
  extensions: { key: 'core.nav.title.search_group_extensions', fallback: 'Extensions' },
  website_engine: { key: 'core.nav.title.search_group_website_engine', fallback: 'Website Engine' },
  files: { key: 'core.nav.title.search_group_files', fallback: 'Files' },
  gallery: { key: 'core.nav.title.search_group_gallery', fallback: 'Gallery' },
  cinema_movie: { key: 'core.nav.title.search_group_cinema_movie', fallback: 'Cinema Movie' },
  music: { key: 'core.nav.title.search_group_music', fallback: 'Music' },
  lyrics: { key: 'core.nav.title.search_group_lyrics', fallback: 'Lyrics' },
  translations: { key: 'core.nav.title.search_group_translations', fallback: 'Translations' },
  other: { key: 'core.nav.title.search_group_other', fallback: 'Other resources' },
}

const router = useRouter()
const route = useRoute()
const authStore = useAuthStore()
const profileStore = useProfileStore()
const settingsStore = useSettingsStore()
const i18nStore = useI18nStore()
const notify = useNotify()
const { isDark, setPreference } = useThemePreference()
const NAV_RAIL_KEY = 'pixely.nav.rail'
const drawer = ref<boolean | null>(null)
const collapsed = ref(localStorage.getItem(NAV_RAIL_KEY) === 'true')
const commandPaletteOpen = ref(false)
const commandQuery = ref('')
const activeOptionIndex = ref(-1)
const { visibleItems } = useVisibleNav()

const {
  results: resourceSearchResults,
  groups: resourceSearchGroups,
  loading: resourceSearchLoading,
  error: resourceSearchError,
} = useAdminSearch(commandQuery, commandPaletteOpen)

const breadcrumbs = computed(() => {
  const fallbackTitle = typeof route.meta.breadcrumbTitle === 'string'
    ? t(route.meta.breadcrumbTitle, t('core.nav.title.admin_page', 'Admin page'))
    : route.name === 'admin.profile'
      ? t('core.profile.action.my_profile', 'My Profile')
      : t('core.nav.title.admin_page', 'Admin page')
  return deriveBreadcrumbs(
    visibleItems.value,
    route.path,
    fallbackTitle,
    t('core.nav.title.administration', 'Administration'),
    t('core.nav.title.admin_page', 'Admin page'),
  )
})

const commandDestinations = computed(() =>
  searchCommandDestinations(visibleItems.value, commandQuery.value),
)

const indexedResourceGroups = computed(() => {
  let index = commandDestinations.value.length
  return resourceSearchGroups.value.map((group) => ({
    domain: group.domain,
    options: group.results.map((resource) => ({
      resource,
      index: index++,
    })),
  }))
})

const selectableOptions = computed<PaletteOption[]>(() => [
  ...commandDestinations.value.map((destination) => ({
    label: destination.label,
    to: destination.to,
  })),
  ...flattenAdminSearchGroups(resourceSearchGroups.value),
])

const activeDescendant = computed(() =>
  activeOptionIndex.value >= 0 && activeOptionIndex.value < selectableOptions.value.length
    ? `command-palette-option-${activeOptionIndex.value}`
    : undefined,
)

const commandSearchStatus = computed(() => {
  if (resourceSearchLoading.value) {
    return t('core.nav.msg.search_loading', 'Searching administration resources…')
  }
  if (resourceSearchError.value) {
    return t('core.nav.msg.search_failed', 'Resource search failed. Visible navigation destinations are still available.')
  }
  return t(
    'core.nav.msg.search_results_status',
    ':resources resource results and :navigation navigation destinations.',
    {
      resources: resourceSearchResults.value.length,
      navigation: commandDestinations.value.length,
    },
  )
})

function optionId(index: number): string {
  return `command-palette-option-${index}`
}

function searchDomainLabel(domain: AdminSearchDomain): string {
  const label = SEARCH_DOMAIN_LABELS[domain]
  return t(label.key, label.fallback)
}

function openCommandPalette(): void {
  commandQuery.value = ''
  activeOptionIndex.value = selectableOptions.value.length > 0 ? 0 : -1
  commandPaletteOpen.value = true
}

function closeCommandPalette(): void {
  commandPaletteOpen.value = false
  activeOptionIndex.value = -1
}

async function openDestination(to: string): Promise<void> {
  closeCommandPalette()
  const safeDestination = normalizeAdminDestination(to)
  if (safeDestination) await router.push(safeDestination)
}

async function selectCommandOption(index: number): Promise<void> {
  const option = selectableOptions.value[index]
  if (option) await openDestination(option.to)
}

function handleCommandKeydown(event: KeyboardEvent): void {
  if (event.key === 'ArrowDown') {
    event.preventDefault()
    activeOptionIndex.value = moveCommandSelection(
      activeOptionIndex.value,
      selectableOptions.value.length,
      1,
    )
  } else if (event.key === 'ArrowUp') {
    event.preventDefault()
    activeOptionIndex.value = moveCommandSelection(
      activeOptionIndex.value,
      selectableOptions.value.length,
      -1,
    )
  } else if (
    event.key === 'Enter'
    && activeOptionIndex.value >= 0
    && activeOptionIndex.value < selectableOptions.value.length
  ) {
    event.preventDefault()
    selectCommandOption(activeOptionIndex.value)
  }
}

function handleCommandShortcut(event: KeyboardEvent): void {
  if ((event.ctrlKey || event.metaKey) && event.key.toLocaleLowerCase() === 'k') {
    event.preventDefault()
    openCommandPalette()
  }
  if (event.key === 'Escape' && commandPaletteOpen.value) closeCommandPalette()
}

watch(
  selectableOptions,
  (options) => {
    activeOptionIndex.value = options.length > 0 ? 0 : -1
  },
  { flush: 'sync' },
)

const { smAndUp } = useDisplay()

const permanent = computed(() => smAndUp.value)
const rail = computed(() => collapsed.value && smAndUp.value)

function toggleNav(): void {
  if (!smAndUp.value) {
    drawer.value = true
  } else {
    collapsed.value = !collapsed.value
  }
}

watch(collapsed, (val) => localStorage.setItem(NAV_RAIL_KEY, String(val)))

// Close the mobile overlay drawer once a route navigation completes.
router.afterEach(() => {
  if (!smAndUp.value) drawer.value = false
})

const densityDefaults = computed(() => ({
  global: { density: settingsStore.userSettings?.density ?? 'default' },
}))

onMounted(async () => {
  window.addEventListener('keydown', handleCommandShortcut)
  if (!profileStore.profile) {
    profileStore.fetchProfile().catch(() => undefined)
  }
  if (!settingsStore.userSettings) {
    await settingsStore.fetchUserSettings().catch(() => undefined)

    const preferredLocale = settingsStore.userSettings?.locale
    if (preferredLocale) {
      i18nStore.setLocale(preferredLocale).catch(() => undefined)
    }
  }
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', handleCommandShortcut)
})

async function handleLogout(): Promise<void> {
  await authStore.logout()
  router.push({ name: 'login' })
}

async function toggleTheme(): Promise<void> {
  try {
    await setPreference(isDark.value ? 'light' : 'dark')
  } catch {
    // Keep the active theme unchanged and make the failed persistence visible.
    notify.error(t(
      'core.profile.msg.theme_save_failed',
      'Could not save your theme preference. Please try again.',
    ))
  }
}

const LOCALES = [
  { code: 'en', flag: '🇬🇧', name: 'English', native: 'UK' },
  { code: 'fr', flag: '🇫🇷', name: 'français', native: 'French' },
]

function currentLocaleFlag(): string {
  return LOCALES.find((l) => l.code === i18nStore.locale)?.flag ?? '🌐'
}

async function switchLocale(locale: string): Promise<void> {
  if (i18nStore.locale === locale) return
  await i18nStore.setLocale(locale)
  // Persist as the user's own preference, same field the full
  // Preferences form on My Profile edits — best-effort, the quick
  // switch above already applied regardless of whether this succeeds.
  settingsStore.updateUserSettings({ locale }).catch(() => undefined)
}
</script>

<template>
  <v-defaults-provider :defaults="densityDefaults">
    <v-navigation-drawer
      v-model="drawer"
      class="admin-shell__drawer"
      :permanent="permanent"
      :rail="rail"
      mobile-break-point="sm"
    >
      <AdminNav :rail="rail" />

      <!-- Pinned to the bottom of the drawer so it is always reachable,
           whatever the number of navigation entries. -->
      <template #append>
        <v-divider />
        <div class="pa-2 d-flex align-center">
          <v-btn
            icon
            :title="rail ? 'Expand navigation' : 'Collapse navigation'"
            :aria-label="rail ? 'Expand navigation' : 'Collapse navigation'"
            @click="toggleNav"
          >
            <v-icon :icon="rail ? 'mdi-chevron-right' : 'mdi-chevron-left'" />
          </v-btn>
          <span
            v-if="!rail"
            class="ml-2 text-medium-emphasis small"
          >{{ $t('core.ui_shared.msg.collapse', 'Collapse') }}</span>
        </div>
      </template>
    </v-navigation-drawer>

    <v-app-bar class="admin-shell__app-bar">
      <v-btn
        v-if="!smAndUp"
        icon
        :title="t('core.nav.action.open_navigation', 'Open navigation')"
        :aria-label="t('core.nav.action.open_navigation', 'Open navigation')"
        class="mr-1"
        @click="drawer = true"
      >
        <v-icon icon="mdi-menu" />
      </v-btn>
      <v-app-bar-title>
        <nav
          class="admin-shell__breadcrumbs d-flex align-center ga-1"
          :aria-label="t('core.nav.title.breadcrumb', 'Breadcrumb')"
        >
          <template
            v-for="(crumb, index) in breadcrumbs"
            :key="`${crumb.label}-${index}`"
          >
            <v-icon
              v-if="index > 0"
              icon="mdi-chevron-right"
              size="16"
              aria-hidden="true"
            />
            <v-btn
              v-if="crumb.to"
              :to="crumb.to"
              variant="text"
              size="small"
              class="text-none px-1"
            >
              {{ crumb.label }}
            </v-btn>
            <span
              v-else
              class="text-medium-emphasis"
              :aria-current="index === breadcrumbs.length - 1 ? 'page' : undefined"
            >
              {{ crumb.label }}
            </span>
          </template>
        </nav>
      </v-app-bar-title>
      <v-spacer />

      <v-btn
        variant="text"
        class="text-none mr-1"
        :title="t('core.nav.action.open_command_palette', 'Open command palette')"
        :aria-label="t('core.nav.action.open_command_palette', 'Open command palette')"
        @click="openCommandPalette"
      >
        <v-icon
          icon="mdi-magnify"
          class="mr-1"
        />
        <span class="d-none d-sm-inline">{{ t('core.common.action.search', 'Search') }}</span>
        <kbd class="ml-2 d-none d-md-inline">Ctrl/⌘ K</kbd>
      </v-btn>

      <v-btn
        icon
        :title="isDark ? t('core.common.action.light_mode', 'Light mode') : t('core.common.action.dark_mode', 'Dark mode')"
        @click="toggleTheme"
      >
        <v-icon :icon="isDark ? 'mdi-white-balance-sunny' : 'mdi-weather-night'" />
      </v-btn>

      <v-menu>
        <template #activator="{ props }">
          <v-btn
            v-bind="props"
            icon
            :title="t('core.profile.preference.locale', 'Language')"
          >
            <span class="admin-shell__locale-flag">{{ currentLocaleFlag() }}</span>
          </v-btn>
        </template>
        <v-list
          density="compact"
          min-width="200"
        >
          <v-list-item
            v-for="locale in LOCALES"
            :key="locale.code"
            :active="i18nStore.locale === locale.code"
            @click="switchLocale(locale.code)"
          >
            <template #prepend>
              <span
                class="admin-shell__locale-flag mr-3"
              >{{ locale.flag }}</span>
            </template>
            <v-list-item-title>{{ locale.name }} <span class="text-medium-emphasis">({{ locale.native }})</span></v-list-item-title>
          </v-list-item>
        </v-list>
      </v-menu>

      <v-menu>
        <template #activator="{ props }">
          <v-btn
            v-bind="props"
            variant="text"
            class="text-none"
            :aria-label="authStore.user?.email ?? t('core.profile.action.my_profile', 'My Profile')"
          >
            <v-avatar
              size="32"
              color="grey-lighten-2"
              class="mr-2"
            >
              <v-img
                v-if="profileStore.profile?.avatar_url"
                :src="profileStore.profile.avatar_url"
                alt="Avatar"
              />
              <v-icon
                v-else
                icon="mdi-account"
                size="20"
              />
            </v-avatar>
            <span class="admin-shell__user-email">{{ authStore.user?.email }}</span>
          </v-btn>
        </template>

        <v-list density="compact">
          <v-list-item
            to="/admin/profile"
            prepend-icon="mdi-account"
            :title="t('core.profile.action.my_profile', 'My Profile')"
          />
          <v-divider />
          <v-list-item
            prepend-icon="mdi-logout"
            :title="t('core.auth.action.log_out', 'Log out')"
            @click="handleLogout"
          />
        </v-list>
      </v-menu>
    </v-app-bar>

    <v-dialog
      v-model="commandPaletteOpen"
      max-width="640"
      :fullscreen="!smAndUp"
      :aria-label="t('core.nav.title.command_palette', 'Navigation command palette')"
      @click:outside="closeCommandPalette"
    >
      <v-card>
        <v-card-text>
          <v-text-field
            v-model="commandQuery"
            density="comfortable"
            prepend-inner-icon="mdi-magnify"
            :label="t('core.common.action.search', 'Search')"
            :aria-label="t('core.common.action.search', 'Search')"
            :aria-controls="selectableOptions.length ? 'command-palette-options' : undefined"
            :aria-activedescendant="activeDescendant"
            :aria-expanded="selectableOptions.length > 0"
            aria-haspopup="listbox"
            aria-autocomplete="list"
            role="combobox"
            autofocus
            clearable
            @keydown="handleCommandKeydown"
          />
          <div
            class="d-flex align-center ga-2 mt-2 text-medium-emphasis text-body-small"
            role="status"
            aria-live="polite"
            aria-atomic="true"
          >
            <v-progress-circular
              v-if="resourceSearchLoading"
              indeterminate
              size="16"
              width="2"
              aria-hidden="true"
            />
            {{ commandSearchStatus }}
          </div>
        </v-card-text>

        <v-alert
          v-if="resourceSearchError"
          type="error"
          variant="tonal"
          class="mx-4 mb-2"
          role="alert"
        >
          {{ t('core.nav.msg.search_failed', 'Resource search failed. Visible navigation destinations are still available.') }}
        </v-alert>

        <v-list
          v-if="selectableOptions.length"
          id="command-palette-options"
          density="comfortable"
          role="listbox"
          :aria-label="t('core.nav.title.search_results', 'Administration search results')"
        >
          <div
            v-if="commandDestinations.length"
            role="group"
            :aria-label="t('core.nav.title.navigation_destinations', 'Navigation destinations')"
          >
            <v-list-subheader>
              {{ t('core.nav.title.navigation_destinations', 'Navigation destinations') }}
            </v-list-subheader>
            <v-list-item
              v-for="(destination, index) in commandDestinations"
              :id="optionId(index)"
              :key="destination.to"
              :prepend-icon="destination.icon"
              role="option"
              :aria-selected="activeOptionIndex === index"
              :active="activeOptionIndex === index"
              @click="selectCommandOption(index)"
            >
              <v-list-item-title>{{ destination.label }}</v-list-item-title>
              <v-list-item-subtitle>{{ destination.to }}</v-list-item-subtitle>
            </v-list-item>
          </div>

          <template
            v-for="group in indexedResourceGroups"
            :key="group.domain"
          >
            <v-divider v-if="commandDestinations.length || group.domain !== indexedResourceGroups[0]?.domain" />
            <div
              role="group"
              :aria-label="searchDomainLabel(group.domain)"
            >
              <v-list-subheader>{{ searchDomainLabel(group.domain) }}</v-list-subheader>
              <v-list-item
                v-for="{ resource, index } in group.options"
                :id="optionId(index)"
                :key="resource.id"
                role="option"
                :aria-selected="activeOptionIndex === index"
                :active="activeOptionIndex === index"
                prepend-icon="mdi-file-document-outline"
                @click="selectCommandOption(index)"
              >
                <v-list-item-title>{{ resource.label }}</v-list-item-title>
              </v-list-item>
            </div>
          </template>
        </v-list>
        <v-card-text
          v-if="!selectableOptions.length && !resourceSearchLoading"
          class="text-medium-emphasis"
        >
          {{ commandQuery.trim().length >= 2
            ? t('core.nav.msg.no_search_results', 'No administration search results match this query.')
            : t('core.nav.msg.empty_search_results', 'No visible navigation destinations match this search.') }}
        </v-card-text>
      </v-card>
    </v-dialog>

    <v-main class="admin-shell__main">
      <v-container
        fluid
        class="admin-shell__content"
      >
        <router-view />
      </v-container>
    </v-main>
  </v-defaults-provider>
</template>
