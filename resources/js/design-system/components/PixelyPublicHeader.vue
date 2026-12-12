<script setup lang="ts">
/**
 * Pixely Design System — Shared Public Header component.
 * Reusable header for public extensions (Movies, Music, Gallery, etc.)
 * integrating Pixely branding, extension name, accent colors, navigation,
 * search, language selector, and authentication/user account menu.
 */
import { ref, computed, watch } from 'vue'
import { RouterLink } from 'vue-router'
import PixelyLogo from './PixelyLogo.vue'
import { translate as t } from '@shared/plugins/i18n'
import { PUBLIC_LOCALES, useI18nStore } from '@shared/store/i18n.store'

const props = withDefaults(
  defineProps<{
    extensionName: string
    homeTo?: string
    extensionAccent?: string
    navLinks?: Array<{ label: string; to?: string; active?: boolean }>
    showSearch?: boolean
    searchPlaceholder?: string
    searchQuery?: string
    isAuthenticated?: boolean
    userName?: string
    userEmail?: string
    userAvatar?: string
    userLoading?: boolean
    /** Optional label override; by default the active locale is shown. */
    language?: string
  }>(),
  {
    extensionAccent: '#032541',
    homeTo: '/',
    navLinks: () => [],
    showSearch: true,
    searchPlaceholder: undefined,
    searchQuery: '',
    isAuthenticated: false,
    userName: '',
    userEmail: '',
    userAvatar: '',
    userLoading: false,
    language: undefined,
  },
)

const emit = defineEmits<{
  (e: 'update:searchQuery', val: string): void
  (e: 'search', val: string): void
  (e: 'login'): void
  (e: 'register'): void
  (e: 'logout'): void
  (e: 'profile'): void
  (e: 'language-change', code: string): void
}>()

const mobileMenuOpen = ref(false)
const accountMenuOpen = ref(false)
// Match each public extension with its transparent, light-on-accent identity logo.
const extensionLogo = computed(() => {
  const logos: Record<string, string> = {
    movies: '/brand/extensions/movies/logo-dark.svg',
    music: '/brand/extensions/music/logo-dark.svg',
    converter: '/brand/extensions/media-converter/logo-dark.svg',
  }

  return logos[props.extensionName.trim().toLowerCase()] ?? null
})

// Keep our own copy of the query so search also works when the parent does not bind v-model.
const internalQuery = ref(props.searchQuery)
watch(() => props.searchQuery, (value) => {
  internalQuery.value = value
})
const localQuery = computed({
  get: () => internalQuery.value,
  set: (val: string) => {
    internalQuery.value = val
    emit('update:searchQuery', val)
  },
})

const searchPlaceholderText = computed(() => props.searchPlaceholder ?? t('core.ui_design.msg.search', 'Rechercher...'))

function submitSearch(): void {
  emit('search', localQuery.value.trim())
}

// Language switcher shared by every public site: applies the locale app-wide and remembers it.
const i18n = useI18nStore()
const currentLanguage = computed(() => props.language ?? i18n.locale.toUpperCase())

async function changeLanguage(code: string): Promise<void> {
  if (code === i18n.locale) return
  try {
    await i18n.setLocale(code)
    emit('language-change', code)
  } catch {
    // The catalog could not be loaded; keep the current language.
  }
}
</script>

