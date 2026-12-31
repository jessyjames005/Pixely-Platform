// Unit tests for the track metadata composable
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { apiClient } from '@shared/services/apiClient'
import { clearTrackMetaCache, fetchTrackMeta, type TrackMeta } from './useTrackMeta'

vi.mock('@shared/services/apiClient', () => ({ apiClient: { get: vi.fn() } }))

const get = vi.mocked(apiClient.get)
const meta = (id: string): TrackMeta => ({
  youtube_video_id: id,
  title: `Title ${id}`,
  artist: 'Artist',
  duration_ms: 1000,
  release_year: 2020,
  year_source: 'upload',
  artwork_url: null,
})

describe('fetchTrackMeta', () => {
  beforeEach(() => {
    get.mockReset()
    clearTrackMetaCache()
  })

  it('requests unique ids once and caches the answers', async () => {
    get.mockResolvedValue({ data: { aaaaaa1: meta('aaaaaa1'), bbbbbb2: meta('bbbbbb2') } })

    const first = await fetchTrackMeta(['aaaaaa1', 'bbbbbb2', 'aaaaaa1', ''])
    const second = await fetchTrackMeta(['aaaaaa1'])

    expect(get).toHaveBeenCalledTimes(1)
    expect(get).toHaveBeenCalledWith('/me/music/track-meta', { ids: 'aaaaaa1,bbbbbb2' })
    expect(Object.keys(first)).toEqual(['aaaaaa1', 'bbbbbb2'])
    expect(second.aaaaaa1.title).toBe('Title aaaaaa1')
  })

  it('splits requests in batches of 50 ids', async () => {
    get.mockResolvedValue({ data: {} })
    const ids = Array.from({ length: 120 }, (_, i) => `video${String(i).padStart(4, '0')}`)

    await fetchTrackMeta(ids)

    expect(get).toHaveBeenCalledTimes(3)
    expect((get.mock.calls[2][1] as { ids: string }).ids.split(',')).toHaveLength(20)
  })

  it('returns what it has when a batch fails', async () => {
    get.mockRejectedValueOnce(new Error('offline'))

    expect(await fetchTrackMeta(['aaaaaa1'])).toEqual({})
  })

  it('omits videos the API does not know', async () => {
    get.mockResolvedValue({ data: { aaaaaa1: meta('aaaaaa1') } })

    expect(Object.keys(await fetchTrackMeta(['aaaaaa1', 'gone123']))).toEqual(['aaaaaa1'])
  })
})
