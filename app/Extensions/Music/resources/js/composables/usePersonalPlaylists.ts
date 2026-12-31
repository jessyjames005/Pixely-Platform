// Personal playlists of the signed-in Pixely Music listener
// (API: /api/v1/me/music/playlists, reserved to the owner).
import { ref } from 'vue'
import { apiClient } from '@shared/services/apiClient'

export interface PlaylistSummary {
  id: number
  name: string
  items_count: number
  cover_url: string | null
  updated_at: string | null
}

export interface PlaylistItem {
  id: number
  youtube_video_id: string
  title: string
  artist: string | null
  artwork_url: string | null
  duration_ms: number | null
  position: number
}

export interface PlaylistDetail extends PlaylistSummary {
  items: PlaylistItem[]
}

// What the API needs to store a video; any playing track that comes from YouTube qualifies.
export interface PlaylistableTrack {
  id: number | string
  title: string
  artist?: { name: string }
  artwork_url?: string | null
  source_type: string
  youtube_video_id?: string | null
  duration_ms?: number | null
}

const BASE = '/me/music/playlists'

const playlists = ref<PlaylistSummary[]>([])
const loaded = ref(false)

export function isPlaylistable(track: PlaylistableTrack): boolean {
  return track.source_type === 'youtube' && Boolean(track.youtube_video_id)
}

function videoPayload(track: PlaylistableTrack): Record<string, unknown> {
  return {
    youtube_video_id: track.youtube_video_id,
    title: track.title,
    artist: track.artist?.name ?? null,
    artwork_url: track.artwork_url && /^https?:\/\//.test(track.artwork_url) ? track.artwork_url : null,
    duration_ms: track.duration_ms ?? null,
  }
}

export function usePersonalPlaylists() {
  async function load(force = false): Promise<void> {
    if (loaded.value && !force) return
    const response = await apiClient.get<{ data: PlaylistSummary[] }>(BASE)
    playlists.value = response.data
    loaded.value = true
  }

  async function create(name: string): Promise<PlaylistSummary> {
    const response = await apiClient.post<{ data: PlaylistSummary }>(BASE, { name: name.trim() })
    playlists.value = [response.data, ...playlists.value]
    return response.data
  }

  async function open(id: number): Promise<PlaylistDetail> {
    const response = await apiClient.get<{ data: PlaylistDetail }>(`${BASE}/${id}`)
    return response.data
  }

  // Returns 'added' for a new video and 'exists' when it was already there.
  async function addTrack(playlistId: number, track: PlaylistableTrack): Promise<'added' | 'exists'> {
    const response = await apiClient.post<{ data: PlaylistItem; meta: { already_in_playlist: boolean } }>(
      `${BASE}/${playlistId}/items`,
      videoPayload(track),
    )
    await load(true)
    return response.meta.already_in_playlist ? 'exists' : 'added'
  }

  async function rename(id: number, name: string): Promise<PlaylistSummary> {
    const response = await apiClient.patch<{ data: PlaylistSummary }>(`${BASE}/${id}`, { name: name.trim() })
    playlists.value = playlists.value.map((playlist) => (playlist.id === id ? response.data : playlist))
    return response.data
  }

  async function removeItem(playlistId: number, itemId: number): Promise<void> {
    await apiClient.delete<void>(`${BASE}/${playlistId}/items/${itemId}`)
    await load(true)
  }

  async function remove(id: number): Promise<void> {
    await apiClient.delete<void>(`${BASE}/${id}`)
    playlists.value = playlists.value.filter((playlist) => playlist.id !== id)
  }

  function reset(): void {
    playlists.value = []
    loaded.value = false
  }

  return { playlists, loaded, load, create, open, addTrack, rename, removeItem, remove, reset }
}
