// Builds the metadata stored with a favorite: everything the account space needs
// to show it without asking again (artist, title, duration, year, cover).
import type { TrackMeta } from '../composables/useTrackMeta'

export interface FavoriteSourceTrack {
  title: string
  artist?: { name: string }
  album?: { title: string }
  source_type: string
  youtube_video_id?: string | null
  duration_ms?: number | null
  artwork_url?: string | null
}

const isWebUrl = (value: string | null | undefined): value is string => Boolean(value && /^https?:\/\//.test(value))

export function buildFavoriteMetadata(track: FavoriteSourceTrack, meta?: TrackMeta | null): Record<string, unknown> {
  const duration = track.duration_ms && track.duration_ms > 0 ? track.duration_ms : (meta?.duration_ms ?? null)
  const artwork = isWebUrl(track.artwork_url) ? track.artwork_url : isWebUrl(meta?.artwork_url) ? meta?.artwork_url : null

  return {
    title: meta?.title ?? track.title,
    artist: meta?.artist ?? track.artist?.name ?? null,
    album: track.album?.title ?? null,
    source_type: track.source_type,
    youtube_video_id: track.youtube_video_id ?? null,
    duration_ms: duration,
    release_year: meta?.release_year ?? null,
    year_source: meta?.year_source ?? null,
    artwork_url: artwork,
  }
}
