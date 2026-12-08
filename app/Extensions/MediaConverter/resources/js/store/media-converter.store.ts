// Pinia store for the MediaConverter extension.
import { defineStore } from 'pinia'
import { apiClient } from '@shared/services/apiClient'
import type { MediaConverterItem } from '../models/MediaConverter'

interface MediaConverterState {
  items: MediaConverterItem[]
}

export const useMediaConverterStore = defineStore('mediaConverter', {
  state: (): MediaConverterState => ({
    items: [],
  }),

  actions: {
    async fetchItems(): Promise<void> {
      const result = await apiClient.getCollection<MediaConverterItem>('/media-converter')
      this.items = result.resources
    },
  },
})
