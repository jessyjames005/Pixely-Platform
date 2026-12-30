<script setup lang="ts">
import { onBeforeUnmount, reactive, ref } from 'vue'
import { translate as t } from '@shared/plugins/i18n'

interface Song { title: string; artist: string }
interface Track extends Song { preview: string; year?: number }
type Mode = 'both' | 'title' | 'artist' | 'year'

const emit = defineEmits<{ start: [] }>()

const currentYear = new Date().getFullYear()
const settings = reactive({
  seconds: 20, rounds: 10, mode: 'both' as Mode, origin: '', style: '',
  from: null as number | null, to: null as number | null,
})
const years = Array.from({ length: currentYear - 1969 }, (_, i) => 1970 + i)
const modes = [
  { value: 'both', title: t('music.ui.title.bt_both', 'Titre et artiste') },
  { value: 'title', title: t('music.ui.title.bt_title', 'Juste le titre') },
  { value: 'artist', title: t('music.ui.title.bt_artist', 'Juste l’artiste') },
  { value: 'year', title: t('music.ui.title.bt_year', 'L’année de sortie') },
]
const origins = [
  { value: '', title: t('music.ui.title.bt_all_origins', 'Toutes les chansons') },
  { value: 'fr', title: t('music.ui.title.bt_french', 'Chansons françaises') },
  { value: 'intl', title: t('music.ui.title.bt_intl', 'Internationales') },
]
const styles = [
  { value: '', title: t('music.ui.title.bt_all_styles', 'Tous les styles') },
  { value: 'pop', title: 'Pop' }, { value: 'rock', title: 'Rock' }, { value: 'rnb', title: 'R&B' },
  { value: 'rap', title: 'Rap' }, { value: 'electro', title: 'Electro' }, { value: 'disco', title: 'Disco' },
]
// Frozen at start, so changing a setting never alters the game being played.
const mode = ref<Mode>('both')
const duration = ref(20)
const audio = ref<HTMLAudioElement | null>(null)
const phase = ref<'idle' | 'loading' | 'playing' | 'answered' | 'over' | 'failed'>('idle')
const rounds = ref<{ song: Track; choices: string[]; answer: string }[]>([])
const index = ref(0)
const score = ref(0)
const left = ref(20)
const picked = ref<string | null>(null)
let timer = 0

const shuffle = <T,>(list: T[]): T[] => list
  .map((value) => ({ value, order: Math.random() }))
  .sort((a, b) => a.order - b.order)
  .map(({ value }) => value)

function halt(): void {
  window.clearInterval(timer)
  audio.value?.pause()
}

const label = (song: Song, year?: number): string => {
  if (mode.value === 'title') return song.title
  if (mode.value === 'artist') return song.artist
  if (mode.value === 'year') return String(year)
  return `${song.title} — ${song.artist}`
}

function choicesFor(song: Track, pool: Song[]): string[] {
  const answer = label(song, song.year)
  const others = mode.value === 'year'
    ? [-7, -5, -3, -2, -1, 1, 2, 3, 5, 7].map((d) => (song.year ?? 0) + d).filter((y) => y <= currentYear).map(String)
    : [...new Set(pool.map((s) => label(s)).filter((v) => v !== answer))]
  return shuffle([answer, ...shuffle(others).slice(0, 3)])
}

async function start(): Promise<void> {
  phase.value = 'loading'
  emit('start')
  mode.value = settings.mode
  duration.value = settings.seconds
  const query = new URLSearchParams({ mode: settings.mode, rounds: String(settings.rounds) })
  for (const name of ['from', 'to', 'origin', 'style'] as const) {
    if (settings[name]) query.set(name, String(settings[name]))
  }
  try {
    const res = await fetch(`/api/v1/public/music/blindtest?${query}`, { headers: { Accept: 'application/json' } })
    if (!res.ok) throw new Error()
    const game = (await res.json()).data as { rounds: Track[]; pool: Song[] }
    rounds.value = game.rounds.map((song) => ({
      song, choices: choicesFor(song, game.pool), answer: label(song, song.year),
    }))
    index.value = 0
    score.value = 0
    void play()
  } catch {
    phase.value = 'failed'
  }
}

async function play(): Promise<void> {
  halt()
  picked.value = null
  left.value = duration.value
  phase.value = 'playing'
  const player = audio.value
  const round = rounds.value[index.value]
  if (!player || !round) return
  player.src = round.song.preview
  timer = window.setInterval(() => {
    if (--left.value <= 0) answer(null)
  }, 1000)
  try {
    await player.play()
  } catch {
    // Autoplay refused: the replay button starts the extract.
  }
}

function answer(choice: string | null): void {
  if (phase.value !== 'playing') return
  halt()
  picked.value = choice
  // A faster right answer earns more points.
  if (choice !== null && choice === rounds.value[index.value]?.answer) {
    score.value += 100 + Math.round((left.value / duration.value) * 100)
  }
  phase.value = 'answered'
}

function next(): void {
  if (index.value + 1 >= rounds.value.length) {
    phase.value = 'over'
    return
  }
  index.value += 1
  void play()
}

defineExpose({ halt })
onBeforeUnmount(halt)
</script>

