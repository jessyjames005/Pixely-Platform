// Unit tests for the favorite metadata builder
import { describe, expect, it } from 'vitest'
import { buildFavoriteMetadata } from './favoriteMetadata'
import type { TrackMeta } from '../composables/useTrackMeta'

const track = {
  title: "Bormin' - Pumped Up Kicks (Official Video)",
  artist: { name: "Bormin'" },
  source_type: 'youtube',
  youtube_video_id: 'abc123xyz',
  duration_ms: 0,
  artwork_url: 'data:image/svg+xml;base64,AAA',
}

const meta: TrackMeta = {
  youtube_video_id: 'abc123xyz',
  title: 'Pumped Up Kicks',
  artist: "Bormin'",
  duration_ms: 141000,
  release_year: 2011,
  year_source: 'release',
  artwork_url: 'https://i.ytimg.com/vi/abc123xyz/mqdefault.jpg',
}

describe('buildFavoriteMetadata', () => {
  it('captures artist, title, duration, year and cover from the resolved metadata', () => {
    expect(buildFavoriteMetadata(track, meta)).toEqual({
      title: 'Pumped Up Kicks',
      artist: "Bormin'",
      album: null,
      source_type: 'youtube',
      youtube_video_id: 'abc123xyz',
      duration_ms: 141000,
      release_year: 2011,
      year_source: 'release',
      artwork_url: 'https://i.ytimg.com/vi/abc123xyz/mqdefault.jpg',
    })
  })

  it('keeps the known track data when no metadata could be resolved', () => {
    const result = buildFavoriteMetadata({ ...track, duration_ms: 200000, artwork_url: 'https://img.test/a.jpg' }, null)

    expect(result).toMatchObject({
      title: track.title,
      artist: "Bormin'",
      duration_ms: 200000,
      release_year: null,
      year_source: null,
      artwork_url: 'https://img.test/a.jpg',
    })
  })

  it('prefers a real track duration and never stores a non-web cover', () => {
    const result = buildFavoriteMetadata({ ...track, duration_ms: 99000 }, { ...meta, artwork_url: null })

    expect(result.duration_ms).toBe(99000)
    expect(result.artwork_url).toBeNull()
  })

  it('leaves the duration empty rather than inventing one', () => {
    expect(buildFavoriteMetadata({ ...track, duration_ms: null }, null).duration_ms).toBeNull()
  })
})
