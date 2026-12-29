<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from 'vue'
import MusicSingGame from './MusicSingGame.vue'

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
const tab = ref<'party' | 'game'>('party')
const game = ref<InstanceType<typeof MusicSingGame> | null>(null)
watch(tab, (value) => { if (value === 'game') player?.pauseVideo?.() })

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
  game.value?.halt()
}

defineExpose({ halt })
onBeforeUnmount(() => player?.destroy?.())
</script>

<template>
  <section class="kk">
    <h2 class="kk-title">{{ $t('music.ui.title.karaoke', 'Karaoké') }}</h2>

    <v-tabs v-model="tab" color="var(--music-accent)" class="mb-3">
      <v-tab value="party">{{ $t('music.ui.title.sing_party', 'Soirée') }}</v-tab>
      <v-tab value="game">{{ $t('music.ui.title.sing_game', 'Jeu au micro') }}</v-tab>
    </v-tabs>
    <MusicSingGame v-if="tab === 'game'" ref="game" @start="emit('start')" />
    <div v-show="tab === 'party'">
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

    <v-list v-if="queue.length" class="kk-list" rounded="lg" density="compact">
      <v-list-item
        v-for="(entry, i) in queue"
        :key="entry.key"
        :title="entry.title"
        :subtitle="entry.singer ? `🎤 ${entry.singer}` : undefined"
      >
        <template #append>
          <v-btn
            icon="mdi-close"
            variant="text"
            size="small"
            :aria-label="$t('music.ui.action.karaoke_remove', 'Retirer de la file')"
            @click="queue.splice(i, 1)"
          />
        </template>
      </v-list-item>
    </v-list>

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
    <v-list v-else class="kk-list" rounded="lg">
      <v-list-item
        v-for="video in results"
        :key="video.youtube_video_id!"
        :title="video.title"
        append-icon="mdi-playlist-plus"
        @click="add(video)"
      >
        <template #prepend>
          <v-avatar rounded="sm" size="48">
            <v-img :src="`https://i.ytimg.com/vi/${video.youtube_video_id}/default.jpg`" alt="" cover />
          </v-avatar>
        </template>
      </v-list-item>
    </v-list>
    </div>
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
.kk-list { margin-bottom: 12px; background: var(--ytm-surface); color: var(--ytm-text); }
</style>
