<script setup lang="ts">
/**
 * Pixely Movies Navbar component using the shared PixelyPublicHeader
 * with centralized Movies extension accent tokens.
 */
import { ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import { translate as t } from '@shared/plugins/i18n'
import { PixelyPublicHeader } from '@design-system'
import { useAuthStore } from '@core/auth/store/auth.store'

const emit = defineEmits(['open-wizard'])
const router = useRouter()
const authStore = useAuthStore()
const searchQuery = ref('')

const navLinks = computed(() => [
  { label: t('cinema-movie.public.films', 'Films'), to: '/pixely-movies' },
  { label: t('cinema-movie.public.tv_shows', 'TV Shows'), to: '/pixely-movies' },
  { label: t('cinema-movie.public.people', 'Artistes'), to: '/pixely-movies/people' },
  { label: t('cinema-movie.public.awards', 'Awards'), to: '/pixely-movies' },
  { label: t('cinema-movie.public.more', 'More'), to: '/pixely-movies' },
])
</script>

<template>
  <PixelyPublicHeader
    v-model:search-query="searchQuery"
    home-to="/pixely-movies"
    extension-name="Movies"
    extension-accent="#032541"
    :nav-links="navLinks"
    :is-authenticated="Boolean(authStore.user)"
    :user-name="authStore.user?.name"
    :user-email="authStore.user?.email"
    @login="router.push({ name: 'cinema.login' })"
    @register="router.push({ name: 'cinema.register' })"
    @logout="authStore.logout(); router.push('/pixely-movies')"
    @profile="router.push('/account/profile')"
  >
    <template #actions>
      <button
        class="pixely-movies-icon-btn"
        aria-label="Add Movie"
        title="Ajouter un film"
        @click="emit('open-wizard')"
      >
        <v-icon icon="mdi-plus" />
      </button>
      <button
        class="pixely-movies-icon-btn"
        aria-label="Notifications"
      >
        <v-icon icon="mdi-bell" />
      </button>
    </template>
  </PixelyPublicHeader>
</template>

<style scoped>
.pixely-movies-icon-btn {
  background: none;
  border: none;
  color: #ffffff;
  cursor: pointer;
  font-size: 1.2rem;
  display: flex;
  align-items: center;
  justify-content: center;
}
.pixely-movies-icon-btn:hover {
  opacity: 0.8;
}
</style>
