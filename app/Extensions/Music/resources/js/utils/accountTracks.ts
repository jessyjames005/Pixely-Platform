// Display helpers of the Pixely Music account: one common "track row" shape for
// favorites, history and playlists, and the formatting of duration and year.
import type { TrackMeta } from '../composables/useTrackMeta'

export interface TrackRow {
  /** Resource id (the YouTube video id for every track played on the site). */
  id: string
  title: string
  artist: string | null
  artwork: string | null
  durationMs: number | null
  year: number | null
  /** "release" = real release year, "upload" = video upload year (approximate). */
  yearSource: string | null
}

// "3:21" / "1:02:03"; "--:--" when the length is not known (never an invented one).
export function formatDuration(ms: number | null | undefined): string {
  if (!ms || ms <= 0) return '--:--'

  const totalSeconds = Math.round(ms / 1000)
  const hours = Math.floor(totalSeconds / 3600)
  const minutes = Math.floor((totalSeconds % 3600) / 60)
  const seconds = String(totalSeconds % 60).padStart(2, '0')

  return hours > 0 ? `${hours}:${String(minutes).padStart(2, '0')}:${seconds}` : `${minutes}:${seconds}`
}

// "2011", "≈ 2011" when the year only comes from the upload date, "" when unknown.
export function formatYear(year: number | null | undefined, source: string | null | undefined): string {
  if (!year) return ''
  return source === 'upload' ? `≈ ${year}` : String(year)
}

const isWebUrl = (value: unknown): value is string => typeof value === 'string' && /^https?:\/\//.test(value)
const text = (value: unknown): string | null => (typeof value === 'string' && value.trim() !== '' ? value.trim() : null)
const positiveNumber = (value: unknown): number | null => (typeof value === 'number' && value > 0 ? value : null)

// Builds a row from the metadata stored with a favorite / history entry, completed
// (never overwritten) by freshly resolved metadata for older entries that lack it.
export function toTrackRow(id: string, metadata: Record<string, unknown> | null, resolved?: TrackMeta | null): TrackRow {
  const stored = metadata ?? {}
  const storedYear = positiveNumber(stored.release_year)
  // Old favorites were saved with the video id as their "title": that is no title at all.
  const storedTitle = text(stored.title)
  const usableTitle = storedTitle !== null && storedTitle !== id ? storedTitle : null

  return {
    id,
    title: usableTitle ?? resolved?.title ?? id,
    artist: text(stored.artist) ?? resolved?.artist ?? null,
    artwork: isWebUrl(stored.artwork_url) ? stored.artwork_url : isWebUrl(resolved?.artwork_url) ? resolved.artwork_url : null,
    durationMs: positiveNumber(stored.duration_ms) ?? resolved?.duration_ms ?? null,
    year: storedYear ?? resolved?.release_year ?? null,
    yearSource: storedYear ? text(stored.year_source) : (resolved?.year_source ?? null),
  }
}

// True when an entry lacks what the account shows, so it is worth resolving.
export function needsMeta(metadata: Record<string, unknown> | null, id?: string): boolean {
  const stored = metadata ?? {}
  const title = text(stored.title)
  return !positiveNumber(stored.duration_ms) || !positiveNumber(stored.release_year) || !title || title === id
}

export type TrackSort = 'recent' | 'title' | 'artist' | 'year'

// Sorts a copy: "recent" keeps the order of the server (most recent first).
export function sortRows<T extends TrackRow>(rows: T[], sort: TrackSort): T[] {
  const copy = [...rows]
  const compare = (a: string | null, b: string | null): number => (a ?? '').localeCompare(b ?? '', undefined, { sensitivity: 'base' })

  if (sort === 'title') copy.sort((a, b) => compare(a.title, b.title))
  else if (sort === 'artist') copy.sort((a, b) => compare(a.artist, b.artist) || compare(a.title, b.title))
  else if (sort === 'year') copy.sort((a, b) => (b.year ?? 0) - (a.year ?? 0) || compare(a.title, b.title))

  return copy
}

export function filterRows<T extends TrackRow>(rows: T[], query: string): T[] {
  const needle = query.trim().toLocaleLowerCase()
  if (needle === '') return rows
  return rows.filter((row) => `${row.title} ${row.artist ?? ''}`.toLocaleLowerCase().includes(needle))
}

// Deep link that makes the public site play a track / a personal playlist.
export const playTrackLink = (id: string): { path: string; query: { play: string } } => ({ path: '/pixely-music', query: { play: id } })
export const playPlaylistLink = (id: number): { path: string; query: { playlist: string } } => ({ path: '/pixely-music', query: { playlist: String(id) } })

export function formatDateTime(iso: string | null | undefined, locale?: string): string {
  if (!iso) return ''
  const date = new Date(iso)
  return Number.isNaN(date.getTime())
    ? ''
    : new Intl.DateTimeFormat(locale, { dateStyle: 'medium', timeStyle: 'short' }).format(date)
}
