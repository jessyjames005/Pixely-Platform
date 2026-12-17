// Display metadata of YouTube videos (clean title/artist, duration, release year)
// served by the Music API for signed-in listeners. Best effort: any failure
// simply yields no metadata, callers keep working with what they already have.
import { apiClient } from '@shared/services/apiClient'

export interface TrackMeta {
  youtube_video_id: string
  title: string
  artist: string | null
  duration_ms: number | null
  release_year: number | null
  // "release": release date of an official Topic upload; "upload": video upload year (approximate).
  year_source: 'release' | 'upload' | null
  artwork_url: string | null
}

const ENDPOINT = '/me/music/track-meta'
const MAX_IDS = 50

const cache = new Map<string, TrackMeta>()

// Returns the metadata of the given videos, keyed by video id.
export async function fetchTrackMeta(videoIds: string[]): Promise<Record<string, TrackMeta>> {
  const ids = [...new Set(videoIds.filter(Boolean))]
  const missing = ids.filter((id) => !cache.has(id))

  for (let offset = 0; offset < missing.length; offset += MAX_IDS) {
    const batch = missing.slice(offset, offset + MAX_IDS)
    try {
      const response = await apiClient.get<{ data: Record<string, TrackMeta> }>(ENDPOINT, { ids: batch.join(',') })
      for (const [id, meta] of Object.entries(response.data)) cache.set(id, meta)
    } catch {
      // Metadata is an enrichment: ignore the failure of this batch.
    }
  }

  return Object.fromEntries(ids.filter((id) => cache.has(id)).map((id) => [id, cache.get(id) as TrackMeta]))
}

export function clearTrackMetaCache(): void {
  cache.clear()
}
