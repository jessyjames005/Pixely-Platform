<script setup lang="ts">
import { computed, onBeforeUnmount, ref } from 'vue'
import { translate as t } from '@shared/plugins/i18n'
import QRCode from 'qrcode'
import { detectNote } from '../composables/voice'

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

// Phone mode: each phone is a microphone and everybody sings at once.
const usePhones = ref(false)
const room = ref<{ code: string; token: string } | null>(null)
const qr = ref('')
const joinUrl = ref('')
const phones = ref<(Player & { seat: number; combo: number; seen: [number, number]; line: [number, number] })[]>([])
let syncTimer = 0
let activeSince = false

async function post(path: string, body: unknown): Promise<any> {
  const res = await fetch(`/api/v1/public/music/mic-rooms${path}`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
    body: JSON.stringify(body),
  })
  if (!res.ok) throw new Error(t('music.ui.msg.mic_room_failed', 'Salon indisponible.'))
  return (await res.json()).data
}

async function openRoom(): Promise<void> {
  room.value = await post('', {})
  joinUrl.value = `${window.location.origin}/pixely-music/mic?room=${room.value!.code}`
  qr.value = await QRCode.toDataURL(joinUrl.value, { width: 220 })
  phones.value = []
  syncTimer = window.setInterval(sync, 1000)
}

async function sync(): Promise<void> {
  if (!room.value) return
  const status = phase.value === 'singing' ? 'singing' : phase.value === 'results' ? 'over' : 'waiting'
  const data = await post(`/${room.value.code}/sync`, { token: room.value.token, status }).catch(() => null)
  if (!data) return
  for (const remote of data.players) {
    let phone = phones.value.find((p) => p.seat === remote.seat)
    if (!phone) {
      phones.value.push({ seat: remote.seat, name: remote.name, score: 0, best: 0, combo: 0, seen: [0, 0], line: [0, 0] })
      phone = phones.value[phones.value.length - 1]!
    }
    const voicedNow = remote.voiced - phone.seen[0]
    const steadyNow = remote.steady - phone.seen[1]
    phone.seen = [remote.voiced, remote.steady]
    if (status === 'singing' && activeSince) {
      phone.score += (voicedNow * 10 + steadyNow * 5) * Math.min(4, 1 + Math.floor(phone.combo / 3))
      phone.line = [phone.line[0] + voicedNow, phone.line[1] + 10]
    }
  }
  activeSince = false
}

const multiplier = computed(() => Math.min(4, 1 + Math.floor(combo.value / 3)))
const ranking = computed(() => [...(usePhones.value ? phones.value : players.value)].sort((a, b) => b.score - a.score))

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
    if (usePhones.value) await openRoom()
    phase.value = 'ready'
  } catch (cause: any) {
    error.value = cause?.message ?? ''
    phase.value = 'setup'
  }
}

function closeLine(): void {
  for (const phone of phones.value) {
    // A line counts when about half of it was sung.
    if (phone.line[1]) phone.combo = phone.line[0] / phone.line[1] >= 0.4 ? phone.combo + 1 : 0
    phone.best = Math.max(phone.best, phone.combo)
    phone.line = [0, 0]
  }
  if (ticks >= 5) combo.value = voiced / ticks >= 0.5 ? combo.value + 1 : 0
  const player = players.value[turn.value]
  if (player) player.best = Math.max(player.best, combo.value)
  ticks = 0
  voiced = 0
}

function tick(): void {
  if (!video?.getCurrentTime) return
  const time = video.getCurrentTime() - offset.value
  let index = -1
  while (index + 1 < lines.value.length && lines.value[index + 1]!.start_time <= time) index++
  if (index !== lineIndex.value) {
    closeLine()
    lineIndex.value = index
  }
  const line = lines.value[index]
  // Long gaps after a line are instrumental: only the first seconds count.
  if (!line?.text.trim() || time - line.start_time > 7) return
  if (usePhones.value) {
    activeSince = true
    return
  }
  if (!analyser || !audio) return
  const samples = new Float32Array(analyser.fftSize)
  analyser.getFloatTimeDomainData(samples)
  const heard = detectNote(samples, audio.sampleRate)
  level.value = heard.level
  const note = heard.note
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
  emit('start')
  if (!usePhones.value) {
    try {
      stream = await navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true } })
    } catch {
      error.value = t('music.ui.msg.sing_no_mic', 'Micro indisponible : autorise-le (HTTPS ou localhost).')
      return
    }
    audio = new AudioContext()
    analyser = audio.createAnalyser()
    analyser.fftSize = 2048
    audio.createMediaStreamSource(stream).connect(analyser)
  }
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
  if (!usePhones.value && turn.value + 1 < players.value.length) {
    turn.value++
    phase.value = 'ready'
  } else {
    phase.value = 'results'
  }
}

