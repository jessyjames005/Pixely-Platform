<script setup lang="ts">
/**
 * One track line of the Pixely Music account (favorites, history, playlists):
 * cover, title and artist, year, duration and per-list actions. Clicking the
 * cover (or its play overlay) asks the parent to play the track.
 */
import { computed } from 'vue'
import { translate as t } from '@shared/plugins/i18n'
import { formatDuration, formatYear, type TrackRow } from '../utils/accountTracks'

const props = defineProps<{ row: TrackRow }>()
const emit = defineEmits<{ play: [] }>()

const yearText = computed(() => formatYear(props.row.year, props.row.yearSource))
const approximateYear = computed(() => props.row.yearSource === 'upload' && props.row.year !== null)
const playLabel = computed(() => `${t('music.ui.account.play', 'Lire')} : ${props.row.title}`)
</script>

<template>
  <div
    class="mtr"
    data-testid="track-row"
  >
    <button
      type="button"
      class="mtr__cover"
      :aria-label="playLabel"
      @click="emit('play')"
    >
      <img
        v-if="row.artwork"
        :src="row.artwork"
        alt=""
        loading="lazy"
      >
      <span
        v-else
        class="mtr__cover-fallback"
        aria-hidden="true"
      >♪</span>
      <span
        class="mtr__play"
        aria-hidden="true"
      >
        <v-icon
          icon="mdi-play"
          size="22"
        />
      </span>
    </button>

    <div class="mtr__text">
      <div class="mtr__title">
        {{ row.title }}
      </div>
      <div class="mtr__artist">
        {{ row.artist ?? '—' }}
        <slot name="meta" />
      </div>
    </div>

    <div
      class="mtr__year"
      :title="approximateYear ? $t('music.ui.account.year_approx_hint', 'Année de mise en ligne de la vidéo (approximative)') : undefined"
    >
      {{ yearText || '—' }}
    </div>
    <div class="mtr__duration">
      {{ formatDuration(row.durationMs) }}
    </div>
    <div class="mtr__actions">
      <slot name="actions" />
    </div>
  </div>
</template>

<style scoped>
.mtr {
  display: grid;
  grid-template-columns: 52px minmax(0, 1fr) 84px 64px auto;
  align-items: center;
  gap: 14px;
  padding: 8px 12px;
  border-radius: 8px;
}

.mtr:hover {
  background: var(--mac-hover);
}

.mtr__cover {
  position: relative;
  width: 52px;
  height: 52px;
  padding: 0;
  overflow: hidden;
  border: 0;
  border-radius: 6px;
  background: var(--mac-surface-strong);
  cursor: pointer;
}

.mtr__cover img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.mtr__cover-fallback {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 100%;
  height: 100%;
  color: var(--mac-muted);
  font-size: 1.4rem;
}

.mtr__play {
  position: absolute;
  inset: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(0, 0, 0, 0.55);
  color: #ffffff;
  opacity: 0;
  transition: opacity 0.15s ease;
}

.mtr__cover:hover .mtr__play,
.mtr__cover:focus-visible .mtr__play {
  opacity: 1;
}

.mtr__cover:focus-visible {
  outline: 2px solid var(--music-accent);
  outline-offset: 2px;
}

.mtr__text {
  min-width: 0;
}

.mtr__title {
  overflow: hidden;
  font-weight: 600;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.mtr__artist {
  overflow: hidden;
  color: var(--mac-muted);
  font-size: 0.85rem;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.mtr__year,
.mtr__duration {
  color: var(--mac-muted);
  font-size: 0.875rem;
  font-variant-numeric: tabular-nums;
}

.mtr__duration {
  text-align: right;
}

.mtr__actions {
  display: flex;
  justify-content: flex-end;
  gap: 2px;
}

@media (max-width: 720px) {
  .mtr {
    grid-template-columns: 52px minmax(0, 1fr) auto;
    gap: 10px;
  }

  .mtr__year,
  .mtr__duration {
    display: none;
  }
}
</style>
