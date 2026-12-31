// Unit tests for the personal playlists composable
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { apiClient } from '@shared/services/apiClient'

vi.mock('@shared/services/apiClient', () => ({
  apiClient: { get: vi.fn(), post: vi.fn(), delete: vi.fn() },
}))

const get = vi.mocked(apiClient.get)
const post = vi.mocked(apiClient.post)
const del = vi.mocked(apiClient.delete)

const summary = (id: number, name: string) => ({ id, name, items_count: 0, cover_url: null, updated_at: null })
const track = { id: 'abc123xyz', title: 'Song', artist: { name: 'Band' }, artwork_url: 'https://img.test/a.jpg', source_type: 'youtube', youtube_video_id: 'abc123xyz', duration_ms: 1000 }

async function fresh() {
  vi.resetModules()
  return (await import('./usePersonalPlaylists')).usePersonalPlaylists()
}

describe('isPlaylistable', () => {
  it('only accepts YouTube tracks with a video id', async () => {
    vi.resetModules()
    const { isPlaylistable } = await import('./usePersonalPlaylists')
    expect(isPlaylistable(track)).toBe(true)
    expect(isPlaylistable({ ...track, source_type: 'local' })).toBe(false)
    expect(isPlaylistable({ ...track, youtube_video_id: null })).toBe(false)
  })
})

describe('usePersonalPlaylists', () => {
  beforeEach(() => {
    get.mockReset()
    post.mockReset()
    del.mockReset()
  })

  it('loads once unless forced', async () => {
    get.mockResolvedValue({ data: [summary(1, 'Mix')] })
    const lists = await fresh()

    await lists.load()
    await lists.load()
    expect(get).toHaveBeenCalledTimes(1)
    expect(lists.playlists.value.map((p) => p.name)).toEqual(['Mix'])

    await lists.load(true)
    expect(get).toHaveBeenCalledTimes(2)
  })

  it('creates a playlist with a trimmed name and puts it first', async () => {
    get.mockResolvedValue({ data: [summary(1, 'Old')] })
    post.mockResolvedValue({ data: summary(2, 'New') })
    const lists = await fresh()
    await lists.load()

    const created = await lists.create('  New  ')

    expect(post).toHaveBeenCalledWith('/me/music/playlists', { name: 'New' })
    expect(created.id).toBe(2)
    expect(lists.playlists.value.map((p) => p.name)).toEqual(['New', 'Old'])
  })

  it('stores a track with only valid artwork URLs and reports duplicates', async () => {
    get.mockResolvedValue({ data: [] })
    post
      .mockResolvedValueOnce({ data: { id: 1 }, meta: { already_in_playlist: false } })
      .mockResolvedValueOnce({ data: { id: 1 }, meta: { already_in_playlist: true } })
    const lists = await fresh()

    expect(await lists.addTrack(5, track)).toBe('added')
    expect(await lists.addTrack(5, { ...track, artwork_url: 'data:image/svg+xml;base64,AAA' })).toBe('exists')

    expect(post).toHaveBeenNthCalledWith(1, '/me/music/playlists/5/items', {
      youtube_video_id: 'abc123xyz',
      title: 'Song',
      artist: 'Band',
      artwork_url: 'https://img.test/a.jpg',
      duration_ms: 1000,
    })
    expect(post.mock.calls[1][1]).toMatchObject({ artwork_url: null })
  })

  it('removes a playlist locally after the API call', async () => {
    get.mockResolvedValue({ data: [summary(1, 'A'), summary(2, 'B')] })
    del.mockResolvedValue(undefined)
    const lists = await fresh()
    await lists.load()

    await lists.remove(1)

    expect(del).toHaveBeenCalledWith('/me/music/playlists/1')
    expect(lists.playlists.value.map((p) => p.id)).toEqual([2])
  })
})