function reset(): void {
  window.clearInterval(syncTimer)
  room.value = null
  phones.value = []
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
  window.clearInterval(syncTimer)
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
      <v-switch
        v-model="usePhones"
        :label="$t('music.ui.title.mic_phones', 'Smartphones comme micros (2 à 4 en même temps)')"
        color="var(--music-accent)"
        hide-details
      />
      <v-text-field
        v-for="(_, i) in usePhones ? [] : names"
        :key="i"
        v-model="names[i]"
        :label="`${$t('music.ui.title.sing_player', 'Joueur')} ${i + 1}`"
        variant="outlined"
        density="compact"
        class="mb-2"
        hide-details
      />
      <v-btn v-if="!usePhones && names.length < 4" variant="text" prepend-icon="mdi-account-plus" @click="names.push('')">
        {{ $t('music.ui.action.sing_add_player', 'Ajouter un joueur') }}
      </v-btn>
      <v-btn color="var(--music-accent)" rounded="pill" :loading="phase === 'loading'" @click="prepare">
        {{ $t('music.ui.action.sing_prepare', 'Préparer la partie') }}
      </v-btn>
    </template>

    <div v-show="phase === 'singing'" ref="holder" class="sg-screen" />

    <template v-if="phase === 'ready'">
      <template v-if="usePhones">
        <p>{{ $t('music.ui.msg.mic_scan', 'Scanne avec ton téléphone pour rejoindre.') }}</p>
        <img :src="qr" :alt="joinUrl" width="220" height="220">
        <p class="mb-2">{{ joinUrl }}</p>
        <v-chip v-for="phone in phones" :key="phone.seat" prepend-icon="mdi-cellphone" class="mr-2 mb-2">{{ phone.name }}</v-chip>
      </template>
      <h3 v-else class="mb-2">{{ $t('music.ui.msg.sing_turn', 'Au tour de') }} {{ players[turn]?.name }}</h3>
      <p class="mb-2">{{ $t('music.ui.msg.sing_headphones', 'Mets un casque, sinon le micro capte la musique.') }}</p>
      <v-btn color="var(--music-accent)" rounded="pill" prepend-icon="mdi-microphone" :disabled="usePhones && !phones.length" @click="sing">
        {{ $t('music.ui.action.sing_start', 'Chanter') }}
      </v-btn>
    </template>

    <template v-if="phase === 'singing'">
      <template v-if="usePhones">
        <p v-for="phone in ranking" :key="phone.name" class="sg-score">{{ phone.name }} · {{ phone.score }} pts</p>
      </template>
      <template v-else>
        <p class="sg-score">{{ players[turn]?.name }} · {{ players[turn]?.score }} pts · x{{ multiplier }}</p>
        <v-progress-linear :model-value="level" color="var(--music-accent)" height="8" rounded />
      </template>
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
      <ol class="sg-podium">
        <li v-for="(player, i) in ranking.slice(0, 3)" :key="player.name + i" :class="`place-${i + 1}`">
          <v-icon icon="mdi-trophy" size="40" />
          <strong>{{ player.name }}</strong>
          <span>{{ player.score }} pts</span>
          <small>{{ $t('music.ui.msg.sing_best', 'Meilleure série') }} : {{ player.best }}</small>
          <b>{{ i + 1 }}</b>
        </li>
      </ol>
      <v-list v-if="ranking.length > 3" rounded="lg">
        <v-list-item v-for="(player, i) in ranking.slice(3)" :key="player.name + i" :title="`${i + 4}. ${player.name}`" :subtitle="`${player.score} pts`" />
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
.sg-lyrics { padding: 32px 16px; border-radius: 16px; background: radial-gradient(ellipse at top, #5b21b6, #12081f 75%); color: #fff; }
.sg-line { color: #ffd60a; }
.sg-podium { display: flex; justify-content: center; align-items: flex-end; gap: 12px; list-style: none; padding: 0; margin: 16px 0; text-align: center; }
.sg-podium li { display: flex; flex: 1; max-width: 200px; flex-direction: column; align-items: center; }
.sg-podium b { width: 100%; margin-top: 8px; font-size: 2.5rem; border-radius: 12px 12px 0 0; background: var(--ytm-surface); box-shadow: 0 0 16px var(--music-accent); }
.sg-podium .place-1 { order: 2; color: #ffd60a; }
.sg-podium .place-1 b { height: 140px; }
.sg-podium .place-2 { order: 1; }
.sg-podium .place-2 b { height: 100px; }
.sg-podium .place-3 { order: 3; }
.sg-podium .place-3 b { height: 72px; }
</style>
