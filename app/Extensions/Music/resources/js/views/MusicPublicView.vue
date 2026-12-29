<script setup lang="ts">
import MusicBlindTest from '../components/MusicBlindTest.vue'
import MusicKaraoke from '../components/MusicKaraoke.vue'
import MusicRadio from '../components/MusicRadio.vue'
import MusicCharts, { type ChartEntry } from '../components/MusicCharts.vue'
import { onMounted, onUnmounted, ref, computed, watch, nextTick, reactive } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { translate as t } from '@shared/plugins/i18n'
import { apiClient } from '@shared/services/apiClient'
import { useAuthStore } from '@core/auth/store/auth.store'
import { useConvertRightsPreference } from '@core/settings/composables/useConvertRightsPreference'
import { useEngagementStore } from '@core/users/store/engagement.store'
import { PixelyPublicHeader } from '@design-system'
import { fetchTrackMeta, type TrackMeta } from '../composables/useTrackMeta'
import { buildFavoriteMetadata } from '../utils/favoriteMetadata'
import {
  isPlaylistable,
  usePersonalPlaylists,
  type PlaylistItem,
  type PlaylistSummary,
} from '../composables/usePersonalPlaylists'
import ConversionTray from '../components/ConversionTray.vue'
import {
  sourceUrlFor,
  useMediaConversion,
  type ConversionFormat,
} from '../composables/useMediaConversion'
import { extensionAccents } from '@design-system/tokens/design-tokens'
import { usePublicTheme } from '@shared/composables/usePublicTheme'

interface TrackItem {
  id: number | string
  title: string
  artist?: { name: string }
  album?: { title: string }
  artwork_url?: string | null
  source_type: string
  youtube_video_id?: string | null
  duration_ms?: number | null
  // Set on tracks listed from a personal playlist (needed to remove them).
  playlist_item_id?: number
  // Search results: "song" (audio-first track) or "video", like YouTube Music's sections.
  kind?: 'song' | 'video' | null
  // Chart entry whose video has not been looked up yet.
  chartQuery?: string
}

interface CategoryItem {
  id: string
  title: string
  subtitle: string
  description: string
  color: string
  image: string
  playlistId?: string
  searchQuery?: string
  tracks?: TrackItem[]
  // Set on cards that stand for one of the listener's own playlists.
  personalPlaylistId?: number
  // Set on the pseudo-playlist that lists the results of a search.
  isSearch?: boolean
}

interface SectionItem {
  id: string
  title: string
  playlists: CategoryItem[]
}

type ProviderNotice = 'lyrics_not_approved' | 'lyrics_unavailable' | 'youtube_unavailable'
type LyricsProviderNotice = Exclude<ProviderNotice, 'youtube_unavailable'>

// Light / dark: the dark mode is the music.youtube.com look (near-black surfaces,
// red accent on playback); the light mode keeps the original Pixely Music design.
const publicTheme = usePublicTheme()
const isDark = publicTheme.isDark
const themeColors = computed(() => isDark.value
  ? { header: '#030303', accent: '#ff0033' }
  : { header: extensionAccents.light.music.primary, accent: extensionAccents.light.music.primary })
// Menus and dialogs are teleported out of the page: give them the page theme explicitly.
const overlayTheme = computed(() => (isDark.value ? 'pixelyDark' : 'pixelyLight'))
const activeControlColor = computed(() => (isDark.value
  ? extensionAccents.dark.music.accent
  : extensionAccents.light.music.primary))

const router = useRouter()
const route = useRoute()
const authStore = useAuthStore()
const engagementStore = useEngagementStore()

const activeTab = ref<'videos' | 'musics' | 'albums' | 'top' | 'radio' | 'blindtest' | 'karaoke'>('videos')
const blindTest = ref<InstanceType<typeof MusicBlindTest> | null>(null)
const karaoke = ref<InstanceType<typeof MusicKaraoke> | null>(null)
const karaokeOpened = ref(false)
// Once opened, the radio stays mounted so it keeps playing while browsing.
const radioOpened = ref(false)
// The "Musiques" tab lists the site's own library: shown only when it has content.
const hasLocalLibrary = ref(false)
const selectedCategory = ref<CategoryItem | null>(null)
const tracks = ref<TrackItem[]>([])
const videos = ref<TrackItem[]>([])
const queue = ref<TrackItem[]>([])
const loading = ref(true)
const currentTrack = ref<TrackItem | null>(null)
const isPlaying = ref(false)
const isShuffled = ref(false)
const isRepeating = ref(false)
const currentTime = ref(0)
// 0 means "not known yet": the player reports the real length once the video loads.
const duration = ref(0)
const searchQuery = ref('')
const sections = ref<SectionItem[]>([])
const expandedSectionId = ref<string | null>(null)
// Separate provider state preserves the other notice when one provider recovers or fails.
const lyricsProviderNotice = ref<LyricsProviderNotice | null>(null)
const youtubeProviderUnavailable = ref(false)
const providerNotice = computed<ProviderNotice | null>(() =>
  lyricsProviderNotice.value ?? (youtubeProviderUnavailable.value ? 'youtube_unavailable' : null),
)
const categoryLoading = ref(false)
const categoryLoadFailed = ref(false)
let categoryRequestId = 0
let searchRequestId = 0
let ytPlayer: any = null
let progressTimer: number | null = null

// Lyrics Modal State & Availability cache
const lyricsModalOpen = ref(false)
const lyricsLoading = ref(false)
const lyricsData = ref<any>(null)
const lyricsNoMatch = ref(false)
const lyricsRequestFailed = ref(false)
const lyricsRequestFailureNotice = ref<'lyrics_not_approved' | 'lyrics_unavailable' | null>(null)
const lyricsAvailability = reactive<Record<string, boolean>>({})

const volume = ref(1)

// Keep provider failures in one page-level notice instead of repeating them in each track menu.
const providerNoticeText = computed(() => {
  if (providerNotice.value === 'lyrics_not_approved') {
    return t(
      'music.music.msg.public_lyrics_not_approved',
      'Public lyrics are unavailable because no rights-approved provider is configured.',
    )
  }
  if (providerNotice.value === 'lyrics_unavailable') {
    return t(
      'music.music.msg.public_lyrics_provider_unavailable',
      'Public lyrics are temporarily unavailable. Please try again later.',
    )
  }
  if (providerNotice.value === 'youtube_unavailable') {
    return t(
      'music.music.msg.youtube_provider_unavailable',
      'YouTube Music content is temporarily unavailable. Please try again later.',
    )
  }
  return ''
})

function markLyricsProviderFailure(status: number, code?: string): 'lyrics_not_approved' | 'lyrics_unavailable' {
  const notice = status === 403 || code === 'NO_PUBLIC_LYRICS_PROVIDER_APPROVED'
    ? 'lyrics_not_approved'
    : 'lyrics_unavailable'
  lyricsProviderNotice.value = notice
  return notice
}

function clearLyricsProviderNotice(): void {
  lyricsProviderNotice.value = null
}

function markYouTubeProviderFailure(): void {
  youtubeProviderUnavailable.value = true
}

function clearYouTubeProviderNotice(): void {
  youtubeProviderUnavailable.value = false
}

const baseList = computed(() => {
  if (selectedCategory.value && selectedCategory.value.tracks) {
    return selectedCategory.value.tracks
  }
  return activeTab.value === 'musics' ? tracks.value : videos.value
})

const activeQueue = computed(() => {
  return queue.value.length ? queue.value : baseList.value
})

// What the detail page lists: the whole playlist, or the search results of the chosen filter.
const displayedTracks = computed<TrackItem[]>(() => {
  const list = selectedCategory.value?.tracks ?? []
  if (!selectedCategory.value?.isSearch || searchFilter.value === 'all') return list
  return list.filter((item) => (item.kind ?? 'video') === searchFilter.value)
})

const searchCounts = computed(() => {
  const list = selectedCategory.value?.tracks ?? []
  return {
    all: list.length,
    song: list.filter((item) => item.kind === 'song').length,
    video: list.filter((item) => (item.kind ?? 'video') === 'video').length,
  }
})

const selectedCategoryTotal = computed(() => {
  const list = displayedTracks.value
  const totalMs = list.reduce((acc, t) => acc + (t.duration_ms || 0), 0)
  const m = Math.floor(totalMs / 60000)
  const s = Math.floor((totalMs % 60000) / 1000)
  return { count: list.length, total: `${m}:${s.toString().padStart(2, '0')}` }
})

const currentTrackIndex = computed(() => {
  if (!currentTrack.value) return -1
  return activeQueue.value.findIndex(item => String(item.id) === String(currentTrack.value?.id))
})

const favoritedTrackIds = computed(() => new Set(
  engagementStore.favorites
    .filter((f) => f.resource_type === 'music.track')
    .map((f) => f.resource_id),
))

async function fetchData(): Promise<void> {
  loading.value = true
  videos.value = []
  sections.value = []
  try {
    await Promise.all([loadTracks(), loadDefaultPlaylist(), fetchSections()])
    if (authStore.user) {
      await loadFavorites()
    }
  } finally {
    loading.value = false
  }
}

async function loadTracks(): Promise<void> {
  const res = await fetch('/api/v1/public/music/tracks')
  if (res.ok) {
    const data = await res.json()
    tracks.value = (data.data ?? data) as TrackItem[]
    for (const t of tracks.value) {
      checkLyricsAvailability(t)
    }
  }
}

async function loadDefaultPlaylist(): Promise<void> {
  try {
    const res = await fetch('/api/v1/public/music/playlist-videos?playlistId=RDCLAK5uy_ly6s4irLuZAcjEDwJmqcA_UtSipMyGgbQ')
    if (!res.ok) {
      videos.value = []
      markYouTubeProviderFailure()
      return
    }

    const data = await res.json()
    const items = (data.data ?? data) as TrackItem[]
    videos.value = items
    clearYouTubeProviderNotice()
    for (const t of items) {
      checkLyricsAvailability(t)
    }
    if (!currentTrack.value && items.length) {
      // Preload the first title as a cue so the player remains paused until a visitor presses play.
      selectTrack(items[0], false)
    }
  } catch {
    videos.value = []
    markYouTubeProviderFailure()
  }
}

async function fetchSections(): Promise<void> {
  sections.value = []
  try {
    const res = await fetch('/api/v1/public/music/playlists')
    if (!res.ok) {
      markYouTubeProviderFailure()
      return
    }

    const data = await res.json()
    const list = (data.data ?? data) as Array<Record<string, unknown>>
    const palette = ['#ff4d4d', '#14b8c4', '#7c3aed', '#f59e0b', '#ec4899', '#1e90ff', '#0e7c86', '#ef4444']
    sections.value = list.map((s, sIdx) => {
      const items = ((s as any).playlists ?? []) as Array<Record<string, unknown>>
      return {
        id: String(s.id ?? sIdx),
        title: String(s.title ?? 'Section'),
        playlists: items.map((p, idx) => ({
          id: String(p.id ?? idx),
          title: String(p.title ?? 'Playlist'),
          subtitle: String(p.subtitle ?? 'YouTube Music'),
          description: String(p.description ?? ''),
          color: palette[idx % palette.length],
          image: String(p.image ?? ''),
          playlistId: String(p.playlistId ?? p.id ?? ''),
        })),
      } as SectionItem
    })
    clearYouTubeProviderNotice()
  } catch {
    sections.value = []
    markYouTubeProviderFailure()
  }
}

async function checkLyricsAvailability(track: TrackItem): Promise<void> {
  const key = String(track.id)
  if (lyricsAvailability[key] !== undefined) return
  try {
    const artist = track.artist?.name ?? 'Unknown Artist'
    const title = track.title ?? 'Unknown Track'
    const res = await fetch(`/api/v1/public/lyrics/available?artist=${encodeURIComponent(artist)}&song=${encodeURIComponent(title)}`, {
      headers: { 'Accept': 'application/vnd.api+json' }
    })
    const json = await res.json().catch(() => ({})) as { available?: unknown; code?: string }
    if (!res.ok) {
      lyricsAvailability[key] = false
      markLyricsProviderFailure(res.status, json.code)
      return
    }

    if (typeof json.available !== 'boolean') {
      lyricsAvailability[key] = false
      markLyricsProviderFailure(503)
      return
    }
    lyricsAvailability[key] = json.available
    clearLyricsProviderNotice()
  } catch {
    lyricsAvailability[key] = false
    markLyricsProviderFailure(503)
  }
}

function hasLyrics(track: TrackItem): boolean {
  return lyricsAvailability[String(track.id)] === true
}

const lyricsLanguage = ref('')
const translation = ref('')
const translating = ref(false)
const translationError = ref('')
let translationRequest = 0
const lyricsLanguages = [
  { value: '', title: 'Original' }, { value: 'fr', title: 'Français' },
  { value: 'en', title: 'English' }, { value: 'es', title: 'Español' },
]

async function translateLyrics(): Promise<void> {
  const request = ++translationRequest
  translation.value = ''
  translationError.value = ''
  translating.value = false
  if (!lyricsLanguage.value || !lyricsData.value) return
  translating.value = true
  const query = new URLSearchParams({ artist: lyricsData.value.artist, song: lyricsData.value.title, language: lyricsLanguage.value })
  try {
    const res = await fetch(`/api/v1/public/lyrics/translation?${query}`, { headers: { Accept: 'application/vnd.api+json' } })
    const json = await res.json()
    if (request !== translationRequest) return
    if (res.ok && json.status === 'success') translation.value = json.data.lyrics
    else translationError.value = json.code === 'translation_not_configured'
      ? t('music.ui.msg.translation_off', 'La traduction n’est pas activée sur ce site.')
      : t('music.ui.msg.translation_failed', 'Traduction indisponible pour le moment.')
  } catch {
    if (request === translationRequest) translationError.value = t('music.ui.msg.translation_failed', 'Traduction indisponible pour le moment.')
  } finally {
    if (request === translationRequest) translating.value = false
  }
}

