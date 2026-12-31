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
import PixelyLanguageSwitcher from './PixelyLanguageSwitcher.vue'

const props = withDefaults(
  defineProps<{
    extensionName: string
    homeTo?: string
    extensionAccent?: string
    navLinks?: Array<{ label: string; to?: string; active?: boolean }>
    showSearch?: boolean
    searchPlaceholder?: string
    searchQuery?: string
    searchSuggestions?: string[]
    isAuthenticated?: boolean
    userName?: string
    userEmail?: string
    userAvatar?: string
    userLoading?: boolean
  }>(),
  {
    extensionAccent: '#032541',
    homeTo: '/',
    navLinks: () => [],
    showSearch: true,
    searchPlaceholder: undefined,
    searchQuery: '',
    searchSuggestions: () => [],
    isAuthenticated: false,
    userName: '',
    userEmail: '',
    userAvatar: '',
    userLoading: false,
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

// Autocomplete: open while the field is focused; arrows pick, Enter searches.
const suggestOpen = ref(false)
const highlighted = ref(-1)
watch(() => props.searchSuggestions, () => { highlighted.value = -1 })

function submitSearch(): void {
  suggestOpen.value = false
  emit('search', localQuery.value.trim())
}

function chooseSuggestion(value: string): void {
  localQuery.value = value
  submitSearch()
}

function onSearchKey(event: KeyboardEvent): void {
  const count = props.searchSuggestions.length
  if (event.key === 'Escape') {
    suggestOpen.value = false
  } else if ((event.key === 'ArrowDown' || event.key === 'ArrowUp') && count) {
    event.preventDefault()
    suggestOpen.value = true
    const step = event.key === 'ArrowDown' ? 1 : -1
    highlighted.value = highlighted.value < 0 && step < 0 ? count - 1 : (highlighted.value + step + count) % count
  } else if (event.key === 'Enter') {
    const choice = suggestOpen.value ? props.searchSuggestions[highlighted.value] : undefined
    if (choice) chooseSuggestion(choice)
    else submitSearch()
  }
}

// The language switcher applies the locale app-wide; parents may still react to it.
function onLanguageChange(code: string): void {
  emit('language-change', code)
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
          <div class="pixely-search-combo">
            <input
              v-model="localQuery"
              type="search"
              class="pixely-search-input"
              autocomplete="off"
              role="combobox"
              aria-autocomplete="list"
              :aria-expanded="suggestOpen && props.searchSuggestions.length > 0"
              :placeholder="searchPlaceholderText"
              :aria-label="searchPlaceholderText"
              @input="suggestOpen = true"
              @focus="suggestOpen = true"
              @blur="suggestOpen = false"
              @keydown="onSearchKey"
            >
            <ul
              v-if="suggestOpen && props.searchSuggestions.length"
              class="pixely-search-suggestions"
              role="listbox"
            >
              <li
                v-for="(item, i) in props.searchSuggestions.slice(0, 10)"
                :key="item"
                role="option"
                :aria-selected="i === highlighted"
                @mousedown.prevent="chooseSuggestion(item)"
                @mouseenter="highlighted = i"
              >
                <v-icon icon="mdi-magnify" size="18" />
                <span>{{ item }}</span>
              </li>
            </ul>
          </div>
        </div>
      </div>

      <div class="pixely-public-header__right">
        <slot name="actions" />

        <PixelyLanguageSwitcher @change="onLanguageChange" />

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

.pixely-search-combo { position: relative; flex: 1; min-width: 0; display: flex; }
.pixely-search-combo .pixely-search-input { width: 100%; }
.pixely-search-suggestions { position: absolute; top: calc(100% + 10px); left: 0; right: 0; z-index: 2400; list-style: none; margin: 0; padding: 6px 0; border-radius: 12px; background: rgb(var(--v-theme-surface)); color: rgb(var(--v-theme-on-surface)); border: 1px solid rgba(var(--v-border-color), var(--v-border-opacity)); box-shadow: 0 8px 24px rgba(var(--v-theme-on-surface), .18); }
.pixely-search-suggestions li { display: flex; align-items: center; gap: 12px; padding: 9px 16px; cursor: pointer; text-align: left; }
.pixely-search-suggestions li[aria-selected='true'] { background: rgba(var(--v-theme-on-surface), .08); }
</style>
