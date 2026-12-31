// Pinia store for the public Pixely Registry catalog (GET /api/v1/packages).
// Read-only: it lists what the Registry publishes; installing is done by
// uploading the package .zip through the Extension Manager.
import { defineStore } from 'pinia'
import { apiClient } from '@shared/services/apiClient'
import type { RegistryCatalogResponse, RegistryPackage, RegistryPackageType } from '../models/RegistryPackage'

const PAGE_SIZE = 24

export interface RegistryFilters {
  query: string
  type: RegistryPackageType | null
}

interface RegistryState {
  packages: RegistryPackage[]
  nextCursor: string | null
  hasMore: boolean
  filters: RegistryFilters
}

// Ignores responses of superseded requests (fast typing in the search box).
let requestGeneration = 0

export const useRegistryStore = defineStore('registry', {
  state: (): RegistryState => ({
    packages: [],
    nextCursor: null,
    hasMore: false,
    filters: { query: '', type: null },
  }),

  actions: {
    // Loads the first page for the given filters, replacing the current list.
    async fetchPackages(filters: RegistryFilters): Promise<void> {
      const generation = ++requestGeneration
      const response = await apiClient.get<RegistryCatalogResponse>('/packages', {
        q: filters.query.trim() || undefined,
        package_type: filters.type ?? undefined,
        per_page: PAGE_SIZE,
      })

      if (generation !== requestGeneration) return
      this.filters = { ...filters }
      this.packages = response.data
      this.nextCursor = response.meta.next_cursor
      this.hasMore = response.meta.has_more
    },

    // Appends the next page (same filters as the last fetch).
    async loadMore(): Promise<void> {
      if (!this.hasMore || !this.nextCursor) return

      const generation = requestGeneration
      const response = await apiClient.get<RegistryCatalogResponse>('/packages', {
        q: this.filters.query.trim() || undefined,
        package_type: this.filters.type ?? undefined,
        per_page: PAGE_SIZE,
        cursor: this.nextCursor,
      })

      if (generation !== requestGeneration) return
      this.packages = [...this.packages, ...response.data]
      this.nextCursor = response.meta.next_cursor
      this.hasMore = response.meta.has_more
    },
  },
})
