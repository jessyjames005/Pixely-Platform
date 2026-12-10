// Coordinates the debounced administration search request and validates
// API destinations before they become command palette navigation targets.
import { computed, onScopeDispose, ref, watch, type Ref } from 'vue'
import { apiClient } from '@shared/services/apiClient'
import { normalizeAdminDestination } from './navigationShell'

export interface AdminSearchResource {
  type: string
  id: string
  label: string
  destination: string
  metadata: Record<string, string | number | boolean | null>
}

export type AdminSearchDomain =
  | 'users'
  | 'roles'
  | 'settings'
  | 'extensions'
  | 'website_engine'
  | 'files'
  | 'gallery'
  | 'cinema_movie'
  | 'music'
  | 'lyrics'
  | 'translations'
  | 'other'

export interface AdminSearchDomainGroup {
  domain: AdminSearchDomain
  results: AdminSearchResource[]
}

export interface AdminSearchPaletteOption {
  label: string
  to: string
}

interface AdminSearchResponse {
  data: unknown[]
  meta: {
    query: string
    total: number
  }
}

const DOMAIN_BY_TYPE: Record<string, AdminSearchDomain> = {
  user: 'users',
  role: 'roles',
  setting: 'settings',
  extension: 'extensions',
  website_page: 'website_engine',
  website_menu: 'website_engine',
  file: 'files',
  gallery_photo: 'gallery',
  cinema_movie: 'cinema_movie',
  cinema_genre: 'cinema_movie',
  cinema_user: 'cinema_movie',
  music_track: 'music',
  music_album: 'music',
  music_artist: 'music',
  music_genre: 'music',
  music_user: 'music',
  lyric: 'lyrics',
  translation_module: 'translations',
  translation_group: 'translations',
  translation_key: 'translations',
}

function isRecord(value: unknown): value is Record<string, unknown> {
  return value !== null && typeof value === 'object' && !Array.isArray(value)
}

function isMetadata(value: unknown): value is AdminSearchResource['metadata'] {
  return isRecord(value) && Object.values(value).every((item) =>
    item === null
    || typeof item === 'string'
    || typeof item === 'number'
    || typeof item === 'boolean',
  )
}

function isAdminSearchResponse(value: unknown): value is AdminSearchResponse {
  return isRecord(value)
    && Array.isArray(value.data)
    && isRecord(value.meta)
    && typeof value.meta.query === 'string'
    && typeof value.meta.total === 'number'
}

/** Discard malformed API rows and any destination outside the local admin surface. */
export function parseAdminSearchResults(payload: unknown): AdminSearchResource[] {
  if (!isAdminSearchResponse(payload)) {
    throw new Error('Invalid administration search response.')
  }

  return payload.data.flatMap((item): AdminSearchResource[] => {
    if (
      !isRecord(item)
      || typeof item.type !== 'string'
      || typeof item.id !== 'string'
      || typeof item.label !== 'string'
      || typeof item.destination !== 'string'
      || !isMetadata(item.metadata)
    ) {
      return []
    }

    const destination = normalizeAdminDestination(item.destination)
    if (!destination) return []

    return [{
      type: item.type,
      id: item.id,
      label: item.label,
      destination,
      metadata: item.metadata,
    }]
  })
}

/** Group results by their owning domain while retaining API result order. */
export function groupAdminSearchResults(
  results: readonly AdminSearchResource[],
): AdminSearchDomainGroup[] {
  const grouped = new Map<AdminSearchDomain, AdminSearchResource[]>()

  for (const result of results) {
    const domain = DOMAIN_BY_TYPE[result.type] ?? 'other'
    const domainResults = grouped.get(domain) ?? []
    domainResults.push(result)
    grouped.set(domain, domainResults)
  }

  return Array.from(grouped, ([domain, domainResults]) => ({
    domain,
    results: domainResults,
  }))
}

/** Flatten grouped results in the same order used by the command palette. */
export function flattenAdminSearchGroups(
  groups: readonly AdminSearchDomainGroup[],
): AdminSearchPaletteOption[] {
  return groups.flatMap((group) => group.results.map((result) => ({
    label: result.label,
    to: result.destination,
  })))
}

/** Search after a short debounce and ignore responses for superseded queries. */
export function useAdminSearch(
  query: Readonly<Ref<string>>,
  enabled: Readonly<Ref<boolean>>,
  debounceMs = 250,
) {
  const results = ref<AdminSearchResource[]>([])
  const loading = ref(false)
  const error = ref(false)
  let latestRequest = 0

  watch(
    [query, enabled],
    ([currentQuery, isEnabled], _previous, onCleanup) => {
      const requestId = ++latestRequest
      const normalizedQuery = currentQuery.trim()

      results.value = []
      loading.value = false
      error.value = false

      if (!isEnabled || normalizedQuery.length < 2) return

      loading.value = true
      const timer = setTimeout(async () => {
        try {
          const response = await apiClient.get<unknown>('/admin/search', {
            q: normalizedQuery,
            limit: 50,
          })
          if (requestId !== latestRequest) return
          results.value = parseAdminSearchResults(response)
        } catch {
          if (requestId === latestRequest) error.value = true
        } finally {
          if (requestId === latestRequest) loading.value = false
        }
      }, debounceMs)

      onCleanup(() => clearTimeout(timer))
    },
    { immediate: true, flush: 'sync' },
  )

  // Invalidate any outstanding promise if the palette's owning layout unmounts.
  onScopeDispose(() => {
    latestRequest += 1
  })

  return {
    results,
    groups: computed(() => groupAdminSearchResults(results.value)),
    loading,
    error,
  }
}
