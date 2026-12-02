import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { effectScope, ref } from 'vue'
import { apiClient } from '@shared/services/apiClient'
import {
  flattenAdminSearchGroups,
  groupAdminSearchResults,
  useAdminSearch,
  type AdminSearchResource,
} from './useAdminSearch'

vi.mock('@shared/services/apiClient', () => ({
  apiClient: {
    get: vi.fn(),
  },
}))

function searchResponse(query: string, label = query) {
  return {
    data: [{
      type: 'music_track',
      id: `track:${query}`,
      label,
      destination: '/admin/music',
      metadata: {},
    }],
    meta: { query, total: 1 },
  }
}

async function flushPromises(): Promise<void> {
  await Promise.resolve()
  await Promise.resolve()
}

describe('admin resource search', () => {
  let stopScope: (() => void) | undefined

  beforeEach(() => {
    vi.useFakeTimers()
    vi.clearAllMocks()
  })

  afterEach(() => {
    stopScope?.()
    stopScope = undefined
    vi.useRealTimers()
  })

  // The endpoint is not queried for short terms, and invalid destinations are excluded.
  it('debounces valid queries and filters unsafe destinations', async () => {
    vi.mocked(apiClient.get).mockResolvedValue({
      data: [
        ...searchResponse('music').data,
        {
          type: 'music_track',
          id: 'track:external',
          label: 'External',
          destination: 'https://evil.test/admin',
          metadata: {},
        },
      ],
      meta: { query: 'music', total: 2 },
    } as never)

    const query = ref('')
    const enabled = ref(true)
    const scope = effectScope()
    const search = scope.run(() => useAdminSearch(query, enabled))!
    stopScope = () => scope.stop()

    query.value = 'm'
    await vi.advanceTimersByTimeAsync(250)
    expect(apiClient.get).not.toHaveBeenCalled()

    query.value = ' music '
    await vi.advanceTimersByTimeAsync(249)
    expect(apiClient.get).not.toHaveBeenCalled()
    await vi.advanceTimersByTimeAsync(1)
    await flushPromises()

    expect(apiClient.get).toHaveBeenCalledWith('/admin/search', { q: 'music', limit: 50 })
    expect(search.results.value.map((result) => result.label)).toEqual(['music'])
    expect(search.error.value).toBe(false)
  })

  // A slow prior request must never replace results for the current query.
  it('ignores stale responses when the query changes during a request', async () => {
    let resolveFirst!: (value: unknown) => void
    let resolveSecond!: (value: unknown) => void
    vi.mocked(apiClient.get)
      .mockImplementationOnce(() => new Promise((resolve) => {
        resolveFirst = resolve
      }) as never)
      .mockImplementationOnce(() => new Promise((resolve) => {
        resolveSecond = resolve
      }) as never)

    const query = ref('first')
    const enabled = ref(true)
    const scope = effectScope()
    const search = scope.run(() => useAdminSearch(query, enabled))!
    stopScope = () => scope.stop()

    await vi.advanceTimersByTimeAsync(250)
    expect(apiClient.get).toHaveBeenCalledTimes(1)

    query.value = 'second'
    await vi.advanceTimersByTimeAsync(250)
    expect(apiClient.get).toHaveBeenCalledTimes(2)

    resolveFirst(searchResponse('first'))
    await flushPromises()
    expect(search.results.value).toEqual([])

    resolveSecond(searchResponse('second'))
    await flushPromises()
    expect(search.results.value.map((result) => result.label)).toEqual(['second'])
  })

  // Failures remain an explicit state so the command palette can announce them.
  it('exposes API failures instead of swallowing them', async () => {
    vi.mocked(apiClient.get).mockRejectedValue(new Error('Unavailable'))

    const query = ref('users')
    const enabled = ref(true)
    const scope = effectScope()
    const search = scope.run(() => useAdminSearch(query, enabled))!
    stopScope = () => scope.stop()

    await vi.advanceTimersByTimeAsync(250)
    await flushPromises()

    expect(search.error.value).toBe(true)
    expect(search.loading.value).toBe(false)
  })

  // Results sharing an owner stay together, while unknown provider types remain visible.
  it('groups resources by domain without dropping unknown types', () => {
    const resources: AdminSearchResource[] = [
      { type: 'music_track', id: 'track:1', label: 'Track', destination: '/admin/music', metadata: {} },
      { type: 'music_album', id: 'album:1', label: 'Album', destination: '/admin/music', metadata: {} },
      { type: 'custom_record', id: 'custom:1', label: 'Custom', destination: '/admin/custom', metadata: {} },
    ]

    expect(groupAdminSearchResults(resources).map((group) => [
      group.domain,
      group.results.map((result) => result.label),
    ])).toEqual([
      ['music', ['Track', 'Album']],
      ['other', ['Custom']],
    ])
  })

  // Keyboard option order must match the domain-grouped rows rendered in the palette.
  it('flattens interleaved results in their grouped display order', () => {
    const resources: AdminSearchResource[] = [
      { type: 'music_track', id: 'track:1', label: 'Track', destination: '/admin/music', metadata: {} },
      { type: 'gallery_photo', id: 'photo:1', label: 'Photo', destination: '/admin/gallery', metadata: {} },
      { type: 'music_album', id: 'album:1', label: 'Album', destination: '/admin/music', metadata: {} },
    ]

    expect(flattenAdminSearchGroups(groupAdminSearchResults(resources))).toEqual([
      { label: 'Track', to: '/admin/music' },
      { label: 'Album', to: '/admin/music' },
      { label: 'Photo', to: '/admin/gallery' },
    ])
  })
})