async function openLyrics(track: TrackItem): Promise<void> {
  lyricsLanguage.value = ''
  void translateLyrics()
  lyricsModalOpen.value = true
  lyricsLoading.value = true
  lyricsData.value = null
  lyricsNoMatch.value = false
  lyricsRequestFailed.value = false
  lyricsRequestFailureNotice.value = null
  try {
    const artist = track.artist?.name ?? 'Unknown Artist'
    const title = track.title ?? 'Unknown Track'
    const res = await fetch(`/api/v1/public/lyrics?artist=${encodeURIComponent(artist)}&song=${encodeURIComponent(title)}&timestamps=true`, {
      headers: { 'Accept': 'application/vnd.api+json' }
    })
    const json = await res.json().catch(() => ({})) as { status?: string; data?: any; code?: string }
    if (!res.ok) {
      lyricsRequestFailed.value = true
      lyricsRequestFailureNotice.value = markLyricsProviderFailure(res.status, json.code)
      return
    }

    clearLyricsProviderNotice()
    if (json.status === 'no_match') {
      lyricsNoMatch.value = true
      lyricsAvailability[String(track.id)] = false
      return
    }
    lyricsData.value = json.data ?? json
  } catch {
    lyricsRequestFailed.value = true
    lyricsRequestFailureNotice.value = markLyricsProviderFailure(503)
  } finally {
    lyricsLoading.value = false
  }
}

function loadYouTubeAPI(): Promise<void> {
  return new Promise((resolve) => {
    if ((window as any).YT && (window as any).YT.Player) {
      resolve()
      return
    }
    const tag = document.createElement('script')
    tag.src = 'https://www.youtube.com/iframe_api'
    const firstScript = document.getElementsByTagName('script')[0]
    firstScript.parentNode?.insertBefore(tag, firstScript)
    ;(window as any).onYouTubeIframeAPIReady = () => resolve()
  })
}

function destroyPlayer(): void {
  stopProgressTimer()
  if (ytPlayer) {
    try { ytPlayer.destroy() } catch { /* ignore */ }
    ytPlayer = null
  }
}

function initPlayer(videoId?: string, autoplay = true): void {
  destroyPlayer()
  const el = document.getElementById('yt-player')
  if (!el) return
  ytPlayer = new (window as any).YT.Player('yt-player', {
    height: '100%',
    width: '100%',
    videoId: videoId ?? '',
    playerVars: {
      autoplay: autoplay ? 1 : 0,
      controls: 1,
      rel: 0,
      showinfo: 0,
      modestbranding: 1,
      fs: 1,
      disablekb: 1,
      enablejsapi: 1,
    },
    events: {
      onReady: () => {
        try { ytPlayer?.setVolume(volume.value * 100) } catch { /* ignore */ }
      },
      onStateChange: (e: any) => {
        const YT = (window as any).YT
        if (e.data === YT.PlayerState.PLAYING) {
          isPlaying.value = true
          try { duration.value = ytPlayer.getDuration() || duration.value } catch { /* ignore */ }
          startProgressTimer()
        } else if (e.data === YT.PlayerState.PAUSED) {
          isPlaying.value = false
          stopProgressTimer()
        } else if (e.data === YT.PlayerState.ENDED) {
          isPlaying.value = false
          stopProgressTimer()
          if (isRepeating.value) {
            try { ytPlayer.seekTo(0); ytPlayer.playVideo(); startProgressTimer() } catch { /* ignore */ }
          } else {
            nextTrack()
          }
        }
      },
      onError: () => {
        isPlaying.value = false
        stopProgressTimer()
      },
    },
  })
}

function loadVideo(videoId: string, autoplay = true): void {
  if (!ytPlayer) {
    initPlayer(videoId, autoplay)
    return
  }
  try {
    if (autoplay) ytPlayer.loadVideoById(videoId)
    else ytPlayer.cueVideoById(videoId)
  } catch { /* ignore */ }
}

function startProgressTimer(): void {
  stopProgressTimer()
  progressTimer = window.setInterval(() => {
    if (isPlaying.value && ytPlayer) {
      try {
        currentTime.value = ytPlayer.getCurrentTime()
        duration.value = ytPlayer.getDuration() || duration.value
      } catch { /* ignore */ }
    }
  }, 1000)
}

function stopProgressTimer(): void {
  if (progressTimer) {
    clearInterval(progressTimer)
    progressTimer = null
  }
}

// Search results are shown like a playlist page (same rows, menus and queue), without
// touching the default hitlist: closing the results brings the hitlist back as it was.
type SearchFilter = 'all' | 'song' | 'video'
const searchFilter = ref<SearchFilter>('all')

const suggestions = ref<string[]>([])
let suggestTimer = 0
let suggestRequest = 0
watch(searchQuery, (value) => {
  window.clearTimeout(suggestTimer)
  const request = ++suggestRequest
  const query = value.trim()
  if (!query || activeTab.value === 'radio') {
    suggestions.value = []
    return
  }
  suggestTimer = window.setTimeout(async () => {
    try {
      const res = await fetch('/api/v1/public/music/search-suggestions?q=' + encodeURIComponent(query))
      const items = res.ok ? (await res.json()).data : []
      if (request === suggestRequest) suggestions.value = items
    } catch {
      if (request === suggestRequest) suggestions.value = []
    }
  }, 200)
})

async function searchYouTube(): Promise<void> {
  const query = searchQuery.value.trim()
  if (!query) {
    if (selectedCategory.value?.isSearch) closeCategory()
    return
  }

  const requestId = ++searchRequestId
  categoryRequestId += 1
  searchFilter.value = 'all'
  selectedCategory.value = {
    id: 'search',
    title: t('music.ui.msg.search_results_for', 'Résultats pour « :query »', { query }),
    subtitle: '',
    description: '',
    color: '#212121',
    image: '',
    tracks: [],
    isSearch: true,
    searchQuery: query,
  }
  categoryLoading.value = true
  categoryLoadFailed.value = false

  try {
    const res = await fetch('/api/v1/public/music/youtube-search?q=' + encodeURIComponent(query))
    // A slow answer to an earlier query must not replace the current results.
    if (requestId !== searchRequestId) return

    if (!res.ok) {
      categoryLoadFailed.value = true
      markYouTubeProviderFailure()
      return
    }

    const data = await res.json()
    const items = (data.data ?? data) as TrackItem[]
    clearYouTubeProviderNotice()
    for (const item of items) {
      checkLyricsAvailability(item)
    }
    if (selectedCategory.value?.isSearch) selectedCategory.value.tracks = items
  } catch {
    if (requestId === searchRequestId) {
      categoryLoadFailed.value = true
      markYouTubeProviderFailure()
    }
  } finally {
    if (requestId === searchRequestId) categoryLoading.value = false
  }
}

async function loadFavorites(): Promise<void> {
  try {
    await engagementStore.loadFavorites('music.track')
  } catch {
    // Ignore if unauthenticated
  }
}

function isFavorited(track: TrackItem | null | undefined): boolean {
  if (!track || !authStore.user) return false
  return favoritedTrackIds.value.has(String(track.id))
}

// Best-effort lookup of the clean metadata of a YouTube track (never throws).
async function resolveMeta(track: TrackItem): Promise<TrackMeta | undefined> {
  if (!track.youtube_video_id) return undefined
  return (await fetchTrackMeta([track.youtube_video_id]))[track.youtube_video_id]
}

// The same track with its clean title/artist and a duration, for stored playlists.
async function withResolvedMeta(track: TrackItem): Promise<TrackItem> {
  const meta = await resolveMeta(track)
  if (!meta) return track
  return {
    ...track,
    title: meta.title,
    artist: meta.artist ? { name: meta.artist } : track.artist,
    duration_ms: track.duration_ms && track.duration_ms > 0 ? track.duration_ms : meta.duration_ms,
    artwork_url: track.artwork_url ?? meta.artwork_url,
  }
}

async function toggleFavorite(track: TrackItem | null | undefined): Promise<void> {
  if (!track || !authStore.user) return
  if (isFavorited(track)) {
    await engagementStore.removeFavorite('music.track', String(track.id))
  } else {
    // Keep what the account space needs to show the favorite on its own:
    // artist, clean title, duration, year and cover.
    const meta = await resolveMeta(track)
    await engagementStore.addFavorite('music.track', String(track.id), buildFavoriteMetadata(track, meta))
  }
}

// Search results queue up like on YouTube Music: playing one continues with the next result.
function playFromDetail(track: TrackItem): void {
  if (selectedCategory.value?.isSearch) queue.value = displayedTracks.value.slice()
  selectTrack(track)
}

function playAllFromDetail(): void {
  const first = displayedTracks.value[0]
  if (first) playFromDetail(first)
}

// Plays are kept in the listener's history (best effort, one entry per started track).
let lastRecordedPlayId = ''
async function recordPlay(track: TrackItem): Promise<void> {
  if (!authStore.user || !track.youtube_video_id || lastRecordedPlayId === String(track.id)) return
  lastRecordedPlayId = String(track.id)
  try {
    const meta = await resolveMeta(track)
    await apiClient.post('/me/history', {
      resource_type: 'music.track',
      resource_id: String(track.id),
      action: 'played',
      metadata: buildFavoriteMetadata(track, meta),
    })
  } catch {
    // History is an enrichment: never get in the way of the music.
  }
}

function selectTrack(track: TrackItem, autoplay = true): void {
  if (!track.youtube_video_id && track.chartQuery) {
    void resolveChartTrack(track, autoplay)
    return
  }
  // Only a track that really starts playing is a listen: the one preloaded at page load is not.
  if (autoplay) void recordPlay(track)
  currentTrack.value = track
  isPlaying.value = autoplay
  currentTime.value = 0
  duration.value = track.duration_ms ? track.duration_ms / 1000 : 0
  checkLyricsAvailability(track)
  nextTick(() => {
    const videoId = track.youtube_video_id ?? ''
    if (!videoId) return
    loadVideo(videoId, autoplay)
    if (autoplay) {
      setTimeout(() => {
        try { ytPlayer?.playVideo() } catch { /* ignore */ }
      }, 300)
    }
  })
}

function togglePlay(): void {
  if (ytPlayer) {
    try {
      if (isPlaying.value) ytPlayer.pauseVideo()
      else ytPlayer.playVideo()
    } catch { /* ignore */ }
    return
  }
  isPlaying.value = !isPlaying.value
}

function seekTo(event: MouseEvent): void {
  const target = event.currentTarget as HTMLElement
  const rect = target.getBoundingClientRect()
  const ratio = Math.min(Math.max((event.clientX - rect.left) / rect.width, 0), 1)
  if (duration.value <= 0) return
  const seconds = ratio * duration.value
  currentTime.value = seconds
  try { ytPlayer?.seekTo(seconds, true) } catch { /* ignore */ }
}

// Let keyboard users nudge the fixed player timeline in five-second increments.
function seekBy(offsetSeconds: number): void {
  if (duration.value <= 0) return
  currentTime.value = Math.min(Math.max(currentTime.value + offsetSeconds, 0), duration.value)
  try { ytPlayer?.seekTo(currentTime.value, true) } catch { /* ignore */ }
}

function toggleShuffle(): void {
  isShuffled.value = !isShuffled.value
}

function toggleRepeat(): void {
  isRepeating.value = !isRepeating.value
}

function toggleMute(): void {
  volume.value = volume.value > 0 ? 0 : 1
}

async function toggleFullscreen(): Promise<void> {
  const playerFrame = ytPlayer?.getIframe() as HTMLElement | undefined
  if (!playerFrame) return

  try {
    if (document.fullscreenElement) await document.exitFullscreen()
    else await playerFrame.requestFullscreen()
  } catch {
    // Keep playback controls usable when the browser blocks fullscreen access.
  }
}

function nextTrack(): void {
  const list = activeQueue.value
  if (list.length === 0) return
  let nextIdx = currentTrackIndex.value + 1
  if (isShuffled.value) {
    nextIdx = Math.floor(Math.random() * list.length)
  } else if (nextIdx >= list.length) {
    nextIdx = 0
  }
  selectTrack(list[nextIdx])
}

function prevTrack(): void {
  const list = activeQueue.value
  if (list.length === 0) return
  let prevIdx = currentTrackIndex.value - 1
  if (prevIdx < 0) {
    prevIdx = list.length - 1
  }
  selectTrack(list[prevIdx])
}

function addToQueue(track: TrackItem): void {
  if (!queue.value.length) {
    queue.value = [...baseList.value]
  }
  if (!queue.value.some(t => String(t.id) === String(track.id))) {
    queue.value.push(track)
  }
}

function playNext(track: TrackItem): void {
  if (!queue.value.length) {
    queue.value = [...baseList.value]
  }
  const idx = currentTrackIndex.value >= 0 ? currentTrackIndex.value + 1 : 0
  queue.value.splice(idx, 0, track)
}

