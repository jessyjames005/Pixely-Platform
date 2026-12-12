<script setup lang="ts">
/**
 * Pixely Movies search results: queries the TMDB proxy for the term in the URL (?q=)
 * and lists matching films with a "load more" pagination.
 */
import { computed, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { translate as t } from '@shared/plugins/i18n'
import TmdbMovieCard from './TmdbMovieCard.vue'

interface MovieResult {
  id: number | string
  title: string
  release_date?: string
  poster_path?: string | null
  vote_average?: number
}

const route = useRoute()
const query = computed(() => (typeof route.query.q === 'string' ? route.query.q.trim() : ''))

const results = ref<MovieResult[]>([])
const page = ref(1)
const totalPages = ref(1)
const totalResults = ref(0)
const loading = ref(false)
const failed = ref(false)
let requestId = 0

/** Fetch one page; older responses are ignored when the query changed meanwhile. */
async function load(reset: boolean): Promise<void> {
  if (query.value === '') {
    results.value = []
    totalResults.value = 0
    return
  }

  const current = ++requestId
  if (reset) {
    results.value = []
    page.value = 1
  }
  loading.value = true
  failed.value = false

  try {
    const res = await fetch(
      `/api/v1/public/tmdb/search?query=${encodeURIComponent(query.value)}&page=${page.value}`,
      { headers: { Accept: 'application/json' } },
    )
    if (!res.ok) throw new Error(String(res.status))
    const data = await res.json()
    if (current !== requestId) return

    const batch: MovieResult[] = data.results ?? []
    results.value = reset ? batch : [...results.value, ...batch]
    totalPages.value = Number(data.total_pages ?? 1)
    totalResults.value = Number(data.total_results ?? results.value.length)
  } catch {
    if (current === requestId) failed.value = true
  } finally {
    if (current === requestId) loading.value = false
  }
}

function loadMore(): void {
  if (loading.value || page.value >= totalPages.value) return
  page.value += 1
  void load(false)
}

watch(query, () => load(true), { immediate: true })
</script>

<template>
  <section class="pixely-movies-search">
    <h1 class="pixely-movies-search__title">
      {{ query
        ? t('cinema-movie.cinema-movie.public.search_results_for', 'Résultats pour « :query »', { query })
        : t('cinema-movie.cinema-movie.public.search', 'Rechercher') }}
    </h1>

    <p
      v-if="!query"
      class="pixely-movies-search__state"
    >
      {{ t('cinema-movie.cinema-movie.public.search_enter_query', 'Saisissez un titre dans la barre de recherche.') }}
    </p>

    <p
      v-else-if="failed"
      class="pixely-movies-search__state"
      role="alert"
    >
      {{ t('cinema-movie.cinema-movie.public.search_error', 'La recherche est momentanément indisponible.') }}
    </p>

    <template v-else>
      <p
        v-if="!loading && results.length > 0"
        class="pixely-movies-search__count"
      >
        {{ t('cinema-movie.cinema-movie.public.search_results_count', ':count résultats', { count: totalResults }) }}
      </p>

      <p
        v-if="!loading && results.length === 0"
        class="pixely-movies-search__state"
      >
        {{ t('cinema-movie.cinema-movie.public.search_empty', 'Aucun film trouvé pour cette recherche.') }}
      </p>

      <div class="pixely-movies-search__grid">
        <TmdbMovieCard
          v-for="movie in results"
          :id="String(movie.id)"
          :key="movie.id"
          :title="movie.title"
          :release-date="movie.release_date"
          :poster-url="movie.poster_path ? `https://image.tmdb.org/t/p/w500${movie.poster_path}` : 'https://picsum.photos/300/450'"
          :vote-average="movie.vote_average ?? null"
        />
      </div>

      <p
        v-if="loading"
        class="pixely-movies-search__state"
      >
        …
      </p>

      <button
        v-if="!loading && page < totalPages"
        type="button"
        class="pixely-movies-search__more"
        @click="loadMore"
      >
        {{ t('cinema-movie.cinema-movie.public.load_more', 'Voir plus') }}
      </button>
    </template>
  </section>
</template>

<style scoped>
.pixely-movies-search {
  max-width: 1400px;
  margin: 0 auto;
  padding: 32px 40px 64px;
  min-height: 60vh;
}
.pixely-movies-search__title {
  font-size: 1.75rem;
  font-weight: 700;
  color: #032541;
  margin-bottom: 4px;
}
.pixely-movies-search__count,
.pixely-movies-search__state {
  color: #64748b;
  margin: 8px 0 20px;
}
.pixely-movies-search__grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
  gap: 24px;
}
.pixely-movies-search__more {
  display: block;
  margin: 32px auto 0;
  background: #01b4e4;
  color: #ffffff;
  border: none;
  border-radius: 8px;
  padding: 10px 28px;
  font-weight: 700;
  cursor: pointer;
}
.pixely-movies-search__more:hover {
  opacity: 0.9;
}
@media (max-width: 700px) {
  .pixely-movies-search {
    padding-inline: 16px;
  }
}
</style>
