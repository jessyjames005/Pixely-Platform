<script setup lang="ts">
// Main admin app shell: navigation drawer + top bar (user menu with
// avatar, profile link, logout) + content area. Also where the user's
// theme/density preferences are applied, since this is the one place
// every admin screen mounts through.
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useTheme, useDisplay } from 'vuetify'
import { useRoute, useRouter } from 'vue-router'
import AdminNav from '../components/AdminNav.vue'
import { useAuthStore } from '@core/auth/store/auth.store'
import { useProfileStore } from '@core/users/store/profile.store'
import { useSettingsStore } from '@core/settings/store/settings.store'
import { useI18nStore } from '@shared/store/i18n.store'
import { translate as t } from '@shared/plugins/i18n'
import { useVisibleNav } from '@shared/navigation/useVisibleNav'
import { deriveBreadcrumbs, searchCommandDestinations } from '@shared/navigation/navigationShell'

const router = useRouter()
const route = useRoute()
const authStore = useAuthStore()
const profileStore = useProfileStore()
const settingsStore = useSettingsStore()
const i18nStore = useI18nStore()
const theme = useTheme()
const NAV_RAIL_KEY = 'pixely.nav.rail'
const drawer = ref<boolean | null>(null)
const collapsed = ref(localStorage.getItem(NAV_RAIL_KEY) === 'true')
const commandPaletteOpen = ref(false)
const commandQuery = ref('')
const { visibleItems } = useVisibleNav()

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

function openCommandPalette(): void {
  commandQuery.value = ''
  commandPaletteOpen.value = true
}

function closeCommandPalette(): void {
  commandPaletteOpen.value = false
}

async function openDestination(to: string): Promise<void> {
  closeCommandPalette()
  await router.push(to)
}

function handleCommandShortcut(event: KeyboardEvent): void {
  if ((event.ctrlKey || event.metaKey) && event.key.toLocaleLowerCase() === 'k') {
    event.preventDefault()
    openCommandPalette()
  }
  if (event.key === 'Escape' && commandPaletteOpen.value) closeCommandPalette()
}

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

const prefersDark = window.matchMedia?.('(prefers-color-scheme: dark)')

function applyTheme(): void {
  const pref = settingsStore.userSettings?.theme ?? 'system'
  const wantsDark = pref === 'dark' || (pref === 'system' && !!prefersDark?.matches)
  theme.global.name.value = wantsDark ? 'pixelyDark' : 'pixelyLight'
}

const densityDefaults = computed(() => ({
  global: { density: settingsStore.userSettings?.density ?? 'default' },
}))

watch(() => settingsStore.userSettings?.theme, applyTheme)
prefersDark?.addEventListener('change', () => {
  if ((settingsStore.userSettings?.theme ?? 'system') === 'system') applyTheme()
})

onMounted(async () => {
  window.addEventListener('keydown', handleCommandShortcut)
  if (!profileStore.profile) {
    profileStore.fetchProfile().catch(() => undefined)
  }
  if (!settingsStore.userSettings) {
    await settingsStore.fetchUserSettings().catch(() => undefined)
    applyTheme()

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

const isDark = computed(() => theme.global.name.value === 'pixelyDark')

async function toggleTheme(): Promise<void> {
  const next = isDark.value ? 'light' : 'dark'
  theme.global.name.value = next === 'dark' ? 'pixelyDark' : 'pixelyLight'
  settingsStore.updateUserSettings({ theme: next }).catch(() => undefined)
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
          >Collapse</span>
        </div>
      </template>
    </v-navigation-drawer>

    <v-app-bar>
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
          class="d-flex align-center ga-1"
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
        :title="isDark ? t('common.action.light_mode', 'Light mode') : t('common.action.dark_mode', 'Dark mode')"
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
            <span style="font-size: 20px">{{ currentLocaleFlag() }}</span>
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
                style="font-size: 20px"
                class="mr-3"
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
            {{ authStore.user?.email }}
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
            autofocus
            clearable
            hide-details
            @keydown.enter="commandDestinations[0] && openDestination(commandDestinations[0].to)"
          />
        </v-card-text>

        <v-list
          v-if="commandDestinations.length"
          density="comfortable"
          :aria-label="t('core.nav.title.navigation_destinations', 'Navigation destinations')"
        >
          <v-list-item
            v-for="destination in commandDestinations"
            :key="destination.to"
            :prepend-icon="destination.icon"
            :title="destination.label"
            :subtitle="destination.to"
            @click="openDestination(destination.to)"
          />
        </v-list>
        <v-card-text
          v-else
          class="text-medium-emphasis"
        >
          {{ t('core.nav.msg.empty_search_results', 'No visible navigation destinations match this search.') }}
        </v-card-text>
      </v-card>
    </v-dialog>

    <v-main>
      <v-container fluid>
        <router-view />
      </v-container>
    </v-main>
  </v-defaults-provider>
</template>