function removeFromQueue(track: TrackItem): void {
  const list = queue.value.length ? queue.value : baseList.value
  queue.value = list.filter(t => String(t.id) !== String(track.id))
}

// Total length: "--:--" until it is really known (never a made-up value).
function formatDuration(seconds: number): string {
  return seconds > 0 ? formatTime(seconds) : '--:--'
}

function formatTime(seconds: number): string {
  const m = Math.floor(seconds / 60)
  const s = Math.floor(seconds % 60)
  return `${m}:${s.toString().padStart(2, '0')}`
}

function formatMs(ms: number | null | undefined): string {
  if (!ms) return '--:--'
  const s = Math.floor(ms / 1000)
  const m = Math.floor(s / 60)
  const sec = s % 60
  return `${m}:${sec.toString().padStart(2, '0')}`
}

function decodeHtml(text: string | null | undefined): string {
  if (!text) return ''
  const ta = document.createElement('textarea')
  ta.innerHTML = text
  return ta.value
}

async function openCategory(cat: CategoryItem): Promise<void> {
  if (cat.personalPlaylistId !== undefined) {
    await openPersonalPlaylist(cat)
    return
  }
  selectedCategory.value = cat
  const requestId = ++categoryRequestId
  categoryLoading.value = true
  categoryLoadFailed.value = false
  cat.tracks = []
  let url = '/api/v1/public/music/youtube-search?q=' + encodeURIComponent(cat.searchQuery || decodeHtml(cat.title))
  if (cat.playlistId) {
    url = '/api/v1/public/music/playlist-videos?playlistId=' + cat.playlistId
  }

  try {
    const res = await fetch(url)
    if (!res.ok) {
      if (requestId === categoryRequestId) {
        categoryLoadFailed.value = true
        markYouTubeProviderFailure()
      }
      return
    }

    const data = await res.json()
    if (requestId !== categoryRequestId) return
    cat.tracks = (data.data ?? data) as TrackItem[]
    clearYouTubeProviderNotice()
    for (const t of (cat.tracks ?? [])) {
      checkLyricsAvailability(t)
    }
  } catch {
    if (requestId === categoryRequestId) {
      cat.tracks = []
      categoryLoadFailed.value = true
      markYouTubeProviderFailure()
    }
  } finally {
    if (requestId === categoryRequestId) {
      categoryLoading.value = false
    }
  }
}

function closeCategory(): void {
  if (selectedCategory.value?.isSearch) {
    searchRequestId += 1
    searchQuery.value = ''
  }
  categoryRequestId += 1
  categoryLoading.value = false
  categoryLoadFailed.value = false
  selectedCategory.value = null
}

function visiblePlaylists(section: SectionItem): CategoryItem[] {
  if (expandedSectionId.value === section.id) return section.playlists
  return section.playlists.slice(0, 5)
}

watch(searchQuery, (query) => {
  if (!query.trim() && selectedCategory.value?.isSearch) closeCategory()
})

watch(currentTrack, (track) => {
  if (!track?.youtube_video_id) destroyPlayer()
  if (track) checkLyricsAvailability(track)
})

watch(volume, (v) => {
  if (ytPlayer) { try { ytPlayer.setVolume(v * 100) } catch { /* ignore */ } }
})

// --- MP3 / MP4 conversion (Media Converter extension) -----------------------
// Offered only to signed-in users, and only when the extension is enabled and
// ready, exactly like the other account-bound options.
const mediaConversion = useMediaConversion()
const convertRights = useConvertRightsPreference()
const canConvert = computed(() => Boolean(authStore.user) && mediaConversion.available.value === true)
const convertDialog = reactive<{ open: boolean; track: TrackItem | null; format: ConversionFormat; rights: boolean }>({
  open: false,
  track: null,
  format: 'mp3',
  rights: false,
})
const notice = reactive<{ open: boolean; color: 'success' | 'error' | 'info'; text: string }>({
  open: false,
  color: 'info',
  text: '',
})

function isConvertible(track: TrackItem): boolean {
  return sourceUrlFor(track) !== null
}

function notify(color: 'success' | 'error' | 'info', text: string): void {
  notice.color = color
  notice.text = text
  notice.open = true
}

function openConvertDialog(track: TrackItem, format: ConversionFormat): void {
  convertDialog.track = track
  convertDialog.format = format
  convertDialog.rights = false
  convertDialog.open = true
  void convertRights.load().then((preferred) => {
    if (preferred && convertDialog.open) convertDialog.rights = true
  })
}

async function confirmConvert(): Promise<void> {
  const track = convertDialog.track
  if (!track || !convertDialog.rights) return

  convertDialog.open = false

  // The tray shows the whole lifecycle (progress, success, failure): nothing to add here.
  await mediaConversion.convert(track, convertDialog.format).catch(() => undefined)
}

// Running conversion of the song that is playing (drives the ring in the footer).
const currentConversion = computed(() => {
  const track = currentTrack.value
  if (!track) return null
  return mediaConversion.tray.value.find(
    (item) => item.key === String(track.id) && (item.status === 'queued' || item.status === 'processing'),
  ) ?? null
})

// --- Favorites & personal playlists (signed-in listeners) -------------------
// Same rule as the other account-bound options: only for a signed-in user.
const personalPlaylists = usePersonalPlaylists()
const playlistDialog = reactive<{ open: boolean; track: TrackItem | null; newName: string; saving: boolean }>({
  open: false,
  track: null,
  newName: '',
  saving: false,
})
const deletePlaylistDialog = reactive<{ open: boolean; saving: boolean }>({ open: false, saving: false })

const PLAYLIST_COVER_PLACEHOLDER = `data:image/svg+xml;utf8,${encodeURIComponent(
  '<svg xmlns="http://www.w3.org/2000/svg" width="400" height="400"><rect width="400" height="400" fill="#212121"/><text x="200" y="240" font-size="140" text-anchor="middle" fill="#6b7280">♪</text></svg>',
)}`

function personalCategory(playlist: PlaylistSummary): CategoryItem {
  return {
    id: `user-${playlist.id}`,
    title: playlist.name,
    subtitle: t('music.ui.msg.count_tracks', ':count titres', { count: playlist.items_count }),
    description: '',
    color: '#212121',
    image: playlist.cover_url ?? PLAYLIST_COVER_PLACEHOLDER,
    personalPlaylistId: playlist.id,
  }
}

// "Mes playlists" is shown first, above the YouTube sections, once the listener has one.
const displaySections = computed<SectionItem[]>(() => {
  const mine = personalPlaylists.playlists.value
  if (!authStore.user || mine.length === 0) return sections.value
  return [
    { id: 'mine', title: t('music.ui.title.my_playlists', 'Mes playlists'), playlists: mine.map(personalCategory) },
    ...sections.value,
  ]
})

function itemToTrack(item: PlaylistItem): TrackItem {
  return {
    id: item.youtube_video_id,
    title: item.title,
    artist: { name: item.artist ?? '' },
    artwork_url: item.artwork_url,
    source_type: 'youtube',
    youtube_video_id: item.youtube_video_id,
    duration_ms: item.duration_ms,
    playlist_item_id: item.id,
  }
}

async function openPersonalPlaylist(cat: CategoryItem): Promise<void> {
  if (cat.personalPlaylistId === undefined) return
  selectedCategory.value = cat
  const requestId = ++categoryRequestId
  categoryLoading.value = true
  categoryLoadFailed.value = false
  cat.tracks = []

  try {
    const detail = await personalPlaylists.open(cat.personalPlaylistId)
    if (requestId !== categoryRequestId) return
    cat.tracks = detail.items.map(itemToTrack)
  } catch {
    if (requestId === categoryRequestId) categoryLoadFailed.value = true
  } finally {
    if (requestId === categoryRequestId) categoryLoading.value = false
  }
}

async function toggleFavoriteFromMenu(track: TrackItem): Promise<void> {
  const wasFavorite = isFavorited(track)
  try {
    await toggleFavorite(track)
    notify('success', wasFavorite
      ? t('music.ui.msg.favorite_removed', 'Retiré des favoris.')
      : t('music.ui.msg.favorite_added', 'Ajouté aux favoris.'))
  } catch {
    notify('error', t('music.ui.msg.action_failed', 'Action impossible pour le moment. Réessayez.'))
  }
}

function openPlaylistDialog(track: TrackItem): void {
  playlistDialog.track = track
  playlistDialog.newName = ''
  playlistDialog.open = true
  personalPlaylists.load().catch(() => notify('error', t('music.ui.msg.action_failed', 'Action impossible pour le moment. Réessayez.')))
}

async function addTrackToPlaylist(playlist: PlaylistSummary): Promise<void> {
  const track = playlistDialog.track
  if (!track || playlistDialog.saving) return
  playlistDialog.saving = true
  try {
    const result = await personalPlaylists.addTrack(playlist.id, await withResolvedMeta(track))
    playlistDialog.open = false
    notify('success', result === 'exists'
      ? t('music.ui.msg.already_in_playlist', 'Déjà dans « :name ».', { name: playlist.name })
      : t('music.ui.msg.added_to_playlist', 'Ajouté à « :name ».', { name: playlist.name }))
  } catch {
    notify('error', t('music.ui.msg.action_failed', 'Action impossible pour le moment. Réessayez.'))
  } finally {
    playlistDialog.saving = false
  }
}

async function createPlaylistAndAdd(): Promise<void> {
  const name = playlistDialog.newName.trim()
  if (!name || playlistDialog.saving) return
  playlistDialog.saving = true
  try {
    const playlist = await personalPlaylists.create(name)
    playlistDialog.saving = false
    await addTrackToPlaylist(playlist)
  } catch {
    notify('error', t('music.ui.msg.action_failed', 'Action impossible pour le moment. Réessayez.'))
  } finally {
    playlistDialog.saving = false
  }
}

async function removeFromPersonalPlaylist(track: TrackItem): Promise<void> {
  const cat = selectedCategory.value
  if (!cat || cat.personalPlaylistId === undefined || track.playlist_item_id === undefined) return
  try {
    await personalPlaylists.removeItem(cat.personalPlaylistId, track.playlist_item_id)
    cat.tracks = (cat.tracks ?? []).filter((item) => item.playlist_item_id !== track.playlist_item_id)
    notify('success', t('music.ui.msg.removed_from_playlist', 'Retiré de la playlist.'))
  } catch {
    notify('error', t('music.ui.msg.action_failed', 'Action impossible pour le moment. Réessayez.'))
  }
}

async function confirmDeletePlaylist(): Promise<void> {
  const cat = selectedCategory.value
  if (!cat || cat.personalPlaylistId === undefined || deletePlaylistDialog.saving) return
  deletePlaylistDialog.saving = true
  try {
    await personalPlaylists.remove(cat.personalPlaylistId)
    deletePlaylistDialog.open = false
    closeCategory()
    notify('success', t('music.ui.msg.playlist_deleted', 'Playlist supprimée.'))
  } catch {
    notify('error', t('music.ui.msg.action_failed', 'Action impossible pour le moment. Réessayez.'))
  } finally {
    deletePlaylistDialog.saving = false
  }
}

// Load the listener's playlists as soon as a user is known; forget them on sign-out.
watch(() => authStore.user, (user) => {
  if (user) {
    void personalPlaylists.load().catch(() => { /* the section simply stays hidden */ })
  } else {
    personalPlaylists.reset()
  }
})

// The probe is cheap and cached; run it as soon as a user is known.
watch(() => authStore.user, (user) => {
  if (user) void mediaConversion.probe()
})

// A chart entry is only a name: its video is looked up when (and only when) it is played.
const chartNow = ref('')
const chartFailed = ref(false)
let chartRequest = 0

function playChart(entry: ChartEntry, entries: ChartEntry[], suffix = ''): void {
  queue.value = entries.map((item) => ({
    id: `chart:${item.artist}:${item.title}`,
    title: item.title,
    artist: { name: item.artist },
    artwork_url: item.image,
    source_type: 'youtube',
    youtube_video_id: null,
    chartQuery: `${item.artist} ${item.title} ${suffix}`.trim(),
  }))
  const index = entries.indexOf(entry)
  const track = queue.value[index]
  if (track) selectTrack(track)
}

async function resolveChartTrack(track: TrackItem, autoplay: boolean): Promise<void> {
  const request = ++chartRequest
  chartFailed.value = false
  chartNow.value = String(track.id)
  try {
    const res = await fetch('/api/v1/public/music/youtube-search?q=' + encodeURIComponent(track.chartQuery ?? ''))
    if (!res.ok) throw new Error()
    const body = await res.json()
    const items = (body.data ?? body) as TrackItem[]
    const found = items.find((item) => item.kind === 'song' && item.youtube_video_id) ?? items.find((item) => item.youtube_video_id)
    if (!found) throw new Error()
    if (request !== chartRequest) return
    const index = queue.value.findIndex((item) => item.id === track.id)
    if (index === -1) return
    queue.value[index] = found
    selectTrack(found, autoplay)
  } catch {
    if (request !== chartRequest) return
    chartNow.value = ''
    chartFailed.value = true
  }
}

function silencePlayer(): void {
  if (isPlaying.value) togglePlay()
}

watch(isPlaying, (playing) => {
  if (!playing) return
  blindTest.value?.halt()
  karaoke.value?.halt()
})

