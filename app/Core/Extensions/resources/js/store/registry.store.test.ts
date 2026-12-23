// Unit tests for the Registry catalog store
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { apiClient } from '@shared/services/apiClient'
import { useRegistryStore } from './registry.store'
import type { RegistryCatalogResponse, RegistryPackage } from '../models/RegistryPackage'

vi.mock('@shared/services/apiClient', () => ({
  apiClient: { get: vi.fn() },
}))

const pkg = (id: string): RegistryPackage => ({
  type: 'extension',
  package_id: `vendor/${id}`,
  name: id,
  latest_release: { version: '1.0.0', channel: 'stable', published_at: '2026-01-01T00:00:00.000000Z' },
})

const page = (ids: string[], next: string | null): RegistryCatalogResponse => ({
  data: ids.map(pkg),
  meta: { per_page: 24, has_more: next !== null, next_cursor: next },
})

const get = vi.mocked(apiClient.get)

describe('registry store', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    get.mockReset()
  })

  it('sends trimmed filters and replaces the list', async () => {
    get.mockResolvedValue(page(['gallery'], null))
    const store = useRegistryStore()

    await store.fetchPackages({ query: '  gal ', type: 'extension' })

    expect(get).toHaveBeenCalledWith('/packages', { q: 'gal', package_type: 'extension', per_page: 24 })
    expect(store.packages.map((p) => p.name)).toEqual(['gallery'])
    expect(store.hasMore).toBe(false)
  })

  it('omits empty filters', async () => {
    get.mockResolvedValue(page([], null))

    await useRegistryStore().fetchPackages({ query: '   ', type: null })

    expect(get).toHaveBeenCalledWith('/packages', { q: undefined, package_type: undefined, per_page: 24 })
  })

  it('appends the next page with the cursor and the same filters', async () => {
    get.mockResolvedValueOnce(page(['a'], 'cursor-1')).mockResolvedValueOnce(page(['b'], null))
    const store = useRegistryStore()

    await store.fetchPackages({ query: 'x', type: null })
    await store.loadMore()

    expect(get).toHaveBeenLastCalledWith('/packages', {
      q: 'x',
      package_type: undefined,
      per_page: 24,
      cursor: 'cursor-1',
    })
    expect(store.packages.map((p) => p.name)).toEqual(['a', 'b'])
    expect(store.hasMore).toBe(false)
  })

  it('does nothing when there is no next page', async () => {
    get.mockResolvedValue(page(['a'], null))
    const store = useRegistryStore()

    await store.fetchPackages({ query: '', type: null })
    await store.loadMore()

    expect(get).toHaveBeenCalledTimes(1)
  })

  it('ignores the response of a superseded request', async () => {
    let resolveFirst: (value: RegistryCatalogResponse) => void = () => {}
    get
      .mockImplementationOnce(() => new Promise((resolve) => { resolveFirst = resolve }))
      .mockResolvedValueOnce(page(['fresh'], null))
    const store = useRegistryStore()

    const first = store.fetchPackages({ query: 'old', type: null })
    await store.fetchPackages({ query: 'new', type: null })
    resolveFirst(page(['stale'], null))
    await first

    expect(store.packages.map((p) => p.name)).toEqual(['fresh'])
  })
})
