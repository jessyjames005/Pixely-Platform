<script setup lang="ts">
import { onBeforeUnmount, ref } from 'vue'

interface Song { title: string; artist: string; preview: string }

const emit = defineEmits<{ start: [] }>()

const ROUNDS = 10
const SECONDS = 20
const audio = ref<HTMLAudioElement | null>(null)
const phase = ref<'idle' | 'loading' | 'playing' | 'answered' | 'over' | 'failed'>('idle')
const rounds = ref<{ song: Song; choices: Song[] }[]>([])
const index = ref(0)
const score = ref(0)
const left = ref(SECONDS)
const picked = ref<Song | null>(null)
let timer = 0

const shuffle = <T,>(list: T[]): T[] => list
  .map((value) => ({ value, order: Math.random() }))
  .sort((a, b) => a.order - b.order)
  .map(({ value }) => value)

function halt(): void {
  window.clearInterval(timer)
  audio.value?.pause()
}

async function start(): Promise<void> {
  phase.value = 'loading'
  emit('start')
  try {
    const res = await fetch('/api/v1/public/music/blindtest', { headers: { Accept: 'application/json' } })
    if (!res.ok) throw new Error()
    const songs = (await res.json()).data as Song[]
    rounds.value = shuffle(songs).slice(0, ROUNDS).map((song) => ({
      song,
      choices: shuffle([song, ...shuffle(songs.filter((s) => s.title !== song.title)).slice(0, 3)]),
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
  left.value = SECONDS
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

function answer(choice: Song | null): void {
  if (phase.value !== 'playing') return
  halt()
  picked.value = choice
  // A faster right answer earns more points.
  if (choice === rounds.value[index.value]?.song) score.value += 100 + left.value * 5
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
      <p>{{ $t('music.ui.msg.blindtest_rules', '10 extraits du top France, 20 secondes pour trouver le titre. Plus tu réponds vite, plus tu marques.') }}</p>
      <v-btn color="var(--music-accent)" rounded="pill" prepend-icon="mdi-play" @click="start">
        {{ $t('music.ui.action.blindtest_start', 'Lancer une partie') }}
      </v-btn>
    </template>
    <v-progress-linear v-else-if="phase === 'loading'" indeterminate color="var(--music-accent)" />
    <template v-else>
      <p>{{ index + 1 }} / {{ rounds.length }} · {{ score }} pts · {{ left }} s</p>
      <v-progress-linear :model-value="(left / SECONDS) * 100" color="var(--music-accent)" rounded />
      <v-btn variant="text" prepend-icon="mdi-replay" :disabled="phase !== 'playing'" @click="audio?.play()">
        {{ $t('music.ui.action.blindtest_replay', 'Écouter') }}
      </v-btn>
      <div class="bt-choices">
        <button
          v-for="choice in rounds[index]?.choices"
          :key="choice.preview"
          type="button"
          class="bt-choice"
          :class="{
            right: phase === 'answered' && choice === rounds[index]?.song,
            wrong: phase === 'answered' && choice === picked && choice !== rounds[index]?.song,
          }"
          :disabled="phase !== 'playing'"
          @click="answer(choice)"
        >
          <strong>{{ choice.title }}</strong>
          <small>{{ choice.artist }}</small>
          <v-icon v-if="phase === 'answered' && choice === rounds[index]?.song" icon="mdi-check" />
          <v-icon v-else-if="phase === 'answered' && choice === picked" icon="mdi-close" />
        </button>
      </div>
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
.bt-choices { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(280px, 100%), 1fr)); gap: 12px; margin: 12px 0; }
.bt-choice { display: flex; flex-direction: column; align-items: flex-start; padding: 14px 16px; text-align: left; color: var(--ytm-text); background: var(--ytm-surface); border: 2px solid var(--ytm-border); border-radius: 12px; }
.bt-choice:not(:disabled):hover { background: var(--ytm-hover); }
.bt-choice small { color: var(--ytm-muted); }
.bt-choice.right { border-color: rgb(var(--v-theme-success)); }
.bt-choice.wrong { border-color: rgb(var(--v-theme-error)); }
</style>
