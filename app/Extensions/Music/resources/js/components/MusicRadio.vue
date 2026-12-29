<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'

interface Station { id: string; name: string; stream: string; logo: string | null }

const props = defineProps<{ otherPlaying: boolean }>()
const emit = defineEmits<{ start: [] }>()

const stations = ref<Station[]>([])
const search = ref('')
const loading = ref(true)
const failed = ref(false)
const playError = ref(false)
const current = ref<Station | null>(null)
const audio = ref<HTMLAudioElement | null>(null)

const visible = computed(() => {
  const term = search.value.trim().toLowerCase()
  return term ? stations.value.filter((s) => s.name.toLowerCase().includes(term)) : stations.value
})

async function load(): Promise<void> {
  loading.value = true
  failed.value = false
  try {
    const res = await fetch('/api/v1/public/music/radios', { headers: { Accept: 'application/json' } })
    if (!res.ok) throw new Error()
    stations.value = (await res.json()).data
  } catch {
    failed.value = true
  } finally {
    loading.value = false
  }
}

function stop(): void {
  current.value = null
  const player = audio.value
  if (!player) return
  player.pause()
  player.removeAttribute('src')
}

async function toggle(station: Station): Promise<void> {
  const player = audio.value
  if (!player) return
  const same = current.value?.id === station.id
  stop()
  playError.value = false
  if (same) return
  emit('start')
  current.value = station
  player.src = station.stream
  try {
    await player.play()
  } catch {
    if (current.value?.id !== station.id) return
    stop()
    playError.value = true
  }
}

// A video or a track that starts takes over from the radio.
watch(() => props.otherPlaying, (playing) => { if (playing) stop() })
onMounted(load)
onBeforeUnmount(stop)
</script>

<template>
  <section class="mr">
    <audio ref="audio" />
    <header class="mr-head">
      <h2>{{ $t('music.ui.title.radios', 'Radios') }}</h2>
      <input
        v-model="search"
        type="search"
        :placeholder="$t('music.ui.title.radio_search', 'Rechercher une radio')"
        :aria-label="$t('music.ui.title.radio_search', 'Rechercher une radio')"
      >
    </header>
    <p v-if="current" role="status">
      {{ $t('music.ui.msg.radio_playing', 'En direct :') }} <strong>{{ current.name }}</strong>
      <button type="button" class="mr-link" @click="stop">{{ $t('music.ui.action.radio_stop', 'Arrêter') }}</button>
    </p>
    <p v-if="playError" role="alert">{{ $t('music.ui.msg.radio_play_failed', 'Ce flux ne peut pas être lu.') }}</p>
    <p v-if="loading" role="status">{{ $t('music.ui.msg.radio_loading', 'Chargement des radios…') }}</p>
    <div v-else-if="failed" role="alert">
      <p>{{ $t('music.ui.msg.radio_failed', 'Radios indisponibles pour le moment.') }}</p>
      <button type="button" class="mr-link" @click="load">{{ $t('music.ui.action.chart_retry', 'Réessayer') }}</button>
    </div>
    <p v-else-if="!visible.length">{{ $t('music.ui.msg.radio_none', 'Aucune radio trouvée.') }}</p>
    <ul v-else class="mr-list">
      <li v-for="station in visible" :key="station.id">
        <button
          type="button"
          class="mr-row"
          :aria-pressed="current?.id === station.id"
          @click="toggle(station)"
        >
          <img v-if="station.logo" :src="station.logo" alt="" width="48" height="48" loading="lazy" referrerpolicy="no-referrer">
          <span v-else class="mr-noimg" aria-hidden="true">♪</span>
          <span class="mr-name">{{ station.name }}</span>
          <span aria-hidden="true">{{ current?.id === station.id ? '■' : '▶' }}</span>
        </button>
      </li>
    </ul>
  </section>
</template>

<style scoped>
.mr { padding: 16px 24px 120px; }
.mr-head { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; justify-content: space-between; }
.mr-head input { padding: 6px 12px; border: 1px solid currentColor; border-radius: 8px; background: transparent; color: inherit; }
.mr-list { list-style: none; padding: 0; display: grid; grid-template-columns: repeat(auto-fill, minmax(min(260px, 100%), 1fr)); gap: 8px; }
.mr-row { display: flex; align-items: center; gap: 12px; width: 100%; padding: 8px; border-radius: 8px; text-align: left; color: inherit; }
.mr-row:hover, .mr-row:focus-visible, .mr-row[aria-pressed='true'] { background: rgba(127, 127, 127, .18); }
.mr-row img, .mr-noimg { width: 48px; height: 48px; border-radius: 4px; flex: none; object-fit: contain; display: grid; place-items: center; }
.mr-noimg { background: rgba(127, 127, 127, .2); }
.mr-name { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.mr-link { margin-left: 8px; text-decoration: underline; color: inherit; }
</style>
