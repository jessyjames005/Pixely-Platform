<script setup lang="ts">
/**
 * Pixely Movies Navbar component using the shared PixelyPublicHeader
 * with centralized Movies extension accent tokens.
 */
import { ref, computed, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { translate as t } from '@shared/plugins/i18n'
import { PixelyPublicHeader } from '@design-system'
import { useAuthStore } from '@core/auth/store/auth.store'

const emit = defineEmits(['open-wizard'])
const router = useRouter()
const route = useRoute()
const authStore = useAuthStore()
const searchQuery = ref('')

// Keep the header input in sync with the search page (deep links, back/forward).
watch(
  () => route.query.q,
  (value) => {
    searchQuery.value = typeof value === 'string' ? value : ''
  },
  { immediate: true },
)

/** Open the results page for the typed query. */
function goSearch(query: string): void {
  const trimmed = query.trim()
  if (trimmed === '') return
  router.push({ path: '/pixely-movies/search', query: { q: trimmed } })
}

const navLinks = computed(() => [
  { label: t('cinema-movie.cinema-movie.public.films', 'Films'), to: '/pixely-movies' },
  { label: t('cinema-movie.cinema-movie.public.tv_shows', 'TV Shows'), to: '/pixely-movies' },
  { label: t('cinema-movie.cinema-movie.public.people', 'Artistes'), to: '/pixely-movies/people' },
  { label: t('cinema-movie.cinema-movie.public.awards', 'Awards'), to: '/pixely-movies' },
  { label: t('cinema-movie.cinema-movie.public.more', 'More'), to: '/pixely-movies' },
])
</script>

<template>
  <PixelyPublicHeader
    v-model:search-query="searchQuery"
    home-to="/pixely-movies"
    extension-name="Movies"
    extension-accent="#032541"
    :nav-links="navLinks"
    :search-placeholder="t('cinema-movie.cinema-movie.public.search_placeholder', 'Rechercher un film...')"
    @search="goSearch"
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
        :aria-label="$t('cinema-movie.ui.msg.add_movie', 'Add Movie')"
        :title="$t('cinema-movie.ui.msg.add_a_movie', 'Ajouter un film')"
        @click="emit('open-wizard')"
      >
        <v-icon icon="mdi-plus" />
      </button>
      <button
        class="pixely-movies-icon-btn"
        :aria-label="$t('cinema-movie.ui.msg.notifications', 'Notifications')"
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
