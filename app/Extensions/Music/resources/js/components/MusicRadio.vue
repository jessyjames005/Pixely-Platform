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
      <h2 class="mr-title">{{ $t('music.ui.title.radios', 'Radios') }}</h2>
      <v-text-field
        v-model="search"
        class="mr-search"
        type="search"
        prepend-inner-icon="mdi-magnify"
        :label="$t('music.ui.title.radio_search', 'Rechercher une radio')"
        variant="outlined"
        density="compact"
        hide-details
      />
    </header>
    <p v-if="current" role="status">
      {{ $t('music.ui.msg.radio_playing', 'En direct :') }} <strong>{{ current.name }}</strong>
      <v-btn variant="text" size="small" @click="stop">{{ $t('music.ui.action.radio_stop', 'Arrêter') }}</v-btn>
    </p>
    <p v-if="playError" role="alert">{{ $t('music.ui.msg.radio_play_failed', 'Ce flux ne peut pas être lu.') }}</p>
    <p v-if="loading" role="status">{{ $t('music.ui.msg.radio_loading', 'Chargement des radios…') }}</p>
    <div v-else-if="failed" role="alert">
      <p>{{ $t('music.ui.msg.radio_failed', 'Radios indisponibles pour le moment.') }}</p>
      <v-btn variant="text" size="small" @click="load">{{ $t('music.ui.action.chart_retry', 'Réessayer') }}</v-btn>
    </div>
    <p v-else-if="!visible.length">{{ $t('music.ui.msg.radio_none', 'Aucune radio trouvée.') }}</p>
    <v-row v-else dense>
      <v-col v-for="station in visible" :key="station.id" cols="12" sm="6" lg="4">
        <v-card
          class="mr-card"
          variant="outlined"
          :color="current?.id === station.id ? 'var(--music-accent)' : undefined"
          :aria-pressed="current?.id === station.id"
          @click="toggle(station)"
        >
          <v-list-item
            :title="station.name"
            :append-icon="current?.id === station.id ? 'mdi-stop' : 'mdi-play'"
          >
            <template #prepend>
              <v-avatar rounded="sm" size="40">
                <img v-if="station.logo" :src="station.logo" alt="" width="40" height="40" loading="lazy" referrerpolicy="no-referrer">
                <v-icon v-else icon="mdi-radio" />
              </v-avatar>
            </template>
          </v-list-item>
        </v-card>
      </v-col>
    </v-row>
  </section>
</template>

<style scoped>
.mr { color: var(--ytm-text); }
.mr-head { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; margin-bottom: 16px; }
.mr-title { flex: 1; font-size: 1.25rem; font-weight: 700; }
.mr-search { max-width: 320px; min-width: 220px; }
.mr-card { background: var(--ytm-surface); }
</style>