// Phones: the header hides its tabs, so the same ones are listed in a scrollable bar.
const mobileTabs = [
  { value: 'videos', icon: 'mdi-home', label: 'music.ui.action.home', fallback: 'Accueil' },
  { value: 'musics', icon: 'mdi-music', label: 'music.ui.action.musics', fallback: 'Musiques' },
  { value: 'albums', icon: 'mdi-album', label: 'music.ui.action.albums', fallback: 'Albums' },
  { value: 'top', icon: 'mdi-chart-line', label: 'music.ui.action.top_50', fallback: 'Top 50' },
  { value: 'radio', icon: 'mdi-radio', label: 'music.ui.action.radio', fallback: 'Radio' },
  { value: 'karaoke', icon: 'mdi-microphone-variant', label: 'music.ui.action.karaoke', fallback: 'Karaoké' },
  { value: 'blindtest', icon: 'mdi-head-question', label: 'music.ui.action.blindtest', fallback: 'Blind test' },
] as const

function openTab(tab: (typeof mobileTabs)[number]['value']): void {
  activeTab.value = tab
  if (tab === 'radio') radioOpened.value = true
  if (tab === 'karaoke') karaokeOpened.value = true
  closeCategory()
}

// The player bar's height varies: keep the columns above it, never underneath.
const playerBar = ref<HTMLElement | null>(null)
const playerHeight = ref(0)
let playerObserver: ResizeObserver | null = null
watch(playerBar, (bar) => {
  playerObserver?.disconnect()
  playerHeight.value = bar?.offsetHeight ?? 0
  if (bar && typeof ResizeObserver !== 'undefined') {
    playerObserver = new ResizeObserver(() => { playerHeight.value = bar.offsetHeight })
    playerObserver.observe(bar)
  }
})

// Only the videos tab has the player column and bar; the others use the whole screen.
const immersive = computed(() => activeTab.value !== 'videos')
const miniOpen = ref(true)
const miniPlayer = computed(() => immersive.value && miniOpen.value && currentTrack.value !== null
  && ['musics', 'albums', 'top'].includes(activeTab.value))
watch(isPlaying, (playing) => { if (playing) miniOpen.value = true })
watch(activeTab, (tab, previous) => {
  if (tab === 'radio' || previous === 'radio') searchQuery.value = ''
  if (['radio', 'karaoke', 'blindtest'].includes(tab)) silencePlayer()
})

function closeMini(): void {
  silencePlayer()
  miniOpen.value = false
}

function onHeaderSearch(): void {
  // On the radio tab the field filters the stations as you type.
  if (activeTab.value === 'radio') return
  activeTab.value = 'videos'
  void searchYouTube()
}

async function loadCapabilities(): Promise<void> {
  try {
    const res = await fetch('/api/v1/public/music/capabilities', { headers: { Accept: 'application/json' } })
    const data = res.ok ? await res.json() : null
    hasLocalLibrary.value = data?.data?.local_library === true
  } catch {
    hasLocalLibrary.value = false
  }
  // Never leave the visitor on a tab that is not offered.
  if (!hasLocalLibrary.value && activeTab.value === 'musics') activeTab.value = 'videos'
}

// Deep links used by the account space: ?play=<videoId> plays a track,
// ?playlist=<id> plays one of the listener's own playlists.
async function handleDeepLink(): Promise<void> {
  const { play, playlist } = route.query
  if (play === undefined && playlist === undefined) return

  // Consume the link first so a refresh does not start the music again.
  void router.replace({ query: {} })

  if (typeof play === 'string' && /^[A-Za-z0-9_-]{6,32}$/.test(play)) {
    const meta = authStore.user ? (await fetchTrackMeta([play]))[play] : undefined
    const track: TrackItem = {
      id: play,
      title: meta?.title ?? play,
      artist: meta?.artist ? { name: meta.artist } : undefined,
      artwork_url: meta?.artwork_url ?? null,
      source_type: 'youtube',
      youtube_video_id: play,
      duration_ms: meta?.duration_ms ?? null,
    }
    queue.value = [track, ...activeQueue.value.filter((item) => String(item.id) !== play)]
    selectTrack(track)
    return
  }

  if (typeof playlist === 'string' && /^\d+$/.test(playlist) && authStore.user) {
    try {
      const detail = await personalPlaylists.open(Number(playlist))
      const tracks = detail.items.map(itemToTrack)
      if (tracks.length > 0) {
        queue.value = tracks
        selectTrack(tracks[0])
      }
    } catch {
      notify('error', t('music.ui.msg.action_failed', 'Action impossible pour le moment. Réessayez.'))
    }
  }
}

onMounted(async () => {
  if (!authStore.initialized) {
    await authStore.checkAuth()
  }
  if (authStore.user) {
    void mediaConversion.probe()
    void personalPlaylists.load().catch(() => { /* the section simply stays hidden */ })
  }
  void loadCapabilities()
  await loadYouTubeAPI()
  await fetchData()
  await handleDeepLink()
})

onUnmounted(() => {
  stopProgressTimer()
  destroyPlayer()
})
</script>

