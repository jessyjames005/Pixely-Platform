<script setup lang="ts">
import { onBeforeUnmount, ref } from 'vue'

interface Video { title: string; artist?: { name: string }; youtube_video_id?: string | null }
interface Entry { key: number; id: string; title: string; singer: string }

const emit = defineEmits<{ start: [] }>()

const styles = ['Variété française', 'Pop', 'Rock', 'Disney', 'Années 80', 'Rap français', 'Duo', 'Enfants']
const search = ref('')
const singer = ref('')
const results = ref<Video[]>([])
const queue = ref<Entry[]>([])
const current = ref<Entry | null>(null)
const loading = ref(false)
const message = ref<'' | 'failed' | 'none'>('')
const stage = ref<HTMLElement | null>(null)
const holder = ref<HTMLElement | null>(null)
let player: any = null
let request = 0
let key = 0

async function find(term: string): Promise<void> {
  const id = ++request
  loading.value = true
  message.value = ''
  results.value = []
  try {
    const res = await fetch('/api/v1/public/music/youtube-search?q=' + encodeURIComponent(`KaraFun karaoke ${term}`))
    if (!res.ok) throw new Error()
    const body = await res.json()
    if (id !== request) return
    // Only KaraFun videos are listed.
    results.value = ((body.data ?? body) as Video[]).filter(
      (v) => v.youtube_video_id && /karafun/i.test(`${v.artist?.name ?? ''} ${v.title}`),
    )
    if (!results.value.length) message.value = 'none'
  } catch {
    if (id === request) message.value = 'failed'
  } finally {
    if (id === request) loading.value = false
  }
}

function playNext(): void {
  const next = queue.value.shift() ?? null
  current.value = next
  if (!next) {
    player?.stopVideo?.()
    return
  }
  emit('start')
  if (player) {
    player.loadVideoById?.(next.id)
    return
  }
  const YT = (window as any).YT
  if (!YT?.Player || !holder.value) return
  // YouTube replaces the node it is given, so hand it a child of ours.
  const node = holder.value.appendChild(document.createElement('div'))
  player = new YT.Player(node, {
    width: '100%',
    height: '100%',
    videoId: next.id,
    playerVars: { autoplay: 1, rel: 0 },
    events: {
      onStateChange: (e: any) => { if (e.data === YT.PlayerState.ENDED) playNext() },
    },
  })
}

function add(video: Video): void {
  queue.value.push({ key: ++key, id: video.youtube_video_id!, title: video.title, singer: singer.value.trim() })
  if (!current.value) playNext()
}

function halt(): void {
  player?.pauseVideo?.()
}

defineExpose({ halt })
onBeforeUnmount(() => player?.destroy?.())
</script>

<template>
  <section class="kk">
    <h2 class="kk-title">{{ $t('music.ui.title.karaoke', 'Karaoké') }}</h2>

    <div v-show="current" ref="stage" class="kk-stage">
      <div ref="holder" class="kk-screen" />
    </div>
    <div v-if="current" class="kk-now">
      <span>
        <strong>{{ current.title }}</strong>
        <template v-if="current.singer"> · 🎤 {{ current.singer }}</template>
      </span>
      <v-btn variant="text" prepend-icon="mdi-skip-next" @click="playNext">
        {{ $t('music.ui.action.karaoke_next', 'Suivant') }}
      </v-btn>
      <v-btn variant="text" prepend-icon="mdi-fullscreen" @click="stage?.requestFullscreen()">
        {{ $t('music.ui.action.karaoke_fullscreen', 'Plein écran') }}
      </v-btn>
    </div>

    <ol v-if="queue.length" class="kk-list">
      <li v-for="(entry, i) in queue" :key="entry.key" class="kk-row">
        <span class="kk-text">{{ entry.title }}<template v-if="entry.singer"> · 🎤 {{ entry.singer }}</template></span>
        <v-btn
          icon="mdi-close"
          variant="text"
          size="small"
          :aria-label="$t('music.ui.action.karaoke_remove', 'Retirer de la file')"
          @click="queue.splice(i, 1)"
        />
      </li>
    </ol>

    <form class="kk-form" @submit.prevent="find(search)">
      <v-text-field v-model="singer" :label="$t('music.ui.title.karaoke_singer', 'Qui chante ?')" variant="outlined" density="compact" hide-details />
      <v-text-field v-model="search" :label="$t('music.ui.title.karaoke_search', 'Titre ou artiste')" prepend-inner-icon="mdi-magnify" variant="outlined" density="compact" hide-details />
      <v-btn type="submit" color="var(--music-accent)" rounded="pill">
        {{ $t('music.ui.action.karaoke_search', 'Chercher') }}
      </v-btn>
    </form>
    <div class="kk-chips">
      <v-chip v-for="style in styles" :key="style" variant="outlined" @click="find(style)">{{ style }}</v-chip>
    </div>

    <v-progress-linear v-if="loading" indeterminate color="var(--music-accent)" />
    <v-alert v-else-if="message" type="info" variant="tonal">
      {{ message === 'none'
        ? $t('music.ui.msg.karaoke_none', 'Aucune vidéo KaraFun trouvée.')
        : $t('music.ui.msg.karaoke_failed', 'Recherche YouTube indisponible.') }}
    </v-alert>
    <ul v-else class="kk-list">
      <li v-for="video in results" :key="video.youtube_video_id!">
        <button type="button" class="kk-row" @click="add(video)">
          <img :src="`https://i.ytimg.com/vi/${video.youtube_video_id}/default.jpg`" alt="" width="64" height="48">
          <span class="kk-text">{{ video.title }}</span>
          <v-icon icon="mdi-playlist-plus" />
        </button>
      </li>
    </ul>
  </section>
</template>

<style scoped>
.kk { color: var(--ytm-text); }
.kk-title { font-size: 1.25rem; font-weight: 700; margin-bottom: 12px; }
.kk-stage { width: 100%; aspect-ratio: 16 / 9; }
.kk-stage:fullscreen { aspect-ratio: auto; }
.kk-screen, .kk-screen :deep(iframe) { width: 100%; height: 100%; }
.kk-now, .kk-form, .kk-chips { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; margin: 12px 0; }
.kk-now span { flex: 1; }
.kk-form > .v-input { flex: 1 1 200px; }
.kk-list { list-style: none; padding: 0; margin-bottom: 12px; background: var(--ytm-surface); border-radius: 12px; }
.kk-row { display: flex; align-items: center; gap: 12px; width: 100%; padding: 8px 12px; text-align: left; color: var(--ytm-text); }
button.kk-row:hover { background: var(--ytm-hover); }
.kk-text { flex: 1; min-width: 0; }
</style>