<template>
  <header
    class="pixely-public-header"
    :style="{ backgroundColor: props.extensionAccent }"
    role="banner"
  >
    <div class="pixely-public-header__inner">
      <div class="pixely-public-header__left">
        <RouterLink
          :to="props.homeTo"
          class="pixely-public-header__brand"
        >
          <img
            v-if="extensionLogo"
            class="pixely-public-header__logo"
            :src="extensionLogo"
            :alt="`Pixely ${props.extensionName}`"
            width="148"
            height="40"
          >
          <PixelyLogo
            v-else
            class="pixely-public-header__logo"
            variant="white"
            width="148"
            height="40"
            alt="Pixely Platform"
          />
          <span
            v-if="props.extensionName"
            class="pixely-extension-badge"
          >{{ props.extensionName }}</span>
        </RouterLink>

        <nav class="pixely-public-header__nav hidden-sm-down">
          <slot name="nav">
            <template
              v-for="(link, i) in props.navLinks"
              :key="i"
            >
              <RouterLink
                v-if="link.to"
                :to="link.to"
                class="pixely-nav-link"
                :class="{ active: link.active }"
              >
                {{ link.label }}
              </RouterLink>
            </template>
          </slot>
        </nav>
      </div>

      <div
        v-if="props.showSearch"
        class="pixely-public-header__center"
      >
        <div class="pixely-public-search">
          <button
            type="button"
            class="pixely-search-submit"
            :aria-label="searchPlaceholderText"
            @click="submitSearch"
          >
            <v-icon
              icon="mdi-magnify"
              size="18"
              class="search-icon"
            />
          </button>
          <input
            v-model="localQuery"
            type="search"
            class="pixely-search-input"
            :placeholder="searchPlaceholderText"
            :aria-label="searchPlaceholderText"
            @keyup.enter="submitSearch"
          >
        </div>
      </div>

      <div class="pixely-public-header__right">
        <slot name="actions" />

        <v-menu location="bottom end">
          <template #activator="{ props: languageMenuProps }">
            <button
              v-bind="languageMenuProps"
              type="button"
              class="pixely-lang-badge pixely-lang-btn"
              aria-label="Langue / Language"
              data-testid="public-language-switch"
            >
              {{ currentLanguage }}
              <v-icon
                icon="mdi-chevron-down"
                size="14"
              />
            </button>
          </template>
          <v-list
            density="compact"
            min-width="160"
          >
            <v-list-item
              v-for="locale in PUBLIC_LOCALES"
              :key="locale.code"
              :active="locale.code === i18n.locale"
              @click="changeLanguage(locale.code)"
            >
              <template #prepend>
                <span class="pixely-lang-flag">{{ locale.flag }}</span>
              </template>
              <v-list-item-title>{{ locale.label }}</v-list-item-title>
              <template #append>
                <v-icon
                  v-if="locale.code === i18n.locale"
                  icon="mdi-check"
                  size="small"
                />
              </template>
            </v-list-item>
          </v-list>
        </v-menu>

        <template v-if="props.isAuthenticated">
          <v-menu
            v-model="accountMenuOpen"
            location="bottom end"
          >
            <template #activator="{ props: menuProps }">
              <button
                v-bind="menuProps"
                class="pixely-user-avatar-btn"
                :aria-label="$t('core.ui_design.msg.compte_utilisateur', 'User account')"
              >
                <img
                  v-if="props.userAvatar"
                  :src="props.userAvatar"
                  class="avatar-img"
                  alt="Avatar"
                >
                <span
                  v-else
                  class="avatar-initials"
                >{{ (props.userName || 'U').charAt(0).toUpperCase() }}</span>
              </button>
            </template>
            <v-card
              min-width="220"
              class="pa-2"
            >
              <div v-if="props.userLoading" class="px-3 py-3 text-center text-caption text-medium-emphasis">
                {{ $t('core.ui_design.msg.loading', 'Chargement...') }}
              </div>
              <div v-else class="px-3 py-2 border-b mb-1">
                <div class="font-weight-bold text-subtitle-2 text-truncate">
                  {{ props.userName || 'Utilisateur' }}
                </div>
                <div v-if="props.userEmail" class="text-caption text-medium-emphasis text-truncate">
                  {{ props.userEmail }}
                </div>
              </div>
              <v-list density="compact">
                <v-list-item
                  @click="emit('profile')"
                  tabindex="0"
                  :aria-label="$t('core.ui_design.msg.my_profile', 'Mon profil')"
                >
                  <template #prepend>
                    <v-icon
                      icon="mdi-account-outline"
                      size="small"
                    />
                  </template>
                  <v-list-item-title>{{ t?.('core.profile.action.my_profile', 'My Profile') ?? 'Mon profil' }}</v-list-item-title>
                </v-list-item>
                <v-divider class="my-1" />
                <v-list-item
                  class="text-error"
                  @click="emit('logout')"
                  tabindex="0"
                  :aria-label="$t('core.ui_design.msg.log_out', 'Déconnexion')"
                >
                  <template #prepend>
                    <v-icon
                      icon="mdi-logout"
                      size="small"
                      color="error"
                    />
                  </template>
                  <v-list-item-title>{{ t?.('core.auth.action.logout', 'Logout') ?? 'Déconnexion' }}</v-list-item-title>
                </v-list-item>
              </v-list>
            </v-card>
          </v-menu>
        </template>
        <template v-else>
          <v-btn
            variant="text"
            size="small"
            class="pixely-btn-login text-white"
            @click="emit('login')"
          >
            {{ t('core.auth.action.sign_in', 'Connexion') }}
          </v-btn>
          <v-btn
            variant="tonal"
            size="small"
            class="pixely-btn-signup"
            @click="emit('register')"
          >
            {{ t('core.auth.action.register', "S'inscrire") }}
          </v-btn>
        </template>

        <button
          class="pixely-mobile-menu-toggle hidden-md-and-up"
          :aria-label="$t('core.ui_design.msg.afficher_masquer_le_menu', 'Toggle menu')"
          @click="mobileMenuOpen = !mobileMenuOpen"
        >
          <v-icon :icon="mobileMenuOpen ? 'mdi-close' : 'mdi-menu'" />
        </button>
      </div>
    </div>

    <!-- Mobile Navigation Drawer / Dropdown -->
    <div
      v-if="mobileMenuOpen"
      class="pixely-mobile-dropdown"
      :style="{ backgroundColor: props.extensionAccent }"
    >
      <nav class="pixely-mobile-nav">
        <template
          v-for="(link, i) in props.navLinks"
          :key="i"
        >
          <RouterLink
            v-if="link.to"
            :to="link.to"
            class="pixely-mobile-link"
            @click="mobileMenuOpen = false"
          >
            {{ link.label }}
          </RouterLink>
        </template>
      </nav>
    </div>
  </header>