<template>
  <div
    class="zm-app"
    :class="{ 'zm-dark': isDark }"
    :style="{ '--music-accent': themeColors.accent }"
  >
    <h1 class="sr-only">
      Pixely Music
    </h1>
    <PixelyPublicHeader
      v-model:search-query="searchQuery"
      :search-suggestions="activeTab === 'radio' ? [] : suggestions"
      home-to="/pixely-music"
      extension-name="Music"
      :extension-accent="themeColors.header"
      show-theme-toggle
      :is-dark="isDark"
      :search-placeholder="activeTab === 'radio'
        ? t('music.ui.title.radio_search', 'Rechercher une radio')
        : t('music.music.public.search_placeholder', 'Rechercher un artiste, un titre, un album…')"
      :is-authenticated="Boolean(authStore.user)"
      :user-name="authStore.user?.name"
      :user-email="authStore.user?.email"
      @search="onHeaderSearch"
      @theme-toggle="publicTheme.toggle"
      @login="router.push({ name: 'music.login' })"
      @register="router.push({ name: 'music.register' })"
      @logout="authStore.logout(); router.push('/pixely-music')"
      @profile="router.push('/pixely-music/account/favorites')"
    >
      <template #nav>
        <div class="zm-nav-tabs">
          <button
            class="zm-nav-tab"
            :class="{ active: activeTab === 'videos' && !selectedCategory }"
            @click="activeTab = 'videos'; closeCategory()"
          >
            {{ $t('music.ui.action.videos', 'Vidéos') }}
          </button>
          <button
            v-if="hasLocalLibrary"
            class="zm-nav-tab"
            :class="{ active: activeTab === 'musics' && !selectedCategory }"
            @click="activeTab = 'musics'; closeCategory()"
          >
            {{ $t('music.ui.action.music', 'Musiques') }}
          </button>
          <button
            class="zm-nav-tab"
            :class="{ active: activeTab === 'albums' && !selectedCategory }"
            @click="activeTab = 'albums'; closeCategory()"
          >
            {{ $t('music.ui.action.albums', 'Albums') }}
          </button>
          <button
            class="zm-nav-tab"
            :class="{ active: activeTab === 'top' && !selectedCategory }"
            @click="activeTab = 'top'; closeCategory()"
          >
            {{ $t('music.ui.action.top_50', 'Top 50') }}
          </button>
          <button
            class="zm-nav-tab"
            :class="{ active: activeTab === 'radio' && !selectedCategory }"
            @click="activeTab = 'radio'; radioOpened = true; closeCategory()"
          >
            {{ $t('music.ui.action.radio', 'Radio') }}
          </button>
          <button
            class="zm-nav-tab"
            :class="{ active: activeTab === 'karaoke' && !selectedCategory }"
            @click="activeTab = 'karaoke'; karaokeOpened = true; closeCategory()"
          >
            {{ $t('music.ui.action.karaoke', 'Karaoké') }}
          </button>
          <button
            class="zm-nav-tab"
            :class="{ active: activeTab === 'blindtest' && !selectedCategory }"
            @click="activeTab = 'blindtest'; closeCategory()"
          >
            {{ $t('music.ui.action.blindtest', 'Blind test') }}
          </button>
        </div>
      </template>
    </PixelyPublicHeader>

    <v-tabs
      :model-value="selectedCategory ? null : activeTab"
      class="zm-mobile-tabs"
      color="var(--music-accent)"
      show-arrows
      :aria-label="$t('music.ui.title.sections', 'Rubriques')"
    >
      <v-tab
        v-for="tab in mobileTabs"
        :key="tab.value"
        :value="tab.value"
        :prepend-icon="tab.icon"
        @click="openTab(tab.value)"
      >
        {{ $t(tab.label, tab.fallback) }}
      </v-tab>
    </v-tabs>

    <div
      class="zm-shell"
      :class="{ 'is-full': immersive, 'has-mini': miniPlayer }"
      :style="immersive ? { bottom: '0px' } : playerHeight ? { bottom: `${playerHeight}px` } : undefined"
    >
      <aside
        class="zm-sidebar"
        data-testid="now-playing-section"
      >
        <h2 class="zm-sidebar-title">
          {{ $t('music.ui.title.now_playing', 'En lecture') }}
        </h2>

        <div class="zm-now-playing-card">
          <div class="zm-now-playing-art">
            <div
              id="yt-player"
              class="zm-art zm-iframe"
            />
            <img
              v-if="!currentTrack?.youtube_video_id && currentTrack?.artwork_url"
              :src="currentTrack.artwork_url"
              :alt="currentTrack.title"
              class="zm-art"
            >
            <div
              v-if="!currentTrack"
              class="zm-art zm-art-empty"
            >
              🎵
            </div>
          </div>
        </div>

        <div v-if="miniPlayer" class="zm-mini-controls">
          <span class="zm-mini-title">{{ currentTrack?.title }}</span>
          <v-btn :icon="isPlaying ? 'mdi-pause' : 'mdi-play'" size="small" variant="text" :aria-label="$t('music.ui.action.radio_toggle', 'Lecture ou arrêt')" @click="togglePlay" />
          <v-btn icon="mdi-skip-next" size="small" variant="text" :aria-label="$t('music.ui.action.karaoke_next', 'Suivant')" @click="nextTrack" />
          <v-btn icon="mdi-close" size="small" variant="text" :aria-label="$t('music.ui.action.cancel', 'Fermer')" @click="closeMini" />
        </div>

        <div class="zm-queue">
          <div class="zm-queue-header">
            <span class="zm-queue-label">{{ $t('music.ui.msg.queue', 'File d\'attente') }}</span>
            <span class="zm-queue-count">{{ $t('music.ui.msg.count_tracks', ':count titres', { count: activeQueue.length }) }}</span>
          </div>
          <div class="zm-queue-list">
            <div
              v-for="item in activeQueue"
              :key="item.id"
              class="zm-queue-item"
              :class="{ 'zm-queue-item-active': currentTrack?.id === item.id }"
              @click="selectTrack(item)"
            >
              <div class="zm-queue-thumb">
                <img
                  v-if="item.artwork_url"
                  :src="item.artwork_url"
                  class="zm-art"
                >
                <div
                  v-else
                  class="zm-art zm-art-empty"
                >
                  🎵
                </div>
              </div>
              <div class="zm-queue-info">
                <div class="zm-queue-title">
                  {{ decodeHtml(item.title) }}
                </div>
                <div class="zm-queue-artist">
                  {{ decodeHtml(item.artist?.name ?? 'Inconnu') }}
                </div>
              </div>
              <v-menu :theme="overlayTheme">
                <template #activator="{ props }">
                  <v-btn
                    v-bind="props"
                    variant="text"
                    icon
                    size="x-small"
                    color="#9ca3af"
                    @click.stop
                  >
                    <v-icon size="14">
                      mdi-dots-vertical
                    </v-icon>
                  </v-btn>
                </template>
                <v-list density="compact">
                  <v-list-item
                    v-if="hasLyrics(item)"
                    @click="openLyrics(item)"
                  >
                    <v-list-item-title>{{ $t('music.ui.action.lyrics', 'Paroles') }}</v-list-item-title>
                  </v-list-item>
                  <v-list-item @click="removeFromQueue(item)">
                    <v-list-item-title>{{ $t('music.ui.action.remove_from_list', 'Supprimer de la liste') }}</v-list-item-title>
                  </v-list-item>
                  <template v-if="authStore.user">
                    <v-divider />
                    <v-list-item @click="toggleFavoriteFromMenu(item)">
                      <v-list-item-title>
                        {{ isFavorited(item)
                          ? $t('music.ui.action.remove_favorite', 'Retirer des favoris')
                          : $t('music.ui.action.add_favorite', 'Ajouter aux favoris') }}
                      </v-list-item-title>
                    </v-list-item>
                    <v-list-item
                      v-if="isPlaylistable(item)"
                      @click="openPlaylistDialog(item)"
                    >
                      <v-list-item-title>{{ $t('music.ui.action.add_to_my_playlist', 'Ajouter à une playlist…') }}</v-list-item-title>
                    </v-list-item>
                  </template>
                  <template v-if="canConvert && isConvertible(item)">
                    <v-divider />
                    <v-list-item
                      :disabled="mediaConversion.isBusy(item)"
                      @click="openConvertDialog(item, 'mp3')"
                    >
                      <v-list-item-title>{{ $t('music.ui.action.convert_mp3', 'Convertir en MP3') }}</v-list-item-title>
                    </v-list-item>
                    <v-list-item
                      :disabled="mediaConversion.isBusy(item)"
                      @click="openConvertDialog(item, 'mp4')"
                    >
                      <v-list-item-title>{{ $t('music.ui.action.convert_mp4', 'Convertir en MP4') }}</v-list-item-title>
                    </v-list-item>
                  </template>
                </v-list>
              </v-menu>
            </div>
          </div>
        </div>
      </aside>

      <main class="zm-content">
        <MusicRadio
          v-if="radioOpened"
          v-show="activeTab === 'radio' && !selectedCategory"
          :other-playing="isPlaying"
          :search="activeTab === 'radio' ? searchQuery : ''"
          :active="activeTab === 'radio'"
          @start="silencePlayer(); karaoke?.halt()"
          @open="openTab('radio')"
        />
        <MusicKaraoke
          v-if="karaokeOpened"
          v-show="activeTab === 'karaoke' && !selectedCategory"
          ref="karaoke"
          @start="silencePlayer"
        />
        <MusicBlindTest
          v-if="activeTab === 'blindtest' && !selectedCategory"
          ref="blindTest"
          @start="silencePlayer"
        />
        <v-alert
          v-if="providerNotice"
          :theme="overlayTheme"
          type="warning"
          variant="tonal"
          class="mb-4"
          data-testid="music-provider-notice"
        >
          {{ providerNoticeText }}
        </v-alert>

        <!-- Category Detail View (Playlist View) -->
        <div
          v-if="selectedCategory"
          class="zm-playlist-detail"
        >
          <div class="zm-playlist-header">
            <div
              v-if="!selectedCategory.isSearch"
              class="zm-playlist-cover"
              :style="{ backgroundImage: `url('${selectedCategory.image}')` }"
            />
            <div class="zm-playlist-meta">
              <button
                class="zm-back-btn"
                @click="closeCategory"
              >
                {{ $t('music.ui.action.back', '← Retour') }}
              </button>
              <h2 class="zm-playlist-title">
                {{ decodeHtml(selectedCategory.title) }}
              </h2>
              <p
                v-if="!selectedCategory.isSearch"
                class="zm-playlist-desc"
              >
                {{ decodeHtml(selectedCategory.description) }}
              </p>
              <div
                v-else
                class="zm-search-filters"
                role="group"
                :aria-label="$t('music.ui.msg.search_filters', 'Filtrer les résultats')"
              >
                <button
                  v-for="option in ([['all', 'search_filter_all', 'Tout'], ['song', 'search_filter_songs', 'Titres'], ['video', 'search_filter_videos', 'Vidéos']] as const)"
                  :key="option[0]"
                  type="button"
                  class="zm-search-chip"
                  :class="{ active: searchFilter === option[0] }"
                  :aria-pressed="searchFilter === option[0]"
                  :data-testid="`search-filter-${option[0]}`"
                  @click="searchFilter = option[0]"
                >
                  {{ $t(`music.ui.msg.${option[1]}`, option[2]) }} · {{ searchCounts[option[0]] }}
                </button>
              </div>
              <div class="zm-playlist-stats">
                <span>{{ $t('music.ui.msg.count_tracks', ':count titres', { count: selectedCategoryTotal.count }) }}</span>
                <span>•</span>
                <span>{{ selectedCategoryTotal.total }}</span>
              </div>
              <div class="zm-playlist-actions">
                <v-btn
                  color="#ffffff"
                  class="zm-play-all-btn text-black"
                  @click="playAllFromDetail"
                >
                  <v-icon left>
                    mdi-play
                  </v-icon> {{ $t('music.ui.action.play', 'Lire') }}
                </v-btn>
                <v-btn
                  v-if="authStore.user"
                  variant="outlined"
                  class="zm-action-btn"
                  @click="displayedTracks.forEach(t => addToQueue(t))"
                >
                  <v-icon left>
                    mdi-plus
                  </v-icon> {{ $t('music.ui.action.add_to_list', 'Ajouter à la liste') }}
                </v-btn>
                <v-btn
                  v-if="selectedCategory.personalPlaylistId !== undefined"
                  variant="outlined"
                  class="zm-action-btn"
                  @click="deletePlaylistDialog.open = true"
                >
                  <v-icon left>
                    mdi-delete-outline
                  </v-icon> {{ $t('music.ui.action.delete_playlist', 'Supprimer la playlist') }}
                </v-btn>
              </div>
            </div>
          </div>

          <div
            v-if="categoryLoading"
            class="zm-empty"
            role="status"
          >
            {{ selectedCategory.isSearch
              ? t('music.music.msg.youtube_search_loading', 'Recherche en cours…')
              : t('music.music.msg.youtube_playlist_loading', 'Loading playlist…') }}
          </div>
          <div
            v-else-if="categoryLoadFailed"
            class="zm-empty"
            role="alert"
          >
            {{ selectedCategory.isSearch
              ? t('music.ui.msg.search_failed', 'La recherche est indisponible pour le moment. Réessayez dans un instant.')
              : t('music.music.msg.youtube_playlist_unavailable', 'This playlist could not be loaded right now.') }}
          </div>
          <div
            v-else-if="!displayedTracks.length"
            class="zm-empty"
          >
            {{ selectedCategory.isSearch
              ? t('music.ui.msg.search_no_results', 'Aucun résultat pour « :query ».', { query: selectedCategory.searchQuery ?? '' })
              : t('music.music.msg.youtube_playlist_empty', 'This playlist has no tracks.') }}
          </div>
          <div
            v-else
            class="zm-tracks-table"
          >
            <div class="zm-table-header">
              <span class="col-num">#</span>
              <span class="col-title">{{ $t('music.ui.msg.title', 'Titre') }}</span>
              <span class="col-artist">{{ $t('music.ui.msg.artist', 'Artiste') }}</span>
              <span class="col-duration">{{ $t('music.ui.msg.duration', 'Durée') }}</span>
              <span class="col-action">{{ $t('music.ui.msg.actions', 'Actions') }}</span>
            </div>
            <div
              v-for="(track, idx) in displayedTracks"
              :key="track.id"
              class="zm-table-row"
              :class="{ 'active': currentTrack?.id === track.id }"
              @click="playFromDetail(track)"
            >
              <span class="col-num">{{ idx + 1 }}</span>
              <span class="col-title">
                <img
                  v-if="track.artwork_url"
                  :src="track.artwork_url"
                  class="zm-row-thumb"
                >
                {{ decodeHtml(track.title) }}
              </span>
              <span class="col-artist">{{ decodeHtml(track.artist?.name ?? 'Inconnu') }}</span>
              <span class="col-duration">{{ formatMs(track.duration_ms) }}</span>
              <span
                class="col-action"
                @click.stop
              >
                <v-menu :theme="overlayTheme">
                  <template #activator="{ props }">
                    <v-btn
                      v-bind="props"
                      variant="text"
                      icon
                      size="small"
                    >
                      <v-icon>mdi-dots-vertical</v-icon>
                    </v-btn>
                  </template>
                  <v-list density="compact">
                    <v-list-item
                      v-if="hasLyrics(track)"
                      @click="openLyrics(track)"
                    >
                      <v-list-item-title>{{ $t('music.ui.action.lyrics', 'Paroles') }}</v-list-item-title>
                    </v-list-item>
                    <v-list-item @click="playNext(track)">
                      <v-list-item-title>{{ $t('music.ui.action.play_after_current', 'Lire après courant') }}</v-list-item-title>
                    </v-list-item>
                    <v-list-item @click="addToQueue(track)">
                      <v-list-item-title>{{ $t('music.ui.action.add_to_playlist', 'Ajouter à la liste de lecture') }}</v-list-item-title>
                    </v-list-item>
                    <template v-if="authStore.user">
                      <v-divider />
                      <v-list-item @click="toggleFavoriteFromMenu(track)">
                        <v-list-item-title>
                          {{ isFavorited(track)
                            ? $t('music.ui.action.remove_favorite', 'Retirer des favoris')
                            : $t('music.ui.action.add_favorite', 'Ajouter aux favoris') }}
                        </v-list-item-title>
                      </v-list-item>
                      <v-list-item
                        v-if="isPlaylistable(track)"
                        @click="openPlaylistDialog(track)"
                      >
                        <v-list-item-title>{{ $t('music.ui.action.add_to_my_playlist', 'Ajouter à une playlist…') }}</v-list-item-title>
                      </v-list-item>
                      <v-list-item
                        v-if="selectedCategory?.personalPlaylistId !== undefined && track.playlist_item_id !== undefined"
                        @click="removeFromPersonalPlaylist(track)"
                      >
                        <v-list-item-title>{{ $t('music.ui.action.remove_from_my_playlist', 'Retirer de la playlist') }}</v-list-item-title>
                      </v-list-item>
                    </template>
                    <template v-if="canConvert && isConvertible(track)">
                      <v-divider />
                      <v-list-item
                        :disabled="mediaConversion.isBusy(track)"
                        @click="openConvertDialog(track, 'mp3')"
                      >
                        <v-list-item-title>{{ $t('music.ui.action.convert_mp3', 'Convertir en MP3') }}</v-list-item-title>
                      </v-list-item>
                      <v-list-item
                        :disabled="mediaConversion.isBusy(track)"
                        @click="openConvertDialog(track, 'mp4')"
                      >
                        <v-list-item-title>{{ $t('music.ui.action.convert_mp4', 'Convertir en MP4') }}</v-list-item-title>
                      </v-list-item>
                    </template>
                  </v-list>
                </v-menu>
              </span>
            </div>
          </div>
        </div>

        <!-- Home Categories & Grid View -->
        <div v-else>
          <MusicCharts
            v-if="activeTab === 'albums'"
            key="albums"
            type="albums"
            :playing="chartNow"
            :play-failed="chartFailed"
            @pick="(entry, entries) => playChart(entry, entries, 'full album')"
          />
          <MusicCharts
            v-if="activeTab === 'top'"
            key="top"
            type="tracks"
            :playing="chartNow"
            :play-failed="chartFailed"
            @pick="(entry, entries) => playChart(entry, entries, '')"
          />
          <template v-if="activeTab === 'videos'">
            <section
              v-for="section in displaySections"
              :key="section.id"
              class="zm-category-section"
            >
              <div class="zm-section-header">
                <h2 class="zm-section-title">
                  {{ section.title }}
                </h2>
              </div>
              <div class="zm-section-cards">
                <div
                  v-for="cat in visiblePlaylists(section)"
                  :key="cat.id"
                  class="zm-category-card decade-card"
                  @click="openCategory(cat)"
                >
                  <div
                    class="zm-category-art"
                    :style="{ backgroundImage: `url('${cat.image}')` }"
                  />
                  <div class="zm-category-overlay" />
                  <div class="zm-category-content">
                    <div class="zm-category-title">
                      {{ decodeHtml(cat.title) }}
                    </div>
                    <div class="zm-category-subtitle">
                      {{ decodeHtml(cat.subtitle) }}
                    </div>
                  </div>
                  <div class="zm-category-play">
                    ▶
                  </div>
                </div>
                <div
                  v-if="section.playlists.length > 5 && expandedSectionId !== section.id"
                  class="zm-category-card zm-card-see-more decade-card"
                  @click="expandedSectionId = section.id"
                >
                  <div class="zm-see-more-inner">
                    <span class="zm-see-more-title">{{ $t('music.ui.msg.see_more', 'Voir plus') }}</span>
                    <span class="zm-see-more-sub">{{ $t('music.ui.msg.value_playlists', '+:value playlists', { value: section.playlists.length - 5 }) }}</span>
                  </div>
                </div>
              </div>
            </section>
            <div
              v-if="sections.length === 0 && providerNotice !== 'youtube_unavailable'"
              class="zm-empty"
            >
              {{ $t('music.ui.msg.no_youtube_category_available_at_the', 'Aucune catégorie YouTube disponible pour le moment.') }}
            </div>

            <section
              v-if="activeTab === 'videos'"
              class="zm-category-section"
              style="margin-top: 2rem;"
            >
              <div class="zm-section-header">
                <h2 class="zm-section-title">
                  {{ $t('music.ui.title.top_charts', 'Top Charts') }}
                </h2>
              </div>
              <div class="zm-small-cards-grid top-charts-grid">
                <div
                  v-for="item in baseList"
                  :key="item.id"
                  class="zm-small-card album-card"
                  @click="selectTrack(item)"
                >
                  <div class="zm-small-card-art">
                    <img
                      v-if="item.artwork_url"
                      :src="item.artwork_url"
                      :alt="decodeHtml(item.title)"
                      class="zm-art"
                    >
                    <div
                      v-else
                      class="zm-art zm-art-empty"
                    >
                      💿
                    </div>
                    <div class="zm-small-play-badge">
                      ▶
                    </div>
                  </div>
                  <div class="zm-small-card-title">
                    {{ decodeHtml(item.title) }}
                  </div>
                  <div class="zm-small-card-artist">
                    {{ decodeHtml(item.artist?.name ?? '') }}
                  </div>
                </div>
              </div>
            </section>
          </template>
          <div
            v-if="activeTab === 'musics'"
            class="zm-empty"
          >
            {{ $t('music.ui.msg.the_music_catalogue_is_coming_soon', 'Le catalogue Musiques arrive bientôt.') }}
          </div>
        </div>
      </main>
    </div>

    <!-- Add a track to one of the listener's own playlists -->
    <v-dialog
      v-model="playlistDialog.open"
      max-width="420"
      :theme="overlayTheme"
    >
      <v-card class="pa-4">
        <v-card-title>{{ $t('music.ui.msg.playlist_dialog_title', 'Ajouter à une playlist') }}</v-card-title>
        <v-card-text>
          <p class="mb-3 font-weight-medium">
            {{ playlistDialog.track?.title }}
          </p>
          <v-list
            v-if="personalPlaylists.playlists.value.length > 0"
            density="compact"
            class="mb-3"
            max-height="220"
            style="overflow-y: auto"
          >
            <v-list-item
              v-for="playlist in personalPlaylists.playlists.value"
              :key="playlist.id"
              :disabled="playlistDialog.saving"
              @click="addTrackToPlaylist(playlist)"
            >
              <v-list-item-title>{{ playlist.name }}</v-list-item-title>
              <v-list-item-subtitle>
                {{ $t('music.ui.msg.count_tracks', ':count titres', { count: playlist.items_count }) }}
              </v-list-item-subtitle>
            </v-list-item>
          </v-list>
          <p
            v-else
            class="text-medium-emphasis mb-3"
          >
            {{ $t('music.ui.msg.no_playlists_yet', 'Vous n\'avez pas encore de playlist.') }}
          </p>
          <v-text-field
            v-model="playlistDialog.newName"
            :label="$t('music.ui.msg.new_playlist_name', 'Nouvelle playlist')"
            maxlength="100"
            density="compact"
            variant="outlined"
            hide-details
            @keyup.enter="createPlaylistAndAdd"
          />
        </v-card-text>
        <v-card-actions class="justify-end">
          <v-btn
            variant="text"
            @click="playlistDialog.open = false"
          >
            {{ $t('music.ui.action.cancel', 'Annuler') }}
          </v-btn>
          <v-btn
            variant="flat"
            color="#ffffff"
            class="text-black"
            :disabled="!playlistDialog.newName.trim() || playlistDialog.saving"
            @click="createPlaylistAndAdd"
          >
            {{ $t('music.ui.action.create_and_add', 'Créer et ajouter') }}
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <v-dialog
      v-model="deletePlaylistDialog.open"
      max-width="420"
      :theme="overlayTheme"
    >
      <v-card class="pa-4">
        <v-card-title>{{ $t('music.ui.action.delete_playlist', 'Supprimer la playlist') }}</v-card-title>
        <v-card-text>
          {{ $t('music.ui.msg.delete_playlist_confirm', 'Cette playlist et son contenu seront supprimés. Cette action est définitive.') }}
        </v-card-text>
        <v-card-actions class="justify-end">
          <v-btn
            variant="text"
            @click="deletePlaylistDialog.open = false"
          >
            {{ $t('music.ui.action.cancel', 'Annuler') }}
          </v-btn>
          <v-btn
            variant="flat"
            color="error"
            :loading="deletePlaylistDialog.saving"
            @click="confirmDeletePlaylist"
          >
            {{ $t('music.ui.action.delete_playlist', 'Supprimer la playlist') }}
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- MP3 / MP4 conversion: the user must confirm they hold the rights -->
    <v-dialog
      v-model="convertDialog.open"
      max-width="480"
      :theme="overlayTheme"
    >
      <v-card class="pa-4">
        <v-card-title>
          {{ $t('music.ui.msg.convert_dialog_title', 'Convertir en :format', { format: convertDialog.format.toUpperCase() }) }}
        </v-card-title>
        <v-card-text>
          <p class="mb-3 font-weight-medium">
            {{ convertDialog.track?.title }}
          </p>
          <v-checkbox
            v-model="convertDialog.rights"
            density="compact"
            hide-details
            :label="$t('music.ui.msg.convert_rights', 'Je confirme avoir le droit de convertir et télécharger ce contenu.')"
          />
        </v-card-text>
        <v-card-actions class="justify-end">
          <v-btn
            variant="text"
            @click="convertDialog.open = false"
          >
            {{ $t('music.ui.action.cancel', 'Annuler') }}
          </v-btn>
          <v-btn
            variant="flat"
            color="#ffffff"
            class="text-black"
            :disabled="!convertDialog.rights"
            @click="confirmConvert"
          >
            {{ $t('music.ui.action.convert', 'Convertir') }}
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <ConversionTray
      :items="mediaConversion.tray.value"
      @dismiss="mediaConversion.dismiss"
    />

    <v-snackbar
      v-model="notice.open"
      :color="notice.color"
      :timeout="6000"
      :theme="overlayTheme"
    >
      {{ notice.text }}
    </v-snackbar>

    <!-- Lyrics Modal -->
    <v-dialog
      v-model="lyricsModalOpen"
      max-width="650"
      :theme="overlayTheme"
    >
      <v-card class="pa-4">
        <v-card-title class="d-flex align-center justify-space-between">
          <span>{{ $t('music.ui.msg.lyrics_value', 'Paroles — :value', { value: lyricsData?.title || 'Chanson' }) }}</span>
          <v-btn
            icon="mdi-close"
            variant="text"
            size="small"
            @click="lyricsModalOpen = false"
          />
        </v-card-title>
        <v-card-text style="max-height: 60vh; overflow-y: auto;">
          <div
            v-if="lyricsLoading"
            class="text-center py-6"
          >
            <v-progress-circular
              indeterminate
              color="success"
            />
            <p class="text-medium-emphasis mt-2">
              {{ $t('music.ui.msg.searching_for_lyrics', 'Recherche des paroles...') }}
            </p>
          </div>
          <div v-else-if="lyricsData">
            <div class="text-subtitle-2 text-medium-emphasis mb-2">
              {{ $t('music.ui.msg.artist_artist_source_source', 'Artiste : :artist | Source : :source', { artist: lyricsData.artist, source: lyricsData.source }) }}
            </div>
            <v-select
              v-model="lyricsLanguage"
              :items="lyricsLanguages"
              :label="$t('music.ui.title.translate_to', 'Traduire en')"
              :loading="translating"
              variant="outlined"
              density="compact"
              hide-details
              class="mb-3"
              @update:model-value="translateLyrics"
            />
            <v-alert v-if="translationError" type="info" variant="tonal" density="compact" class="mb-3">
              {{ translationError }}
            </v-alert>
            <pre style="white-space: pre-wrap; font-family: inherit; font-size: 0.95rem; line-height: 1.6;">{{ translation || lyricsData.lyrics }}</pre>
          </div>
          <div
            v-else-if="lyricsNoMatch"
            class="text-center py-6 text-medium-emphasis"
            role="status"
          >
            {{ t('music.music.msg.public_lyrics_no_match', 'No lyrics were found for this track.') }}
          </div>
          <div
            v-else-if="lyricsRequestFailed"
            class="text-center py-6 text-medium-emphasis"
            role="alert"
          >
            {{ lyricsRequestFailureNotice === 'lyrics_not_approved'
              ? t('music.music.msg.public_lyrics_not_approved', 'Public lyrics are unavailable because no rights-approved provider is configured.')
              : t('music.music.msg.public_lyrics_provider_unavailable', 'Public lyrics are temporarily unavailable. Please try again later.') }}
          </div>
          <div
            v-else
            class="text-center py-6 text-medium-emphasis"
          >
            {{ $t('music.ui.msg.no_lyrics_available', 'Aucune parole disponible.') }}
          </div>
        </v-card-text>
        <v-card-actions>
          <v-spacer />
          <v-btn
            color="success"
            variant="tonal"
            @click="lyricsModalOpen = false"
          >
            {{ $t('music.ui.action.close', 'Fermer') }}
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- Three stable zones keep track details, transport controls, and volume easy to find. -->
    <footer
      v-show="!immersive"
      ref="playerBar"
      class="zm-player-bar"
      data-testid="player-bar"
    >
      <div class="zm-player-track">
        <div class="zm-player-art">
          <img
            v-if="currentTrack?.artwork_url"
            :src="currentTrack.artwork_url"
            class="zm-art"
            alt=""
          >
          <div
            v-else
            class="zm-art zm-art-empty"
            aria-hidden="true"
          >
            ♫
          </div>
        </div>
        <div class="zm-player-track-info">
          <div class="zm-player-title">
            {{ decodeHtml(currentTrack?.title) || 'Aucun titre' }}
          </div>
          <div class="zm-player-artist">
            {{ decodeHtml(currentTrack?.artist?.name) || 'Artiste inconnu' }}
          </div>
        </div>
      </div>

      <div class="zm-player-center">
        <div
          class="zm-player-controls"
          role="group"
          :aria-label="$t('music.ui.msg.playback_controls', 'Commandes de lecture')"
        >
          <v-btn
            variant="text"
            icon
            size="small"
            class="zm-icon-btn"
            :aria-label="$t('music.ui.msg.previous_track', 'Titre précédent')"
            @click="prevTrack"
          >
            <v-icon size="20">
              mdi-skip-previous
            </v-icon>
          </v-btn>
          <v-btn
            variant="flat"
            icon
            size="small"
            class="zm-icon-btn zm-play-btn"
            :aria-label="isPlaying ? 'Mettre en pause' : 'Reprendre la lecture'"
            :disabled="!currentTrack"
            @click="togglePlay"
          >
            <v-icon size="21">
              {{ isPlaying ? 'mdi-pause' : 'mdi-play' }}
            </v-icon>
          </v-btn>
          <v-btn
            variant="text"
            icon
            size="small"
            class="zm-icon-btn"
            :aria-label="$t('music.ui.msg.next_track', 'Titre suivant')"
            @click="nextTrack"
          >
            <v-icon size="20">
              mdi-skip-next
            </v-icon>
          </v-btn>
        </div>
        <div class="zm-player-progress-row">
          <span class="zm-player-time">{{ formatTime(currentTime) }}</span>
          <div
            class="zm-progress-track"
            role="slider"
            :aria-label="$t('music.ui.msg.playback_position', 'Position de lecture')"
            :aria-valuenow="currentTime"
            :aria-valuemax="duration"
            tabindex="0"
            @click="seekTo"
            @keydown.left.prevent="seekBy(-5)"
            @keydown.right.prevent="seekBy(5)"
          >
            <div
              class="zm-progress-fill"
              :style="{ width: Math.min(currentTime / Math.max(duration, 1) * 100, 100) + '%' }"
            />
          </div>
          <span class="zm-player-time">{{ formatDuration(duration) }}</span>
        </div>
      </div>

      <div
        class="zm-player-actions"
        role="group"
        :aria-label="$t('music.ui.msg.player_options', 'Options du lecteur')"
      >
        <v-btn
          variant="text"
          icon
          size="small"
          class="zm-icon-btn"
          :aria-label="$t('music.ui.msg.fullscreen', 'Plein écran')"
          :title="$t('music.ui.msg.fullscreen', 'Plein écran')"
          :disabled="!currentTrack"
          @click="toggleFullscreen"
        >
          <v-icon size="20">
            mdi-fullscreen
          </v-icon>
        </v-btn>
        <v-btn
          variant="text"
          icon
          size="small"
          class="zm-icon-btn"
          :aria-label="$t('music.ui.msg.repeat_queue', 'Répéter la file')"
          :title="$t('music.ui.msg.repeat_queue', 'Répéter la file')"
          :color="isRepeating ? activeControlColor : '#d1d5db'"
          @click="toggleRepeat"
        >
          <v-icon size="20">
            mdi-repeat
          </v-icon>
        </v-btn>
        <v-btn
          variant="text"
          icon
          size="small"
          class="zm-icon-btn"
          :aria-label="$t('music.ui.msg.shuffle', 'Lecture aléatoire')"
          :title="$t('music.ui.msg.shuffle', 'Lecture aléatoire')"
          :color="isShuffled ? activeControlColor : '#d1d5db'"
          @click="toggleShuffle"
        >
          <v-icon size="20">
            mdi-shuffle-variant
          </v-icon>
        </v-btn>
        <v-btn
          variant="text"
          icon
          size="small"
          class="zm-icon-btn"
          :aria-label="volume > 0 ? 'Couper le son' : 'Activer le son'"
          :title="volume > 0 ? 'Couper le son' : 'Activer le son'"
          @click="toggleMute"
        >
          <v-icon size="20">
            {{ volume > 0 ? 'mdi-volume-high' : 'mdi-volume-off' }}
          </v-icon>
        </v-btn>
        <input
          v-model.number="volume"
          class="zm-volume-slider"
          type="range"
          min="0"
          max="1"
          step="0.01"
          :aria-label="$t('music.ui.msg.volume', 'Volume')"
        >
        <v-menu
          v-if="canConvert && currentTrack && isConvertible(currentTrack)"
          location="top end"
          :theme="overlayTheme"
        >
          <template #activator="{ props: menuProps }">
            <v-btn
              v-bind="menuProps"
              variant="text"
              icon
              size="small"
              class="zm-icon-btn zm-convert-btn"
              data-testid="footer-convert"
              :aria-label="$t('music.ui.action.convert_current_song', 'Convertir la chanson en cours')"
              :title="currentConversion
                ? $t('music.ui.msg.conversion_in_progress', 'Conversion en cours : :percent %', { percent: currentConversion.progress ?? 0 })
                : $t('music.ui.action.convert_current_song', 'Convertir la chanson en cours')"
            >
              <v-progress-circular
                v-if="currentConversion"
                :model-value="currentConversion.progress ?? 0"
                :indeterminate="currentConversion.progress === null"
                size="28"
                width="3"
                color="var(--music-accent, #ff0033)"
              >
                <span class="zm-convert-percent">{{ currentConversion.progress ?? '' }}</span>
              </v-progress-circular>
              <v-icon
                v-else
                size="20"
              >
                mdi-download-circle-outline
              </v-icon>
            </v-btn>
          </template>
          <v-list density="compact">
            <v-list-item
              :disabled="mediaConversion.isBusy(currentTrack)"
              @click="openConvertDialog(currentTrack, 'mp3')"
            >
              <v-list-item-title>{{ $t('music.ui.action.convert_mp3', 'Convertir en MP3') }}</v-list-item-title>
            </v-list-item>
            <v-list-item
              :disabled="mediaConversion.isBusy(currentTrack)"
              @click="openConvertDialog(currentTrack, 'mp4')"
            >
              <v-list-item-title>{{ $t('music.ui.action.convert_mp4', 'Convertir en MP4') }}</v-list-item-title>
            </v-list-item>
          </v-list>
        </v-menu>
        <v-btn
          variant="text"
          icon
          size="small"
          class="zm-icon-btn favorite-btn"
          :color="isFavorited(currentTrack) ? '#ef4444' : '#d1d5db'"
          :aria-label="$t('music.ui.msg.add_to_favourites', 'Ajouter aux favoris')"
          :title="$t('music.ui.msg.favourite', 'Favori')"
          @click.stop="toggleFavorite(currentTrack)"
        >
          <v-icon size="18">
            mdi-heart
          </v-icon>
        </v-btn>
      </div>
    </footer>
  </div>
