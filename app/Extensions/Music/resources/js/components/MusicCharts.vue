<script setup lang="ts">
import { onMounted, ref } from 'vue'

export interface ChartEntry { rank: number; title: string; artist: string; image: string | null }

const props = defineProps<{ type: 'albums' | 'tracks'; playing?: string; playFailed?: boolean }>()
const emit = defineEmits<{ pick: [entry: ChartEntry, entries: ChartEntry[]] }>()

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
      <h2 class="mc-title">
        {{ type === 'albums' ? $t('music.ui.title.top_albums', 'Top 50 albums') : $t('music.ui.title.top_tracks', 'Top 50 titres') }}
      </h2>
      <v-select
        v-if="type === 'tracks'"
        v-model="year"
        :items="[{ value: '', title: $t('music.ui.title.chart_now', 'En ce moment') }, ...years.map((y) => ({ value: String(y), title: String(y) }))]"
        :label="$t('music.ui.title.chart_year', 'Année')"
        class="mc-year"
        variant="outlined"
        density="compact"
        hide-details
        @update:model-value="load"
      />
      <v-btn
        v-if="items.length"
        class="mc-play-all"
        color="var(--music-accent)"
        prepend-icon="mdi-play"
        rounded="pill"
        @click="emit('pick', items[0]!, items)"
      >
        {{ $t('music.ui.action.chart_play_all', 'Tout écouter') }}
      </v-btn>
    </header>
    <p class="mc-muted">
      {{ year
        ? $t('music.ui.msg.chart_source_year', 'Source : Last.fm, titres populaires portant le tag de cette année (mondial, pas un classement d’époque).')
        : $t('music.ui.msg.chart_source_now', 'Source : Apple Music, les plus écoutés en France.') }}
    </p>
    <v-alert v-if="playFailed" type="warning" variant="tonal" density="compact" class="mb-3">
      {{ $t('music.ui.msg.chart_play_failed', 'Lecture impossible : aucune vidéo trouvée ou recherche YouTube indisponible.') }}
    </v-alert>
    <v-progress-linear v-if="loading" indeterminate color="var(--music-accent)" />
    <v-alert v-else-if="error" type="info" variant="tonal">
      <template v-if="error === 'year'">
        {{ $t('music.ui.msg.chart_year_unavailable', 'Le filtre par année n’est pas configuré sur ce site.') }}
      </template>
      <template v-else>
        {{ $t('music.ui.msg.chart_failed', 'Classement indisponible pour le moment.') }}
        <v-btn variant="text" @click="load">{{ $t('music.ui.action.chart_retry', 'Réessayer') }}</v-btn>
      </template>
    </v-alert>
    <ol v-else class="mc-list">
      <li v-for="entry in items" :key="entry.rank">
        <button
          type="button"
          class="mc-row"
          :class="{ active: playing === `chart:${entry.artist}:${entry.title}` }"
          @click="emit('pick', entry, items)"
        >
          <span class="mc-rank">{{ entry.rank }}</span>
          <img v-if="entry.image" :src="entry.image" alt="" width="40" height="40" loading="lazy">
          <span v-else class="mc-noimg"><v-icon icon="mdi-music" size="20" /></span>
          <span class="mc-text">
            <strong>{{ entry.title }}</strong>
            <small>{{ entry.artist }}</small>
          </span>
          <v-icon icon="mdi-play" class="mc-play" />
        </button>
      </li>
    </ol>
  </section>
</template>

<style scoped>
.mc-head { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; }
.mc-title { flex: 1; font-size: 1.25rem; font-weight: 700; color: var(--ytm-text); }
.mc-year { max-width: 180px; }
.mc-play-all { font-weight: 700; text-transform: none; }
.mc-muted { color: var(--ytm-muted); font-size: .8125rem; margin: 6px 0 16px; }
.mc-list { list-style: none; padding: 0; background: var(--ytm-surface); border: 1px solid var(--ytm-border); border-radius: 12px; overflow: hidden; }
.mc-list li + li { border-top: 1px solid var(--ytm-border); }
.mc-row { display: flex; align-items: center; gap: 16px; width: 100%; padding: 10px 16px; text-align: left; color: var(--ytm-text); }
.mc-row:hover, .mc-row:focus-visible, .mc-row.active { background: var(--ytm-hover); }
.mc-row.active strong, .mc-row.active .mc-play { color: var(--music-accent); }
.mc-rank { width: 2em; text-align: right; color: var(--ytm-muted); font-size: .8125rem; }
.mc-row img, .mc-noimg { width: 40px; height: 40px; border-radius: 4px; flex: none; display: grid; place-items: center; }
.mc-noimg { background: var(--ytm-hover); }
.mc-text { display: flex; flex: 1; flex-direction: column; min-width: 0; font-size: .875rem; }
.mc-text small { color: var(--ytm-muted); }
.mc-text strong, .mc-text small { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
</style>
