<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'

interface Station { id: string; name: string; stream: string; logo: string | null; homepage: string | null; tags: string[] }
interface Title { title: string; at: string; image: string | null; album: string | null; year: string | null; genre: string | null }
interface Now { current: Title | null; history: Title[]; top: { title: string; plays: number }[] }
interface Podcast { title: string; author: string; image: string | null; url: string }

const props = defineProps<{ otherPlaying: boolean; search: string; active: boolean }>()
const emit = defineEmits<{ start: []; open: [] }>()

const PER_PAGE = 30
const stations = ref<Station[]>([])
const loading = ref(true)
const failed = ref(false)
const page = ref(1)
const selected = ref<Station | null>(null)
const playing = ref<Station | null>(null)
const playError = ref(false)
const volume = ref(80)
const tab = ref('history')
const now = ref<Now>({ current: null, history: [], top: [] })
const podcasts = ref<Podcast[]>([])
const audio = ref<HTMLAudioElement | null>(null)
let timer = 0

const filtered = computed(() => {
  const term = props.search.trim().toLowerCase()
  return term
    ? stations.value.filter((s) => `${s.name} ${s.tags.join(' ')}`.toLowerCase().includes(term))
    : stations.value
})
const pages = computed(() => Math.max(1, Math.ceil(filtered.value.length / PER_PAGE)))
const visible = computed(() => filtered.value.slice((page.value - 1) * PER_PAGE, page.value * PER_PAGE))

async function get(path: string): Promise<any> {
  const res = await fetch(`/api/v1/public/music/radios${path}`, { headers: { Accept: 'application/json' } })
  if (!res.ok) throw new Error()
  return (await res.json()).data
}

async function load(): Promise<void> {
  loading.value = true
  failed.value = false
  try {
    stations.value = await get('')
  } catch {
    failed.value = true
  } finally {
    loading.value = false
  }
}

async function refresh(): Promise<void> {
  const station = selected.value
  if (!station || !props.active) return
  const data = await get(`/${encodeURIComponent(station.id)}/now`).catch(() => null)
  if (data && selected.value?.id === station.id) now.value = data
}

async function open(station: Station): Promise<void> {
  selected.value = station
  now.value = { current: null, history: [], top: [] }
  podcasts.value = []
  tab.value = 'history'
  if (playing.value?.id !== station.id) void play(station)
  void refresh()
  const found = await get(`/${encodeURIComponent(station.id)}/podcasts`).catch(() => [])
  if (selected.value?.id === station.id) podcasts.value = found
}

function stop(): void {
  playing.value = null
  audio.value?.pause()
  audio.value?.removeAttribute('src')
}

async function play(station: Station): Promise<void> {
  const player = audio.value
  if (!player) return
  stop()
  playError.value = false
  emit('start')
  playing.value = station
  player.src = station.stream
  player.volume = volume.value / 100
  try {
    await player.play()
  } catch {
    if (playing.value?.id !== station.id) return
    stop()
    playError.value = true
  }
}

const time = (iso: string): string => new Date(iso).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })

watch(volume, (value) => { if (audio.value) audio.value.volume = value / 100 })
watch(() => props.search, () => {
  page.value = 1
  if (props.search.trim()) selected.value = null
})
watch(() => props.otherPlaying, (value) => { if (value) stop() })
onMounted(() => {
  void load()
  timer = window.setInterval(refresh, 20000)
})
onBeforeUnmount(() => {
  window.clearInterval(timer)
  stop()
})
defineExpose({ stop })
</script>

