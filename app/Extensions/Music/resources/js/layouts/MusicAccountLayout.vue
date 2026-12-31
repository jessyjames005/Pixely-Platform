<script setup lang="ts">
/**
 * Pixely Music account space: same header, colours and light/dark modes as the
 * public Music site, with a side navigation for favorites, playlists, history
 * and conversions. Profile and security stay in the platform's account pages.
 */
import { computed } from 'vue'
import { RouterLink, RouterView, useRouter } from 'vue-router'
import { PixelyPublicHeader } from '@design-system'
import { extensionAccents } from '@design-system/tokens/design-tokens'
import { useAuthStore } from '@core/auth/store/auth.store'
import { usePublicTheme } from '@shared/composables/usePublicTheme'

const router = useRouter()
const authStore = useAuthStore()
const publicTheme = usePublicTheme()
const isDark = publicTheme.isDark

const headerColor = computed(() => (isDark.value ? '#030303' : extensionAccents.light.music.primary))
const accentColor = computed(() => (isDark.value ? '#ff0033' : extensionAccents.light.music.primary))

interface NavEntry {
  to: string
  icon: string
  key: string
  fallback: string
}

const sections: NavEntry[] = [
  { to: '/pixely-music/account/favorites', icon: 'mdi-heart-outline', key: 'favorites', fallback: 'Favoris' },
  { to: '/pixely-music/account/playlists', icon: 'mdi-playlist-music-outline', key: 'playlists', fallback: 'Playlists' },
  { to: '/pixely-music/account/history', icon: 'mdi-history', key: 'history', fallback: 'Historique' },
  { to: '/pixely-music/account/conversions', icon: 'mdi-download-circle-outline', key: 'conversions', fallback: 'Conversions' },
]

const platformLinks: NavEntry[] = [
  { to: '/account/profile', icon: 'mdi-account-outline', key: 'profile', fallback: 'Profil et sécurité' },
  { to: '/account/preferences', icon: 'mdi-cog-outline', key: 'preferences', fallback: 'Préférences' },
]

async function logout(): Promise<void> {
  await authStore.logout()
  await router.push('/pixely-music')
}
</script>

<template>
  <div
    class="mac"
    :class="{ 'mac--dark': isDark }"
    :style="{ '--music-accent': accentColor }"
    data-testid="music-account"
  >
    <PixelyPublicHeader
      home-to="/pixely-music"
      extension-name="Music"
      :extension-accent="headerColor"
      :show-search="false"
      show-theme-toggle
      :is-dark="isDark"
      :is-authenticated="Boolean(authStore.user)"
      :user-name="authStore.user?.name"
      :user-email="authStore.user?.email"
      @theme-toggle="publicTheme.toggle"
      @login="router.push({ name: 'music.login' })"
      @register="router.push({ name: 'music.register' })"
      @logout="logout"
      @profile="router.push('/account/profile')"
    />

    <div class="mac__body">
      <nav
        class="mac__nav"
        :aria-label="$t('music.ui.account.title', 'Mon compte Pixely Music')"
      >
        <RouterLink
          to="/pixely-music"
          class="mac__link mac__link--back"
        >
          <v-icon
            icon="mdi-arrow-left"
            size="20"
          />
          <span>{{ $t('music.ui.account.back_to_site', 'Retour au site') }}</span>
        </RouterLink>

        <RouterLink
          v-for="entry in sections"
          :key="entry.to"
          :to="entry.to"
          class="mac__link"
          active-class="mac__link--active"
        >
          <v-icon
            :icon="entry.icon"
            size="20"
          />
          <span>{{ $t(`music.ui.account.${entry.key}`, entry.fallback) }}</span>
        </RouterLink>

        <div
          class="mac__divider"
          role="presentation"
        />

        <RouterLink
          v-for="entry in platformLinks"
          :key="entry.to"
          :to="entry.to"
          class="mac__link"
        >
          <v-icon
            :icon="entry.icon"
            size="20"
          />
          <span>{{ $t(`music.ui.account.${entry.key}`, entry.fallback) }}</span>
        </RouterLink>
      </nav>

      <main class="mac__content">
        <RouterView />
      </main>
    </div>
  </div>
</template>

<style scoped>
.mac {
  --mac-bg: #f7f7f9;
  --mac-surface: #ffffff;
  --mac-surface-strong: #e5e7eb;
  --mac-hover: rgba(17, 24, 39, 0.05);
  --mac-border: #e5e7eb;
  --mac-text: #111827;
  --mac-muted: #6b7280;

  min-height: 100vh;
  background: var(--mac-bg);
  color: var(--mac-text);
}

.mac--dark {
  --mac-bg: #030303;
  --mac-surface: #121212;
  --mac-surface-strong: #272727;
  --mac-hover: rgba(255, 255, 255, 0.08);
  --mac-border: rgba(255, 255, 255, 0.12);
  --mac-text: #ffffff;
  --mac-muted: #aaaaaa;

  color-scheme: dark;
}

.mac__body {
  display: grid;
  grid-template-columns: 250px minmax(0, 1fr);
  gap: 24px;
  max-width: 1280px;
  margin: 0 auto;
  padding: 24px;
}

.mac__nav {
  display: flex;
  flex-direction: column;
  gap: 4px;
  align-self: start;
  position: sticky;
  top: 88px;
}

.mac__link {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 14px;
  border-radius: 8px;
  color: var(--mac-text);
  font-weight: 500;
  text-decoration: none;
  transition: background-color 0.15s ease;
}

.mac__link:hover {
  background: var(--mac-hover);
}

.mac__link--back {
  color: var(--mac-muted);
}

.mac__link--active {
  background: var(--mac-surface-strong);
  color: var(--mac-text);
}

.mac__link:focus-visible {
  outline: 2px solid var(--music-accent);
  outline-offset: 2px;
}

.mac__divider {
  height: 1px;
  margin: 10px 4px;
  background: var(--mac-border);
}

.mac__content {
  min-width: 0;
}

@media (max-width: 900px) {
  .mac__body {
    grid-template-columns: minmax(0, 1fr);
    gap: 12px;
    padding: 16px;
  }

  .mac__nav {
    position: static;
    flex-direction: row;
    overflow-x: auto;
    padding-bottom: 4px;
  }

  .mac__link {
    flex: none;
    white-space: nowrap;
  }

  .mac__divider {
    display: none;
  }
}
</style>

<style>
/* Primary actions of the account use the accent of the current mode (not the platform purple). */
.mac .v-btn.mac-accent-btn {
  background-color: var(--music-accent);
  color: #ffffff;
}
</style>
