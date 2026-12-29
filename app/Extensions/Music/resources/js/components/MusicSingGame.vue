<script setup lang="ts">
import { computed, onBeforeUnmount, ref } from 'vue'
import { translate as t } from '@shared/plugins/i18n'

interface Line { text: string; start_time: number; end_time: number | null }
interface Player { name: string; score: number; best: number }

const emit = defineEmits<{ start: [] }>()

const artist = ref('')
const title = ref('')
const names = ref<string[]>([''])
const offset = ref(0)
const phase = ref<'setup' | 'loading' | 'ready' | 'singing' | 'results'>('setup')
const error = ref('')
const lines = ref<Line[]>([])
const players = ref<Player[]>([])
const turn = ref(0)
const lineIndex = ref(-1)
const combo = ref(0)
const level = ref(0)
const holder = ref<HTMLElement | null>(null)
let videoId = ''
let video: any = null
let stream: MediaStream | null = null
let audio: AudioContext | null = null
let analyser: AnalyserNode | null = null
let timer = 0
let ticks = 0
let voiced = 0
let lastNote = 0

const multiplier = computed(() => Math.min(4, 1 + Math.floor(combo.value / 3)))
const ranking = computed(() => [...players.value].sort((a, b) => b.score - a.score))

async function prepare(): Promise<void> {
  if (!artist.value.trim() || !title.value.trim()) return
  phase.value = 'loading'
  error.value = ''
  try {
    const query = new URLSearchParams({ artist: artist.value.trim(), song: title.value.trim(), timestamps: 'true' })
    const lyrics = await (await fetch(`/api/v1/public/lyrics?${query}`)).json()
    lines.value = (lyrics.data?.timed_lyrics ?? []) as Line[]
    if (!lines.value.length) throw new Error(t('music.ui.msg.sing_no_lyrics', 'Pas de paroles synchronisées pour ce titre.'))
    const term = encodeURIComponent(`KaraFun karaoke ${artist.value} ${title.value}`)
    const body = await (await fetch(`/api/v1/public/music/youtube-search?q=${term}`)).json()
    const found = ((body.data ?? body) as any[]).find(
      (v) => v.youtube_video_id && /karafun/i.test(`${v.artist?.name ?? ''} ${v.title}`),
    )
    if (!found) throw new Error(t('music.ui.msg.karaoke_none', 'Aucune vidéo KaraFun trouvée.'))
    videoId = found.youtube_video_id
    players.value = names.value.map((name, i) => ({
      name: name.trim() || `${t('music.ui.title.sing_player', 'Joueur')} ${i + 1}`, score: 0, best: 0,
    }))
    turn.value = 0
    phase.value = 'ready'
  } catch (cause: any) {
    error.value = cause?.message ?? ''
    phase.value = 'setup'
  }
}

/** Autocorrelation: returns a MIDI note for a clearly pitched voice, else 0. */
function detectNote(samples: Float32Array, rate: number): number {
  let energy = 0
  for (const v of samples) energy += v * v
  level.value = Math.min(100, Math.sqrt(energy / samples.length) * 600)
  if (level.value < 8) return 0
  const size = 1024
  let bestLag = 0
  let best = 0
  // Singing range: about 80 to 1000 Hz.
  for (let lag = Math.floor(rate / 1000); lag <= Math.floor(rate / 80); lag++) {
    let dot = 0
    let a = 0
    let b = 0
    for (let i = 0; i < size; i++) {
      const x = samples[i]!
      const y = samples[i + lag]!
      dot += x * y
      a += x * x
      b += y * y
    }
    const score = dot / (Math.sqrt(a * b) || 1)
    if (score > best + 0.01) {
      best = score
      bestLag = lag
    }
  }
  return best > 0.6 && bestLag ? 69 + 12 * Math.log2(rate / bestLag / 440) : 0
}

function closeLine(): void {
  if (ticks >= 5) combo.value = voiced / ticks >= 0.5 ? combo.value + 1 : 0
  const player = players.value[turn.value]
  if (player) player.best = Math.max(player.best, combo.value)
  ticks = 0
  voiced = 0
}

function tick(): void {
  if (!analyser || !audio || !video?.getCurrentTime) return
  const time = video.getCurrentTime() - offset.value
  let index = -1
  while (index + 1 < lines.value.length && lines.value[index + 1]!.start_time <= time) index++
  if (index !== lineIndex.value) {
    closeLine()
    lineIndex.value = index
  }
  const samples = new Float32Array(analyser.fftSize)
  analyser.getFloatTimeDomainData(samples)
  const note = detectNote(samples, audio.sampleRate)
  const line = lines.value[index]
  // Long gaps after a line are instrumental: only the first seconds count.
  if (!line?.text.trim() || time - line.start_time > 7) return
  ticks++
  if (!note) return
  voiced++
  const steady = lastNote && Math.abs(note - lastNote) < 1 ? 5 : 0
  lastNote = note
  players.value[turn.value]!.score += (10 + steady) * multiplier.value
}

function release(): void {
  window.clearInterval(timer)
  stream?.getTracks().forEach((track) => track.stop())
  stream = null
  void audio?.close()
  audio = null
  video?.pauseVideo?.()
}