</template>

<style scoped>
.zm-app {
  height: 100dvh;
  overflow: hidden;
  background: #ffffff;
  color: #111827;
  font-family: var(--font-sans, ui-sans-serif, system-ui, sans-serif);
  display: flex;
  flex-direction: column;
}

.sr-only {
  position: absolute;
  width: 1px;
  height: 1px;
  padding: 0;
  margin: -1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  white-space: nowrap;
  border: 0;
}

.zm-header {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  z-index: 50;
  border-bottom: 1px solid #e5e7eb;
  background: #ffffff;
  height: 64px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 0 1.5rem;
}

.zm-header-left, .zm-header-center, .zm-header-right {
  display: flex;
  align-items: center;
  gap: 12px;
}

.zm-brand {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-weight: 800;
  font-size: 1.125rem;
  color: #111827;
  cursor: pointer;
}

.zm-brand-mark {
  width: 32px;
  height: 32px;
  border-radius: 8px;
  background: var(--music-accent);
  color: #ffffff;
  display: grid;
  place-items: center;
  font-weight: 900;
  font-size: 0.875rem;
}

.zm-brand-name { color: #111827; }
.zm-brand-suffix { color: var(--music-accent); }

.zm-nav-tabs {
  display: flex;
  gap: 4px;
  margin-left: 1.5rem;
}

.zm-nav-tab {
  padding: 6px 14px;
  font-size: 0.875rem;
  font-weight: 600;
  /* The tabs sit on the coloured brand header: light text, white active pill. */
  color: rgba(255, 255, 255, 0.92);
  border-radius: 6px;
  background: transparent;
  border: none;
  cursor: pointer;
  transition: background 0.2s, color 0.2s;
}

.zm-nav-tab:hover {
  background: rgba(255, 255, 255, 0.18);
}

.zm-nav-tab.active {
  background: #ffffff;
  color: var(--music-accent);
}

.zm-search {
  width: 100%;
  max-width: 420px;
  border: 1px solid #d1d5db;
  border-radius: 9999px;
  background: #ffffff;
  padding: 6px 16px;
  display: flex;
  align-items: center;
  gap: 8px;
}

.zm-search-input {
  flex: 1;
  border: none;
  outline: none;
  background: transparent;
  font-size: 0.875rem;
}

.zm-shell {
  position: absolute;
  top: 64px;
  bottom: 64px;
  left: 0;
  right: 0;
  display: flex;
  overflow: hidden;
  background: #ffffff;
}

.zm-sidebar {
  width: 380px;
  border-right: 1px solid #e5e7eb;
  background: #ffffff;
  display: flex;
  flex-direction: column;
  padding: 1rem;
  height: 100%;
  overflow: hidden;
  flex-shrink: 0;
}

.zm-sidebar-title {
  font-size: 0.75rem;
  font-weight: 700;
  text-transform: uppercase;
  color: #6b7280;
  margin-bottom: 0.75rem;
  flex-shrink: 0;
}

.zm-now-playing-card {
  display: flex;
  flex-direction: column;
  padding: 0;
  border-radius: 8px;
  overflow: hidden;
  background: #000000;
  border: 1px solid #e5e7eb;
  margin-bottom: 1rem;
  flex-shrink: 0;
}

.zm-now-playing-art {
  width: 100%;
  aspect-ratio: 16 / 9;
  background: #000000;
  position: relative;
}

.zm-iframe {
  width: 100%;
  height: 100%;
  border: none;
}

.zm-art {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.zm-art-empty {
  display: grid;
  place-items: center;
  font-size: 1.5rem;
  height: 100%;
  color: #9ca3af;
}

.zm-queue {
  flex: 1;
  display: flex;
  flex-direction: column;
  min-height: 0;
  border-top: 1px solid #e5e7eb;
  padding-top: 1rem;
}

.zm-queue-header {
  display: flex;
  justify-content: space-between;
  font-size: 0.75rem;
  font-weight: 700;
  color: #6b7280;
  margin-bottom: 0.5rem;
  text-transform: uppercase;
  flex-shrink: 0;
}

.zm-queue-list {
  flex: 1;
  overflow-y: auto;
  max-height: none;
}

.zm-queue-item {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 6px;
  border-radius: 6px;
  cursor: pointer;
  margin-bottom: 4px;
}

.zm-queue-item:hover, .zm-queue-item-active {
  background: #F3EEFF;
}

.zm-queue-thumb {
  width: 36px;
  height: 36px;
  border-radius: 4px;
  overflow: hidden;
  flex-shrink: 0;
  background: #e5e7eb;
}

.zm-queue-info {
  flex: 1;
  min-width: 0;
}

.zm-queue-title {
  font-size: 0.8125rem;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.zm-queue-artist {
  font-size: 0.6875rem;
  color: #6b7280;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.zm-content {
  flex: 1;
  overflow-y: auto;
  padding: 1.5rem;
  background: #fdfdfd;
}

.zm-section-header {
  margin-bottom: 1rem;
}

.zm-section-title {
  font-size: 1.25rem;
  font-weight: 700;
}

/* Categories Grid (horizontal sections with "Voir plus") */
.zm-section-cards {
  display: flex;
  gap: 16px;
  overflow-x: auto;
  padding-bottom: 10px;
  scrollbar-width: thin;
  scroll-behavior: smooth;
}

.zm-section-cards::-webkit-scrollbar {
  height: 6px;
}

.zm-section-cards::-webkit-scrollbar-thumb {
  background: #d1d5db;
  border-radius: 3px;
}

.zm-section-cards::-webkit-scrollbar-thumb:hover {
  background: #9ca3af;
}

.decade-card {
  position: relative;
  flex: 0 0 auto;
  width: 210px;
  height: 190px;
  border-radius: 12px;
  overflow: hidden;
  cursor: pointer;
  box-shadow: 0 1px 3px rgba(0,0,0,0.05);
  transition: transform 0.2s, box-shadow 0.2s;
}

.zm-card-see-more {
  position: relative;
  flex: 0 0 auto;
  width: 210px;
  height: 190px;
  border-radius: 12px;
  overflow: hidden;
  cursor: pointer;
  background: #f3f4f6;
  box-shadow: 0 1px 3px rgba(0,0,0,0.05);
  transition: transform 0.2s;
  display: flex;
  align-items: center;
  justify-content: center;
}

.zm-card-see-more:hover {
  transform: translateY(-2px);
  background: #e5e7eb;
}

.zm-see-more-inner {
  text-align: center;
  color: var(--music-accent);
  font-weight: 700;
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.zm-see-more-title { font-size: 0.875rem; }
.zm-see-more-sub { font-size: 0.7rem; opacity: 0.85; }

.decade-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 20px rgba(0,0,0,0.1);
}

.zm-category-art {
  position: absolute;
  inset: 0;
  background-size: cover;
  background-position: center;
  opacity: 0.7;
}

.zm-category-overlay {
  position: absolute;
  inset: 0;
  background: linear-gradient(to top, rgba(17,24,39,0.85), transparent);
}

.zm-category-content {
  position: absolute;
  bottom: 12px;
  left: 12px;
  right: 12px;
  color: #ffffff;
}

.zm-category-title {
  font-size: 1rem;
  font-weight: 700;
  margin-bottom: 2px;
}

.zm-category-subtitle {
  font-size: 0.75rem;
  opacity: 0.9;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.zm-category-play {
  position: absolute;
  bottom: 12px;
  right: 12px;
  width: 28px;
  height: 28px;
  border-radius: 50%;
  background: var(--music-accent);
  color: white;
  display: grid;
  place-items: center;
  font-size: 0.75rem;
}

/* Playlist Detail View */
.zm-playlist-detail {
  display: flex;
  flex-direction: column;
  gap: 2rem;
}

.zm-playlist-header {
  display: flex;
  gap: 2rem;
  align-items: flex-end;
  background: linear-gradient(to bottom, #f3f4f6, #ffffff);
  padding: 2rem;
  border-radius: 16px;
  border: 1px solid #e5e7eb;
}

.zm-playlist-cover {
  width: 200px;
  height: 200px;
  border-radius: 12px;
  background-size: cover;
  background-position: center;
  box-shadow: 0 10px 25px rgba(0,0,0,0.1);
  flex-shrink: 0;
}

.zm-playlist-meta {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.zm-back-btn {
  align-self: flex-start;
  font-size: 0.875rem;
  font-weight: 600;
  color: var(--music-accent);
  background: transparent;
  border: none;
  cursor: pointer;
  margin-bottom: 4px;
}

.zm-playlist-title {
  font-size: 2rem;
  font-weight: 800;
  color: #111827;
  margin: 0;
}

.zm-playlist-desc {
  font-size: 0.9375rem;
  color: #4b5563;
  margin: 0;
}

.zm-playlist-stats {
  font-size: 0.8125rem;
  color: #6b7280;
  display: flex;
  gap: 8px;
  align-items: center;
}

.zm-playlist-actions {
  display: flex;
  gap: 12px;
  margin-top: 8px;
}

.zm-play-all-btn {
  font-weight: 700;
  text-transform: none;
}

.zm-tracks-table {
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  overflow: hidden;
}

.zm-table-header {
  display: grid;
  grid-template-columns: 40px 1fr 180px 90px 90px;
  column-gap: 20px;
  padding: 12px 16px;
  font-size: 0.75rem;
  font-weight: 700;
  text-transform: uppercase;
  color: #6b7280;
  border-bottom: 1px solid #e5e7eb;
  background: #f9fafb;
}

.zm-table-row {
  display: grid;
  grid-template-columns: 40px 1fr 180px 90px 90px;
  column-gap: 20px;
  padding: 10px 16px;
  align-items: center;
  font-size: 0.875rem;
  border-bottom: 1px solid #f3f4f6;
  cursor: pointer;
  transition: background 0.15s;
}

.zm-table-row:hover, .zm-table-row.active {
  background: #F3EEFF;
}

.zm-table-row .col-num {
  color: #6b7280;
  font-size: 0.8125rem;
}

.zm-table-row .col-title {
  display: flex;
  align-items: center;
  gap: 12px;
  font-weight: 600;
  color: #111827;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.zm-row-thumb {
  width: 32px;
  height: 32px;
  border-radius: 4px;
  object-fit: cover;
}

.zm-table-row .col-artist {
  color: #4b5563;
  font-size: 0.8125rem;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.zm-table-row .col-duration {
  color: #6b7280;
  font-size: 0.8125rem;
  white-space: nowrap;
  text-align: right;
}

.zm-table-header .col-duration {
  text-align: right;
}

.zm-table-row .col-action {
  text-align: right;
}

/* Small Cards Grid */
.top-charts-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
  gap: 16px;
}

.album-card {
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  padding: 10px;
  cursor: pointer;
  display: flex;
  flex-direction: column;
  gap: 8px;
  transition: transform 0.2s, box-shadow 0.2s;
}

.album-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
  border-color: var(--music-accent);
}

.zm-small-card-art {
  width: 100%;
  aspect-ratio: 16 / 9;
  border-radius: 8px;
  overflow: hidden;
  background: #e5e7eb;
  position: relative;
}

.zm-small-play-badge {
  position: absolute;
  bottom: 6px;
  right: 6px;
  width: 24px;
  height: 24px;
  border-radius: 50%;
  background: var(--music-accent);
  color: white;
  display: grid;
  place-items: center;
  font-size: 0.75rem;
  opacity: 0;
  transition: opacity 0.2s;
}

.album-card:hover .zm-small-play-badge {
  opacity: 1;
}

.zm-small-card-title {
  font-size: 0.875rem;
  font-weight: 600;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.zm-small-card-artist {
  font-size: 0.75rem;
  color: #6b7280;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

/* Center the track timeline in a fixed-width column so song duration never shifts its layout. */
.zm-player-bar {
  position: fixed;
  bottom: 0;
  left: 0;
  right: 0;
  min-height: 100px;
  background: #111827;
  color: #ffffff;
  display: grid;
  grid-template-columns: minmax(220px, 1fr) minmax(360px, 560px) minmax(220px, 1fr);
  align-items: center;
  gap: 20px;
  padding: 8px 24px;
  z-index: 50;
}

.zm-player-art {
  width: 44px;
  height: 44px;
  border-radius: 6px;
  overflow: hidden;
  background: #374151;
  flex-shrink: 0;
}

.zm-player-track,
.zm-player-actions {
  display: flex;
  align-items: center;
}

.zm-player-track {
  min-width: 0;
  gap: 12px;
}

.zm-player-track-info {
  min-width: 0;
}

.zm-player-title {
  font-size: 0.875rem;
  font-weight: 600;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.zm-player-artist {
  font-size: 0.75rem;
  color: #9ca3af;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.zm-player-progress-row {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-top: 2px;
  width: 100%;
}

.zm-player-center {
  width: 100%;
  min-width: 0;
  grid-column: 2;
  justify-self: center;
}

.zm-player-controls {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 4px;
  margin-top: 2px;
}

.zm-play-btn {
  color: #fff;
  background: var(--music-accent);
}

.zm-progress-track {
  flex: 1;
  height: 4px;
  background: #374151;
  border-radius: 2px;
}

.zm-progress-fill {
  height: 100%;
  background: var(--music-accent);
  transition: width 0.4s ease;
}

.zm-player-time {
  font-size: 0.6875rem;
  color: #9ca3af;
  min-width: 60px;
}

.zm-player-actions {
  justify-content: flex-end;
  gap: 8px;
  justify-self: end;
}

@media (width <= 720px) {
  .zm-player-bar {
    grid-template-columns: minmax(120px, 1fr) minmax(180px, 1.2fr) auto;
    gap: 8px;
    padding-inline: 10px;
  }

  .zm-player-track {
    gap: 8px;
  }

  .zm-player-art {
    width: 38px;
    height: 38px;
  }

  .zm-player-actions {
    gap: 0;
  }

  .zm-volume-slider {
    width: 58px;
  }

  .zm-player-title {
    font-size: .75rem;
  }

  .zm-player-artist {
    font-size: .65rem;
  }

  .zm-player-time {
    min-width: 30px;
    font-size: .62rem;
  }
}

@media (width <= 520px) {
  .zm-player-bar {
    grid-template-columns: minmax(0, 1fr) auto;
    min-height: 88px;
  }

  .zm-player-center {
    grid-column: 1 / -1;
    grid-row: 2;
  }

  .zm-player-actions {
    grid-column: 2;
    grid-row: 1;
  }

  .zm-player-actions .zm-icon-btn:nth-of-type(1),
  .zm-player-actions .zm-icon-btn:nth-of-type(2),
  .zm-player-actions .zm-icon-btn:nth-of-type(3),
  .zm-player-actions .favorite-btn,
  .zm-volume-slider {
    display: none;
  }

  .zm-player-time {
    min-width: 32px;
    font-size: .58rem;
  }
}

.zm-volume-slider {
  width: 100px;
  height: 4px;
  accent-color: var(--music-accent);
  cursor: pointer;
  flex-shrink: 0;
}

.zm-empty {
  grid-column: 1 / -1;
  padding: 2rem;
  text-align: center;
  color: #9ca3af;
  font-size: 0.875rem;
}
/* Search results: filter chips under the title */
.zm-search-filters {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-top: 14px;
}

.zm-search-chip {
  padding: 6px 14px;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  background: #ffffff;
  color: #374151;
  font-size: 0.85rem;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.15s, color 0.15s;
}

.zm-search-chip:hover {
  background: #f3f4f6;
}

.zm-search-chip.active {
  border-color: var(--music-accent);
  background: var(--music-accent);
  color: #ffffff;
}

.zm-search-chip:focus-visible {
  outline: 2px solid var(--music-accent);
  outline-offset: 2px;
}

/* Footer convert button: tiny percentage inside the ring */
.zm-convert-percent {
  color: #ffffff;
  font-size: 0.55rem;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
}

/* ==========================================================================
   YouTube Music theme = the dark mode (music.youtube.com look & feel)
   Override layer, active only under `.zm-dark` (the light mode keeps the base design).
   Keep it LAST so it wins over the base rules above.
   Palette: near-black surfaces, white text, grey secondary text, pill chips,
   square rounded covers with the title below, accent only on playback state.
   ========================================================================== */
.zm-app.zm-dark {
  --ytm-bg: #030303;
  --ytm-surface: #212121;
  --ytm-hover: rgba(255, 255, 255, 0.1);
  --ytm-selected: rgba(255, 255, 255, 0.14);
  --ytm-border: rgba(255, 255, 255, 0.12);
  --ytm-text: #ffffff;
  --ytm-muted: #aaaaaa;
  --ytm-tint: rgba(20, 88, 100, 0.85);

  background: var(--ytm-bg);
  color: var(--ytm-text);
  color-scheme: dark;
}

/* Header (shared component: only restyled here, never edited) */
.zm-app.zm-dark :deep(.pixely-public-header) {
  box-shadow: none;
}

.zm-app.zm-dark :deep(.pixely-public-header__center) {
  max-width: 600px;
}

.zm-app.zm-dark :deep(.pixely-public-search) {
  background: rgba(255, 255, 255, 0.07);
  border: 1px solid rgba(255, 255, 255, 0.2);
  border-radius: 8px;
  padding: 8px 14px;
}

.zm-app.zm-dark :deep(.pixely-public-search:focus-within) {
  background: rgba(255, 255, 255, 0.12);
  border-color: #ffffff;
}

.zm-app.zm-dark :deep(.pixely-search-input::placeholder) {
  color: var(--ytm-muted);
}

/* Tabs look like YouTube Music mood chips; the active one is white */
.zm-dark .zm-nav-tabs {
  margin-left: 1rem;
  gap: 8px;
}

.zm-dark .zm-nav-tab {
  padding: 6px 16px;
  border-radius: 8px;
  background: var(--ytm-hover);
  color: var(--ytm-text);
  font-weight: 500;
}

.zm-dark .zm-nav-tab:hover {
  background: rgba(255, 255, 255, 0.2);
}

.zm-dark .zm-nav-tab.active {
  background: #ffffff;
  color: var(--ytm-bg);
}

/* Layout surfaces */
.zm-dark .zm-shell {
  background: var(--ytm-bg);
}

.zm-dark .zm-sidebar {
  background: var(--ytm-bg);
  border-right: 1px solid var(--ytm-border);
}

.zm-dark .zm-content {
  padding: 1.5rem 2rem 2rem;
  background:
    linear-gradient(180deg, var(--ytm-tint) 0, rgba(3, 3, 3, 0) 340px),
    var(--ytm-bg);
  scrollbar-color: #555555 transparent;
}

/* Now playing / queue */
.zm-dark .zm-now-playing-card {
  border-color: var(--ytm-border);
}

.zm-dark .zm-queue {
  border-top-color: var(--ytm-border);
}

.zm-dark .zm-sidebar-title,
.zm-dark .zm-queue-header {
  color: var(--ytm-muted);
}

.zm-dark .zm-now-playing-art,
.zm-dark .zm-queue-thumb {
  background: var(--ytm-surface);
}

.zm-dark .zm-queue-item:hover,
.zm-dark .zm-queue-item-active {
  background: var(--ytm-hover);
}

.zm-dark .zm-queue-item-active {
  background: var(--ytm-selected);
}

.zm-dark .zm-queue-title {
  color: var(--ytm-text);
}

.zm-dark .zm-queue-artist {
  color: var(--ytm-muted);
}

/* Section headings: large and bold like "Albums pour vous" */
.zm-dark .zm-section-header {
  margin-bottom: 1.25rem;
}

.zm-dark .zm-section-title {
  font-size: 1.75rem;
  font-weight: 700;
  letter-spacing: -0.01em;
  color: var(--ytm-text);
}

.zm-dark .zm-section-cards {
  gap: 24px;
  scrollbar-color: #555555 transparent;
}

.zm-dark .zm-section-cards::-webkit-scrollbar-thumb {
  background: #555555;
}

/* Playlist cards: square rounded cover, title and subtitle below */
.zm-dark .decade-card {
  display: flex;
  flex-direction: column;
  width: 200px;
  height: auto;
  overflow: visible;
  background: transparent;
  box-shadow: none;
}

.zm-dark .decade-card:hover {
  transform: none;
  box-shadow: none;
}

.zm-dark .decade-card .zm-category-art {
  position: relative;
  inset: auto;
  width: 200px;
  height: 200px;
  border-radius: 8px;
  opacity: 1;
}

.zm-dark .decade-card .zm-category-overlay {
  display: none;
}

.zm-dark .decade-card .zm-category-content {
  position: static;
  margin-top: 10px;
  color: var(--ytm-text);
}

.zm-dark .decade-card .zm-category-title {
  font-size: 1rem;
  font-weight: 600;
}

.zm-dark .decade-card .zm-category-subtitle {
  color: var(--ytm-muted);
  opacity: 1;
}

.zm-dark .decade-card .zm-category-play {
  top: 150px;
  right: 10px;
  bottom: auto;
  opacity: 0;
  transition: opacity 0.2s;
}

.zm-dark .decade-card:hover .zm-category-play {
  opacity: 1;
}

.zm-dark .zm-card-see-more {
  background: var(--ytm-surface);
  border-radius: 8px;
  min-height: 200px;
  justify-content: center;
}

.zm-dark .zm-card-see-more:hover {
  background: var(--ytm-selected);
}

.zm-dark .zm-card-see-more .zm-see-more-inner {
  color: var(--ytm-text);
}

/* Default hitlist grid ("Top Charts") */
.zm-dark .album-card {
  background: transparent;
  border: 0;
  padding: 0;
}

.zm-dark .album-card:hover {
  transform: none;
  box-shadow: none;
  background: rgba(255, 255, 255, 0.06);
}

.zm-dark .zm-small-card-art {
  background: var(--ytm-surface);
}

.zm-dark .zm-small-card-title {
  color: var(--ytm-text);
}

.zm-dark .zm-small-card-artist {
  color: var(--ytm-muted);
}

/* Playlist detail: transparent header on the tinted background, flat table */
.zm-dark .zm-playlist-header {
  background: transparent;
  border: 0;
  padding: 1rem 0 2rem;
}

.zm-dark .zm-playlist-cover {
  border-radius: 8px;
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.5);
}

.zm-dark .zm-search-chip {
  border-color: transparent;
  background: var(--ytm-hover);
  color: var(--ytm-text);
}

.zm-dark .zm-search-chip:hover {
  background: rgba(255, 255, 255, 0.2);
}

.zm-dark .zm-search-chip.active {
  background: #ffffff;
  color: var(--ytm-bg);
}

.zm-dark .zm-playlist-title {
  color: var(--ytm-text);
}

.zm-dark .zm-playlist-desc,
.zm-dark .zm-playlist-stats {
  color: var(--ytm-muted);
}

.zm-dark .zm-back-btn {
  color: var(--ytm-text);
}

.zm-dark .zm-play-all-btn {
  border-radius: 9999px;
}

.zm-dark .zm-tracks-table {
  background: transparent;
  border: 0;
  border-radius: 0;
}

.zm-dark .zm-table-header {
  background: transparent;
  color: var(--ytm-muted);
  border-bottom: 1px solid var(--ytm-border);
}

.zm-dark .zm-table-row {
  border-bottom: 1px solid rgba(255, 255, 255, 0.06);
  border-radius: 6px;
}

.zm-dark .zm-table-row:hover,
.zm-dark .zm-table-row.active {
  background: var(--ytm-hover);
}

.zm-dark .zm-table-row .col-num,
.zm-dark .zm-table-row .col-artist,
.zm-dark .zm-table-row .col-duration {
  color: var(--ytm-muted);
}

.zm-dark .zm-table-row .col-title {
  color: var(--ytm-text);
}

.zm-dark .zm-row-thumb {
  border-radius: 4px;
}

.zm-dark .zm-empty {
  color: var(--ytm-muted);
}

/* Player bar: dark surface, white play button, accent only on progress */
.zm-dark .zm-player-bar {
  background: var(--ytm-surface);
  border-top: 1px solid rgba(255, 255, 255, 0.08);
}

.zm-dark .zm-play-btn {
  background: #ffffff;
  color: var(--ytm-bg);
}

.zm-dark .zm-progress-track {
  background: #5a5a5a;
}

.zm-mobile-tabs { display: none; }
@media (max-width: 959.98px) {
  .zm-mobile-tabs { display: flex; flex: none; height: 48px; background: var(--ytm-surface); }
  .zm-shell { top: 112px; }
}

/* Full-screen tabs: the column stays mounted (it owns the video) but is out of the way. */
.zm-shell.is-full .zm-sidebar { position: fixed; right: 16px; bottom: 16px; z-index: 30; width: 320px; height: auto; padding: 8px; visibility: hidden; pointer-events: none; background: var(--ytm-surface); border: 1px solid var(--ytm-border); border-radius: 12px; }
.zm-shell.is-full.has-mini .zm-sidebar { visibility: visible; pointer-events: auto; }
.zm-shell.is-full .zm-sidebar > :not(.zm-now-playing-card):not(.zm-mini-controls) { display: none; }
.zm-shell.is-full .zm-now-playing-card { margin-bottom: 4px; }
.zm-mini-controls { display: flex; align-items: center; color: var(--ytm-text); }
.zm-mini-title { flex: 1; min-width: 0; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; font-size: .8125rem; }
.zm-shell.is-full .zm-content { padding-bottom: 260px; }
</style>
