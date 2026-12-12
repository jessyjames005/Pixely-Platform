<script setup lang="ts">
/**
 * Reusable Music Catalog Grid component used in both public and admin parts.
 */
import { translate as t } from '@shared/plugins/i18n'

interface TrackItem {
  id: string | number
  title: string
  artist?: { name: string }
  album?: { title: string }
  artwork_url?: string | null
  duration_ms?: number | null
}

defineProps<{
  items: TrackItem[]
  loading?: boolean
  title?: string
}>()

const emit = defineEmits<{
  (e: 'select', track: TrackItem): void
}>()

function formatMs(ms: number | null | undefined): string {
  if (!ms) return '--:--'
  const s = Math.floor(ms / 1000)
  const m = Math.floor(s / 60)
  const sec = s % 60
  return `${m}:${sec.toString().padStart(2, '0')}`
}
</script>

<template>
  <div class="music-catalog-grid-component">
    <div
      v-if="title"
      class="text-h6 font-weight-bold mb-4"
    >
      {{ title }}
    </div>
    <v-progress-linear
      v-if="loading"
      indeterminate
      color="success"
      class="mb-4"
    />
    <div class="zm-small-cards-grid">
      <div
        v-for="item in items"
        :key="item.id"
        class="zm-small-card"
        @click="emit('select', item)"
      >
        <div class="zm-small-card-art">
          <img
            v-if="item.artwork_url"
            :src="item.artwork_url"
            :alt="item.title"
            class="zm-art"
          >
          <div
            v-else
            class="zm-art zm-art-empty"
          >
            💿
          </div>
          <div class="zm-small-play-badge">
            ▶
          </div>
        </div>
        <div class="zm-small-card-title">
          {{ item.title }}
        </div>
        <div class="zm-small-card-artist">
          {{ item.artist?.name || 'Inconnu' }} • {{ formatMs(item.duration_ms) }}
        </div>
      </div>
    </div>
    <div
      v-if="!loading && items.length === 0"
      class="text-center text-medium-emphasis py-8"
    >
      {{ t('music.music.state.empty', 'Aucun titre disponible.') }}
    </div>
  </div>
</template>

<style scoped>
.zm-small-cards-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
  gap: 16px;
}
.zm-small-card {
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  padding: 10px;
  cursor: pointer;
  display: flex;
  flex-direction: column;
  gap: 8px;
  transition: transform 0.2s, box-shadow 0.2s;
}
.zm-small-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
  border-color: #7029E8;
}
.zm-small-card-art {
  width: 100%;
  aspect-ratio: 16 / 9;
  border-radius: 8px;
  overflow: hidden;
  background: #e5e7eb;
  position: relative;
}
.zm-art {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.zm-art-empty {
  display: grid;
  place-items: center;
  font-size: 1.5rem;
  height: 100%;
  color: #9ca3af;
}
.zm-small-play-badge {
  position: absolute;
  bottom: 6px;
  right: 6px;
  width: 24px;
  height: 24px;
  border-radius: 50%;
  background: #7029E8;
  color: white;
  display: grid;
  place-items: center;
  font-size: 0.75rem;
  opacity: 0;
  transition: opacity 0.2s;
}
.zm-small-card:hover .zm-small-play-badge {
  opacity: 1;
}
.zm-small-card-title {
  font-size: 0.875rem;
  font-weight: 600;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.zm-small-card-artist {
  font-size: 0.75rem;
  color: #6b7280;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
</style>