async function sing(): Promise<void> {
  error.value = ''
  try {
    stream = await navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true } })
  } catch {
    error.value = t('music.ui.msg.sing_no_mic', 'Micro indisponible : autorise-le (HTTPS ou localhost).')
    return
  }
  emit('start')
  audio = new AudioContext()
  analyser = audio.createAnalyser()
  analyser.fftSize = 2048
  audio.createMediaStreamSource(stream).connect(analyser)
  lineIndex.value = -1
  combo.value = 0
  ticks = 0
  voiced = 0
  phase.value = 'singing'
  if (video) {
    video.loadVideoById(videoId)
  } else {
    const YT = (window as any).YT
    if (!YT?.Player || !holder.value) return
    video = new YT.Player(holder.value.appendChild(document.createElement('div')), {
      width: '100%',
      height: '100%',
      videoId,
      playerVars: { autoplay: 1, rel: 0 },
      events: { onStateChange: (e: any) => { if (e.data === YT.PlayerState.ENDED) finish() } },
    })
  }
  timer = window.setInterval(tick, 100)
}

function finish(): void {
  if (phase.value !== 'singing') return
  closeLine()
  release()
  if (turn.value + 1 < players.value.length) {
    turn.value++
    phase.value = 'ready'
  } else {
    phase.value = 'results'
  }
}

function reset(): void {
  release()
  video?.destroy?.()
  video = null
  phase.value = 'setup'
}

function halt(): void {
  if (phase.value === 'singing') finish()
}

defineExpose({ halt })
onBeforeUnmount(() => {
  release()
  video?.destroy?.()
})
</script>

<template>
  <section>
    <v-alert v-if="error" type="warning" variant="tonal" class="mb-3">{{ error }}</v-alert>

    <template v-if="phase === 'setup' || phase === 'loading'">
      <p class="mb-3">
        {{ $t('music.ui.msg.sing_rules', 'Chante au micro, chacun son tour. Les points récompensent le chant en rythme et les notes tenues ; les séries multiplient jusqu’à x4.') }}
      </p>
      <v-text-field v-model="artist" :label="$t('music.ui.object.form.artist', 'Artiste')" variant="outlined" density="compact" class="mb-2" hide-details />
      <v-text-field v-model="title" :label="$t('music.ui.object.form.title', 'Titre')" variant="outlined" density="compact" class="mb-2" hide-details />
      <v-text-field
        v-for="(_, i) in names"
        :key="i"
        v-model="names[i]"
        :label="`${$t('music.ui.title.sing_player', 'Joueur')} ${i + 1}`"
        variant="outlined"
        density="compact"
        class="mb-2"
        hide-details
      />
      <v-btn v-if="names.length < 4" variant="text" prepend-icon="mdi-account-plus" @click="names.push('')">
        {{ $t('music.ui.action.sing_add_player', 'Ajouter un joueur') }}
      </v-btn>
      <v-btn color="var(--music-accent)" rounded="pill" :loading="phase === 'loading'" @click="prepare">
        {{ $t('music.ui.action.sing_prepare', 'Préparer la partie') }}
      </v-btn>
    </template>

    <div v-show="phase === 'singing'" ref="holder" class="sg-screen" />

    <template v-if="phase === 'ready'">
      <h3 class="mb-2">{{ $t('music.ui.msg.sing_turn', 'Au tour de') }} {{ players[turn]?.name }}</h3>
      <p class="mb-2">{{ $t('music.ui.msg.sing_headphones', 'Mets un casque, sinon le micro capte la musique.') }}</p>
      <v-btn color="var(--music-accent)" rounded="pill" prepend-icon="mdi-microphone" @click="sing">
        {{ $t('music.ui.action.sing_start', 'Chanter') }}
      </v-btn>
    </template>

    <template v-if="phase === 'singing'">
      <p class="sg-score">{{ players[turn]?.name }} · {{ players[turn]?.score }} pts · x{{ multiplier }}</p>
      <v-progress-linear :model-value="level" color="var(--music-accent)" height="8" rounded />
      <div class="sg-lyrics" aria-live="polite">
        <p class="sg-line">{{ lines[lineIndex]?.text || '♪' }}</p>
        <p class="sg-next">{{ lines[lineIndex + 1]?.text }}</p>
      </div>
      <v-slider
        v-model="offset"
        :min="-30"
        :max="30"
        :step="0.5"
        :label="`${$t('music.ui.title.sing_offset', 'Décalage des paroles')} : ${offset} s`"
        hide-details
      />
      <v-btn variant="text" @click="finish">{{ $t('music.ui.action.sing_stop', 'Terminer') }}</v-btn>
    </template>

    <template v-if="phase === 'results'">
      <v-list rounded="lg">
        <v-list-item
          v-for="(player, i) in ranking"
          :key="player.name + i"
          :title="`${i + 1}. ${player.name}`"
          :subtitle="`${$t('music.ui.msg.sing_best', 'Meilleure série')} : ${player.best}`"
        >
          <template #append><strong>{{ player.score }} pts</strong></template>
        </v-list-item>
      </v-list>
      <v-btn color="var(--music-accent)" rounded="pill" @click="reset">
        {{ $t('music.ui.action.sing_again', 'Nouvelle partie') }}
      </v-btn>
    </template>
  </section>
</template>

<style scoped>
.sg-screen { width: 100%; aspect-ratio: 16 / 9; }
.sg-screen :deep(iframe) { width: 100%; height: 100%; }
.sg-score { font-size: 1.25rem; font-weight: 700; color: var(--music-accent); margin: 8px 0; }
.sg-lyrics { text-align: center; margin: 16px 0; }
.sg-line { font-size: 1.75rem; font-weight: 700; }
.sg-next { color: var(--ytm-muted); }
</style>
