<script setup lang="ts">
/**
 * Reusable CinemaMovie Catalog Grid component used in both public and admin parts.
 */
import { translate as t } from '@shared/plugins/i18n'

interface MovieItem {
  id: string | number
  originalTitle: string
  releaseDate?: string
  productionStatus?: string
  publicationStatus?: string
}

defineProps<{
  items: MovieItem[]
  loading?: boolean
  title?: string
}>()

const emit = defineEmits<{
  (e: 'select', movie: MovieItem): void
}>()
</script>

<template>
  <div class="cinema-catalog-grid-component">
    <div
      v-if="title"
      class="text-h6 font-weight-bold mb-4"
    >
      {{ title }}
    </div>
    <v-progress-linear
      v-if="loading"
      indeterminate
      color="primary"
      class="mb-4"
    />
    <div class="cinema-cards-grid">
      <div
        v-for="movie in items"
        :key="movie.id"
        class="cinema-card"
        @click="emit('select', movie)"
      >
        <div class="cinema-card-art">
          <div class="cinema-art-empty">
            🎬
          </div>
          <div class="cinema-play-badge">
            ▶
          </div>
        </div>
        <div class="cinema-card-title">
          {{ movie.originalTitle }}
        </div>
        <div class="cinema-card-sub">
          {{ movie.releaseDate || 'TBD' }} • {{ movie.productionStatus }}
        </div>
      </div>
    </div>
    <div
      v-if="!loading && items.length === 0"
      class="text-center text-medium-emphasis py-8"
    >
      {{ t('cinema-movie.cinema-movie.state.empty', 'No movies available.') }}
    </div>
  </div>
</template>

<style scoped>
.cinema-cards-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
  gap: 16px;
}
.cinema-card {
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
.cinema-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
  border-color: #5b5bf5;
}
.cinema-card-art {
  width: 100%;
  aspect-ratio: 2 / 3;
  border-radius: 8px;
  overflow: hidden;
  background: #e5e7eb;
  position: relative;
}
.cinema-art-empty {
  display: grid;
  place-items: center;
  font-size: 2rem;
  height: 100%;
  color: #9ca3af;
}
.cinema-play-badge {
  position: absolute;
  bottom: 8px;
  right: 8px;
  width: 28px;
  height: 28px;
  border-radius: 50%;
  background: #5b5bf5;
  color: white;
  display: grid;
  place-items: center;
  font-size: 0.75rem;
  opacity: 0;
  transition: opacity 0.2s;
}
.cinema-card:hover .cinema-play-badge {
  opacity: 1;
}
.cinema-card-title {
  font-size: 0.875rem;
  font-weight: 600;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.cinema-card-sub {
  font-size: 0.75rem;
  color: #6b7280;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
</style>
