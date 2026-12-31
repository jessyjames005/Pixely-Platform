<script setup lang="ts">
import { onBeforeUnmount, ref } from 'vue'
import { useRoute } from 'vue-router'
import { translate as t } from '@shared/plugins/i18n'
import { detectNote } from '../composables/voice'

const code = String(useRoute().query.room ?? '')
const name = ref('')
const error = ref('')
const joined = ref(false)
const status = ref('waiting')
const level = ref(0)
let seat: { seat: number; token: string } | null = null
let stream: MediaStream | null = null
let audio: AudioContext | null = null
let timers: number[] = []
let voiced = 0
let steady = 0
let last = 0

async function post(path: string, body: unknown): Promise<any> {
  const res = await fetch(`/api/v1/public/music/mic-rooms/${encodeURIComponent(code)}/${path}`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
    body: JSON.stringify(body),
  })
  if (!res.ok) throw new Error(String(res.status))
  return (await res.json()).data
}

async function join(): Promise<void> {
  error.value = ''
  try {
    stream = await navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true } })
  } catch {
    error.value = t('music.ui.msg.sing_no_mic', 'Micro indisponible : autorise-le (HTTPS ou localhost).')
    return
  }
  try {
    seat = await post('join', { name: name.value.trim() || 'Micro' })
  } catch {
    stop()
    error.value = t('music.ui.msg.mic_room_failed', 'Salon indisponible.')
    return
  }
  joined.value = true
  audio = new AudioContext()
  const analyser = audio.createAnalyser()
  analyser.fftSize = 2048
  audio.createMediaStreamSource(stream).connect(analyser)
  const samples = new Float32Array(analyser.fftSize)
  timers = [
    window.setInterval(() => {
      analyser.getFloatTimeDomainData(samples)
      const heard = detectNote(samples, audio!.sampleRate)
      level.value = heard.level
      if (status.value !== 'singing' || !heard.note) return
      voiced++
      if (last && Math.abs(heard.note - last) < 1) steady++
      last = heard.note
    }, 100),
    window.setInterval(async () => {
      const data = await post('voice', { ...seat, voiced, steady }).catch(() => null)
      if (data) status.value = data.status
    }, 1000),
  ]
}

function stop(): void {
  timers.forEach((timer) => window.clearInterval(timer))
  stream?.getTracks().forEach((track) => track.stop())
  void audio?.close()
  audio = null
}

onBeforeUnmount(stop)
</script>

<template>
  <v-container class="text-center">
    <h1 class="text-h5 mb-4">{{ $t('music.ui.title.mic_title', 'Micro Pixely Music') }} · {{ code }}</h1>
    <v-alert v-if="error" type="warning" variant="tonal" class="mb-4">{{ error }}</v-alert>
    <template v-if="!joined">
      <v-text-field v-model="name" :label="$t('music.ui.object.form.name_2', 'Nom')" maxlength="30" variant="outlined" />
      <v-btn color="primary" size="x-large" prepend-icon="mdi-microphone" :disabled="!code" @click="join">
        {{ $t('music.ui.action.mic_join', 'Rejoindre') }}
      </v-btn>
    </template>
    <template v-else>
      <v-icon icon="mdi-microphone" size="96" :color="status === 'singing' ? 'primary' : undefined" />
      <p class="text-h6 my-4" role="status">
        {{ status === 'singing' ? $t('music.ui.msg.mic_sing', 'Chante !')
          : status === 'over' ? $t('music.ui.msg.mic_over', 'Terminé, regarde le grand écran.')
            : $t('music.ui.msg.mic_wait', 'En attente du départ…') }}
      </p>
      <v-progress-linear :model-value="level" color="primary" height="12" rounded />
    </template>
  </v-container>
</template>