<template>
  <section class="mr">
    <audio ref="audio" />

    <!-- The radio keeps playing on other tabs: leave a way to stop it. -->
    <Teleport to="body">
      <v-chip
        v-if="playing && !active"
        class="mr-float"
        color="primary"
        variant="flat"
        prepend-icon="mdi-radio"
        closable
        @click="emit('open')"
        @click:close="stop"
      >
        {{ playing.name }}
      </v-chip>
    </Teleport>

    <v-alert v-if="playError" type="warning" variant="tonal" class="mb-3">
      {{ $t('music.ui.msg.radio_play_failed', 'Ce flux ne peut pas être lu.') }}
    </v-alert>
    <v-progress-linear v-if="loading" indeterminate color="var(--music-accent)" />
    <v-alert v-else-if="failed" type="info" variant="tonal">
      {{ $t('music.ui.msg.radio_failed', 'Radios indisponibles pour le moment.') }}
      <v-btn variant="text" @click="load">{{ $t('music.ui.action.chart_retry', 'Réessayer') }}</v-btn>
    </v-alert>

    <template v-else-if="selected">
      <v-btn variant="text" prepend-icon="mdi-arrow-left" @click="selected = null">
        {{ $t('music.ui.action.radio_back', 'Toutes les radios') }}
      </v-btn>
      <v-card class="my-3 pa-4" variant="outlined">
        <div class="d-flex flex-wrap align-center ga-4">
          <v-avatar rounded="lg" size="96">
            <img v-if="selected.logo" :src="selected.logo" alt="" width="96" height="96" referrerpolicy="no-referrer">
            <v-icon v-else icon="mdi-radio" size="48" />
          </v-avatar>
          <div class="mr-info">
            <h2 class="text-h5">{{ selected.name }}</h2>
            <p class="mr-muted">{{ selected.tags.join(' · ') }}</p>
            <p v-if="now.current" role="status">{{ now.current.title }}</p>
          </div>
          <v-btn
            :icon="playing?.id === selected.id ? 'mdi-stop' : 'mdi-play'"
            color="var(--music-accent)"
            size="large"
            :aria-label="$t('music.ui.action.radio_toggle', 'Lecture ou arrêt')"
            @click="playing?.id === selected.id ? stop() : play(selected)"
          />
          <v-slider v-model="volume" class="mr-volume" :min="0" :max="100" prepend-icon="mdi-volume-high" hide-details />
        </div>
      </v-card>

      <v-tabs v-model="tab" color="var(--music-accent)" show-arrows>
        <v-tab value="history">{{ $t('music.ui.title.radio_history', 'Titres diffusés') }}</v-tab>
        <v-tab value="top">{{ $t('music.ui.title.radio_top', 'Top des titres') }}</v-tab>
        <v-tab value="podcasts">{{ $t('music.ui.title.radio_podcasts', 'Podcasts') }}</v-tab>
        <v-tab value="frequencies">{{ $t('music.ui.title.radio_frequencies', 'Fréquences') }}</v-tab>
      </v-tabs>

      <v-list v-if="tab === 'history'" lines="two">
        <v-list-item
          v-for="item in now.history"
          :key="item.at + item.title"
          :title="item.title"
          :subtitle="[time(item.at), item.album, item.year, item.genre].filter(Boolean).join(' · ')"
        >
          <template #prepend>
            <v-avatar rounded="sm" size="48">
              <v-img v-if="item.image" :src="item.image" alt="" />
              <v-icon v-else icon="mdi-music" />
            </v-avatar>
          </template>
        </v-list-item>
        <v-list-item v-if="!now.history.length" :subtitle="$t('music.ui.msg.radio_no_history', 'Aucun titre relevé pour le moment : certaines radios n’en publient pas.')" />
      </v-list>

      <template v-else-if="tab === 'top'">
        <p class="mr-muted my-2">{{ $t('music.ui.msg.radio_top_note', 'D’après les titres relevés sur ce site pendant les 7 derniers jours.') }}</p>
        <v-list>
          <v-list-item v-for="(item, i) in now.top" :key="item.title" :title="`${i + 1}. ${item.title}`" :subtitle="`× ${item.plays}`" />
        </v-list>
      </template>

      <v-list v-else-if="tab === 'podcasts'" lines="two">
        <v-list-item
          v-for="podcast in podcasts"
          :key="podcast.url"
          :title="podcast.title"
          :subtitle="podcast.author"
          :href="podcast.url"
          target="_blank"
          rel="noopener noreferrer"
          append-icon="mdi-open-in-new"
        >
          <template #prepend>
            <v-avatar rounded="sm" size="48"><v-img v-if="podcast.image" :src="podcast.image" alt="" /></v-avatar>
          </template>
        </v-list-item>
        <v-list-item v-if="!podcasts.length" :subtitle="$t('music.ui.msg.radio_no_podcast', 'Aucun podcast trouvé.')" />
      </v-list>

      <v-alert v-else type="info" variant="tonal" class="mt-3">
        {{ $t('music.ui.msg.radio_no_frequency', 'Les fréquences par ville ne sont pas encore disponibles.') }}
        <v-btn v-if="selected.homepage" variant="text" :href="selected.homepage" target="_blank" rel="noopener noreferrer">
          {{ $t('music.ui.action.radio_site', 'Site de la radio') }}
        </v-btn>
      </v-alert>
    </template>

    <template v-else>
      <h2 class="text-h5 mb-4">{{ $t('music.ui.title.radios', 'Radios') }} ({{ filtered.length }})</h2>
      <p v-if="!visible.length">{{ $t('music.ui.msg.radio_none', 'Aucune radio trouvée.') }}</p>
      <v-row dense>
        <v-col v-for="station in visible" :key="station.id" cols="4" sm="3" md="2">
          <v-card class="text-center pa-3 h-100" variant="outlined" @click="open(station)">
            <v-avatar rounded="lg" size="80">
              <img v-if="station.logo" :src="station.logo" alt="" width="80" height="80" loading="lazy" referrerpolicy="no-referrer">
              <v-icon v-else icon="mdi-radio" size="40" />
            </v-avatar>
            <p class="mr-name mt-2">{{ station.name }}</p>
          </v-card>
        </v-col>
      </v-row>
      <v-pagination v-if="pages > 1" v-model="page" :length="pages" :total-visible="7" class="mt-4" />
    </template>
  </section>
</template>

<style scoped>
.mr { color: var(--ytm-text); }
.mr-info { flex: 1; min-width: 200px; }
.mr-volume { max-width: 240px; min-width: 160px; }
.mr-muted { color: var(--ytm-muted); font-size: .875rem; }
.mr-name { font-size: .875rem; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.mr-float { position: fixed; left: 16px; bottom: 16px; z-index: 2000; }
</style>