</template>

<style scoped>
.pixely-public-header {
  color: #ffffff;
  padding: 0 24px;
  height: 64px;
  display: flex;
  align-items: center;
  position: sticky;
  top: 0;
  z-index: 100;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.12);
}
.pixely-public-header__inner {
  max-width: 1400px;
  width: 100%;
  margin: 0 auto;
  display: flex;
  justify-content: space-between;
  align-items: center;
}
.pixely-public-header__left,
.pixely-public-header__right {
  display: flex;
  align-items: center;
  gap: 20px;
}
.pixely-public-header__brand {
  display: flex;
  align-items: center;
  gap: 12px;
  text-decoration: none;
  color: #ffffff;
  font-weight: 800;
  font-size: 1.25rem;
}
.pixely-public-header__logo {
  flex: 0 0 auto;
  width: 148px;
  height: 40px;
}
.pixely-extension-badge {
  font-size: 0.85rem;
  font-weight: 600;
  opacity: 0.85;
  padding-left: 6px;
  border-left: 1px solid rgba(255, 255, 255, 0.3);
}
.pixely-public-header__nav {
  display: flex;
  gap: 16px;
  margin-left: 24px;
}
.pixely-nav-link {
  color: rgba(255, 255, 255, 0.85);
  text-decoration: none;
  font-weight: 600;
  font-size: 0.95rem;
  transition: color 0.2s;
}
.pixely-nav-link:hover,
.pixely-nav-link.active {
  color: #ffffff;
}
.pixely-public-header__center {
  flex: 1;
  max-width: 400px;
  margin: 0 24px;
}
.pixely-public-search {
  display: flex;
  align-items: center;
  background: rgba(255, 255, 255, 0.12);
  border-radius: 8px;
  padding: 6px 12px;
  gap: 8px;
  border: 1px solid rgba(255, 255, 255, 0.15);
}
.pixely-search-input {
  background: none;
  border: none;
  color: #ffffff;
  outline: none;
  width: 100%;
  font-size: 0.9rem;
}
.pixely-search-input::placeholder {
  color: rgba(255, 255, 255, 0.6);
}
.pixely-lang-badge {
  border: 1px solid rgba(255, 255, 255, 0.4);
  border-radius: 4px;
  padding: 2px 6px;
  font-size: 0.75rem;
  font-weight: 700;
}
.pixely-lang-btn {
  display: inline-flex;
  align-items: center;
  gap: 2px;
  background: transparent;
  color: #ffffff;
  cursor: pointer;
}
.pixely-lang-btn:hover,
.pixely-lang-btn:focus-visible {
  background: rgba(255, 255, 255, 0.15);
}
.pixely-lang-flag {
  margin-right: 8px;
}
.pixely-search-submit {
  display: inline-flex;
  background: none;
  border: none;
  padding: 0;
  color: inherit;
  cursor: pointer;
}
.pixely-user-avatar-btn {
  background: #be123c;
  color: #ffffff;
  width: 32px;
  height: 32px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  font-size: 0.9rem;
  border: none;
  cursor: pointer;
}
.avatar-img {
  width: 100%;
  height: 100%;
  border-radius: 50%;
  object-fit: cover;
}
.pixely-mobile-menu-toggle {
  background: none;
  border: none;
  color: #ffffff;
  font-size: 1.5rem;
  cursor: pointer;
}

@media (max-width: 700px) {
  .pixely-public-header { padding-inline: 14px; }
  .pixely-public-header__logo { width: 124px; height: auto; }
  .pixely-public-header__left,
  .pixely-public-header__right { gap: 10px; }
  .pixely-extension-badge { font-size: .75rem; }
}
.pixely-mobile-dropdown {
  position: absolute;
  top: 64px;
  left: 0;
  right: 0;
  padding: 16px 24px;
  box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
  z-index: 99;
}
.pixely-mobile-nav {
  display: flex;
  flex-direction: column;
  gap: 12px;
}
.pixely-mobile-link {
  color: #ffffff;
  text-decoration: none;
  font-weight: 600;
  font-size: 1.05rem;
}
</style>