<template>
  <section class="bt">
    <audio ref="audio" />
    <h2 class="bt-title">{{ $t('music.ui.title.blindtest', 'Blind test') }}</h2>

    <template v-if="phase === 'idle' || phase === 'over' || phase === 'failed'">
      <p v-if="phase === 'over'" class="bt-score">
        {{ $t('music.ui.msg.blindtest_score', 'Score final :') }} {{ score }}
      </p>
      <v-alert v-if="phase === 'failed'" type="warning" variant="tonal" class="mb-3">
        {{ $t('music.ui.msg.blindtest_failed', 'Blind test indisponible pour le moment.') }}
      </v-alert>
      <div class="bt-settings">
        <v-select v-model="settings.mode" :items="modes" :label="$t('music.ui.title.bt_mode', 'Mode de jeu')" variant="outlined" density="compact" hide-details />
        <v-select v-model="settings.origin" :items="origins" :label="$t('music.ui.title.bt_origin', 'Origine')" variant="outlined" density="compact" hide-details />
        <v-select v-model="settings.style" :items="styles" :label="$t('music.ui.title.bt_style', 'Style')" variant="outlined" density="compact" hide-details />
        <v-select v-model="settings.from" :items="years" :label="$t('music.ui.title.bt_from', 'De l’année')" clearable variant="outlined" density="compact" hide-details />
        <v-select v-model="settings.to" :items="years" :label="$t('music.ui.title.bt_to', 'À l’année')" clearable variant="outlined" density="compact" hide-details />
        <v-select v-model="settings.seconds" :items="[10, 15, 20, 30]" :label="$t('music.ui.title.bt_seconds', 'Secondes par extrait')" variant="outlined" density="compact" hide-details />
        <v-select v-model="settings.rounds" :items="[5, 10, 20]" :label="$t('music.ui.title.bt_rounds', 'Nombre de titres')" variant="outlined" density="compact" hide-details />
      </div>
      <v-btn color="var(--music-accent)" rounded="pill" prepend-icon="mdi-play" @click="start">
        {{ $t('music.ui.action.blindtest_start', 'Lancer une partie') }}
      </v-btn>
    </template>
    <v-progress-linear v-else-if="phase === 'loading'" indeterminate color="var(--music-accent)" />
    <template v-else>
      <div class="bt-head">
        <strong>{{ $t('music.ui.title.bt_round', 'Manche') }} {{ index + 1 }} / {{ rounds.length }}</strong>
        <v-chip color="success" variant="tonal">{{ score }} pts</v-chip>
      </div>
      <div class="bt-stage">
        <p class="bt-timer" role="timer">{{ left }}</p>
        <p class="bt-prompt">{{ $t('music.ui.msg.bt_guess', 'Devinez la chanson !') }}</p>
        <!-- Decorative only: it does not analyse the audio. -->
        <div class="bt-eq" :class="{ on: phase === 'playing' }" aria-hidden="true">
          <i v-for="n in 16" :key="n" :style="{ animationDelay: `${(n % 5) * 0.13}s` }" />
        </div>
      </div>
      <v-progress-linear :model-value="(left / duration) * 100" color="var(--music-accent)" rounded />
      <v-btn variant="text" prepend-icon="mdi-replay" :disabled="phase !== 'playing'" @click="audio?.play()">
        {{ $t('music.ui.action.blindtest_replay', 'Écouter') }}
      </v-btn>
      <div class="bt-choices">
        <v-btn
          v-for="choice in rounds[index]?.choices"
          :key="choice"
          class="bt-choice"
          size="x-large"
          variant="outlined"
          :color="phase !== 'answered' ? undefined
            : choice === rounds[index]?.answer ? 'success' : choice === picked ? 'error' : undefined"
          :append-icon="phase !== 'answered' ? undefined
            : choice === rounds[index]?.answer ? 'mdi-check' : choice === picked ? 'mdi-close' : undefined"
          :readonly="phase !== 'playing'"
          @click="answer(choice)"
        >
          {{ choice }}
        </v-btn>
      </div>
      <p v-if="phase === 'answered'">
        {{ rounds[index]?.song.title }} — {{ rounds[index]?.song.artist }}
      </p>
      <v-btn v-if="phase === 'answered'" color="var(--music-accent)" rounded="pill" @click="next">
        {{ $t('music.ui.action.blindtest_next', 'Suivant') }}
      </v-btn>
    </template>
  </section>
</template>

<style scoped>
.bt { color: var(--ytm-text); max-width: 720px; }
.bt-title { font-size: 1.25rem; font-weight: 700; margin-bottom: 12px; }
.bt-score { font-size: 1.5rem; font-weight: 700; color: var(--music-accent); }
.bt-settings { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(200px, 100%), 1fr)); gap: 12px; margin-bottom: 16px; }
.bt-choices { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(280px, 100%), 1fr)); gap: 12px; margin: 12px 0; }
.bt-choice { height: auto; min-height: 56px; white-space: normal; text-transform: none; }
.bt { margin: 0 auto; }
.bt-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; }
.bt-stage { text-align: center; padding: 16px; margin-bottom: 12px; border-radius: 16px; background: var(--ytm-surface); }
.bt-timer { font-size: 3.5rem; font-weight: 900; color: var(--music-accent); line-height: 1.1; }
.bt-prompt { font-weight: 800; text-transform: uppercase; }
.bt-eq { display: flex; justify-content: center; align-items: center; gap: 5px; height: 72px; }
.bt-eq i { width: 6px; height: 12px; border-radius: 3px; background: var(--mx-violet, var(--music-accent)); }
.bt-eq i:nth-child(even) { background: var(--mx-cyan, var(--music-accent)); }
.bt-eq.on i { animation: bt-bounce .7s ease-in-out infinite alternate; }
@keyframes bt-bounce { to { height: 68px; } }
@media (prefers-reduced-motion: reduce) { .bt-eq.on i { animation: none; height: 36px; } }
</style>
