// Unit tests for the account track helpers
import { describe, expect, it } from 'vitest'
import {
  filterRows,
  formatDateTime,
  formatDuration,
  formatYear,
  needsMeta,
  playPlaylistLink,
  playTrackLink,
  sortRows,
  toTrackRow,
  type TrackRow,
} from './accountTracks'
import type { TrackMeta } from '../composables/useTrackMeta'

const resolved: TrackMeta = {
  youtube_video_id: 'abc123xyz',
  title: 'Pumped Up Kicks',
  artist: "Bormin'",
  duration_ms: 141000,
  release_year: 2011,
  year_source: 'release',
  artwork_url: 'https://i.ytimg.com/vi/abc123xyz/mqdefault.jpg',
}

describe('formatDuration', () => {
  it('formats minutes and hours', () => {
    expect(formatDuration(201000)).toBe('3:21')
    expect(formatDuration(59000)).toBe('0:59')
    expect(formatDuration(3723000)).toBe('1:02:03')
  })

  it('never invents a length', () => {
    expect(formatDuration(null)).toBe('--:--')
    expect(formatDuration(0)).toBe('--:--')
    expect(formatDuration(undefined)).toBe('--:--')
  })
})

describe('formatYear', () => {
  it('marks upload years as approximate', () => {
    expect(formatYear(2011, 'release')).toBe('2011')
    expect(formatYear(2011, 'upload')).toBe('≈ 2011')
    expect(formatYear(2011, null)).toBe('2011')
    expect(formatYear(null, 'release')).toBe('')
  })
})

describe('toTrackRow', () => {
  it('reads the metadata stored with a favorite', () => {
    const row = toTrackRow('abc123xyz', {
      title: 'Song',
      artist: 'Band',
      duration_ms: 200000,
      release_year: 2020,
      year_source: 'upload',
      artwork_url: 'https://img.test/a.jpg',
    })

    expect(row).toEqual({
      id: 'abc123xyz',
      title: 'Song',
      artist: 'Band',
      artwork: 'https://img.test/a.jpg',
      durationMs: 200000,
      year: 2020,
      yearSource: 'upload',
    })
  })

  it('completes an old favorite from resolved metadata without overwriting what is stored', () => {
    const row = toTrackRow('abc123xyz', { title: 'My own title', source_type: 'youtube' }, resolved)

    expect(row).toMatchObject({
      title: 'My own title',
      artist: "Bormin'",
      durationMs: 141000,
      year: 2011,
      yearSource: 'release',
      artwork: 'https://i.ytimg.com/vi/abc123xyz/mqdefault.jpg',
    })
  })

  it('does not mistake a video id saved as the title for a real title', () => {
    const row = toTrackRow('abc123xyz', { title: 'abc123xyz' }, resolved)

    expect(row.title).toBe('Pumped Up Kicks')
    expect(needsMeta({ title: 'abc123xyz', duration_ms: 1000, release_year: 2000 }, 'abc123xyz')).toBe(true)
    expect(needsMeta({ title: 'Real', duration_ms: 1000, release_year: 2000 }, 'abc123xyz')).toBe(false)
  })

  it('falls back to the id and ignores non-web covers', () => {
    const row = toTrackRow('abc123xyz', { artwork_url: 'data:image/png;base64,AAA', duration_ms: 0 })

    expect(row).toMatchObject({ title: 'abc123xyz', artist: null, artwork: null, durationMs: null, year: null })
  })
})

describe('needsMeta', () => {
  it('flags entries that miss the data the account shows', () => {
    expect(needsMeta(null)).toBe(true)
    expect(needsMeta({ title: 'x', duration_ms: 1000 })).toBe(true)
    expect(needsMeta({ title: 'x', duration_ms: 1000, release_year: 2000 })).toBe(false)
  })
})

describe('sortRows / filterRows', () => {
  const row = (id: string, title: string, artist: string | null, year: number | null): TrackRow => ({
    id, title, artist, artwork: null, durationMs: null, year, yearSource: null,
  })
  const rows = [row('1', 'Zebra', 'Beta', 2001), row('2', 'apple', 'Alpha', 2015), row('3', 'Mango', null, null)]

  it('keeps the server order for "recent" and never mutates the input', () => {
    expect(sortRows(rows, 'recent').map((r) => r.id)).toEqual(['1', '2', '3'])
    sortRows(rows, 'title')
    expect(rows.map((r) => r.id)).toEqual(['1', '2', '3'])
  })

  it('sorts by title, artist and year (newest first, unknown last)', () => {
    expect(sortRows(rows, 'title').map((r) => r.id)).toEqual(['2', '3', '1'])
    expect(sortRows(rows, 'artist').map((r) => r.id)).toEqual(['3', '2', '1'])
    expect(sortRows(rows, 'year').map((r) => r.id)).toEqual(['2', '1', '3'])
  })

  it('filters on title and artist, ignoring case', () => {
    expect(filterRows(rows, ' ALP ').map((r) => r.id)).toEqual(['2'])
    expect(filterRows(rows, 'zeb').map((r) => r.id)).toEqual(['1'])
    expect(filterRows(rows, '').length).toBe(3)
  })
})

describe('links and dates', () => {
  it('builds the deep links read by the public site', () => {
    expect(playTrackLink('abc123xyz')).toEqual({ path: '/pixely-music', query: { play: 'abc123xyz' } })
    expect(playPlaylistLink(7)).toEqual({ path: '/pixely-music', query: { playlist: '7' } })
  })

  it('formats a date and tolerates garbage', () => {
    expect(formatDateTime('2026-12-18T10:30:00Z', 'en')).toContain('2026')
    expect(formatDateTime('nope')).toBe('')
    expect(formatDateTime(null)).toBe('')
  })
})
