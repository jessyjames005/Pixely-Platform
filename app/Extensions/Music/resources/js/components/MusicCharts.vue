<script setup lang="ts">
import { onMounted, ref } from 'vue'

export interface ChartEntry { rank: number; title: string; artist: string; image: string | null }

const props = defineProps<{ type: 'albums' | 'tracks' }>()
const emit = defineEmits<{ pick: [entry: ChartEntry] }>()

const currentYear = new Date().getFullYear()
const years = Array.from({ length: currentYear - 1969 }, (_, i) => currentYear - i)
const year = ref('')
const items = ref<ChartEntry[]>([])
const loading = ref(true)
const error = ref<'' | 'failed' | 'year'>('')
let request = 0

async function load(): Promise<void> {
  const id = ++request
  loading.value = true
  error.value = ''
  items.value = []
  try {
    const query = year.value ? `?year=${year.value}` : ''
    const res = await fetch(`/api/v1/public/music/charts/${props.type}${query}`, { headers: { Accept: 'application/json' } })
    const body = await res.json()
    if (id !== request) return
    if (res.ok) items.value = body.data
    else error.value = body.code === 'year_filter_unavailable' ? 'year' : 'failed'
  } catch {
    if (id === request) error.value = 'failed'
  } finally {
    if (id === request) loading.value = false
  }
}

onMounted(load)
</script>

<template>
  <section class="mc">
    <header class="mc-head">
      <h2>
        {{ type === 'albums' ? $t('music.ui.title.top_albums', 'Top 50 albums') : $t('music.ui.title.top_tracks', 'Top 50 titres') }}
      </h2>
      <select
        v-if="type === 'tracks'"
        v-model="year"
        :aria-label="$t('music.ui.title.chart_year', 'Année')"
        @change="load"
      >
        <option value="">{{ $t('music.ui.title.chart_now', 'En ce moment') }}</option>
        <option v-for="y in years" :key="y" :value="String(y)">{{ y }}</option>
      </select>
    </header>
    <p class="mc-source">
      {{ year
        ? $t('music.ui.msg.chart_source_year', 'Source : Last.fm, titres populaires portant le tag de cette année (mondial, pas un classement d’époque).')
        : $t('music.ui.msg.chart_source_now', 'Source : Apple Music, les plus écoutés en France.') }}
    </p>
    <p v-if="loading" role="status">{{ $t('music.ui.msg.chart_loading', 'Chargement du classement…') }}</p>
    <div v-else-if="error" role="alert">
      <p v-if="error === 'year'">{{ $t('music.ui.msg.chart_year_unavailable', 'Le filtre par année n’est pas configuré sur ce site.') }}</p>
      <template v-else>
        <p>{{ $t('music.ui.msg.chart_failed', 'Classement indisponible pour le moment.') }}</p>
        <button type="button" class="mc-retry" @click="load">{{ $t('music.ui.action.chart_retry', 'Réessayer') }}</button>
      </template>
    </div>
    <ol v-else class="mc-list">
      <li v-for="entry in items" :key="entry.rank">
        <button type="button" class="mc-row" @click="emit('pick', entry)">
          <span class="mc-rank">{{ entry.rank }}</span>
          <img v-if="entry.image" :src="entry.image" alt="" width="48" height="48" loading="lazy">
          <span v-else class="mc-noimg" aria-hidden="true">♪</span>
          <span class="mc-text">
            <strong>{{ entry.title }}</strong>
            <small>{{ entry.artist }}</small>
          </span>
        </button>
      </li>
    </ol>
  </section>
</template>

<style scoped>
.mc-head { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; justify-content: space-between; }
.mc-head select { padding: 6px 12px; border: 1px solid currentColor; border-radius: 8px; background: transparent; color: inherit; }
.mc-head option { color: #111; background: #fff; }
.mc-source { opacity: .7; font-size: .85rem; margin: 4px 0 16px; }
.mc-list { list-style: none; padding: 0; display: grid; grid-template-columns: repeat(auto-fill, minmax(min(320px, 100%), 1fr)); gap: 4px 24px; }
.mc-row { display: flex; align-items: center; gap: 12px; width: 100%; padding: 8px; border-radius: 8px; text-align: left; color: inherit; }
.mc-row:hover, .mc-row:focus-visible { background: rgba(127, 127, 127, .15); }
.mc-rank { width: 2em; text-align: right; opacity: .7; }
.mc-row img, .mc-noimg { width: 48px; height: 48px; border-radius: 4px; flex: none; display: grid; place-items: center; }
.mc-noimg { background: rgba(127, 127, 127, .2); }
.mc-text { display: flex; flex-direction: column; min-width: 0; }
.mc-text strong, .mc-text small { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.mc-retry { text-decoration: underline; color: inherit; }
</style>
