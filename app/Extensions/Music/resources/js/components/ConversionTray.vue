<script setup lang="ts">
/**
 * Conversion tray: one "system message" card per MP3/MP4 conversion, with a
 * circular progress ring showing the real percentage. A card leaves by itself
 * once the conversion is over (the parent removes it); failures can be closed.
 */
import { translate as t } from '@shared/plugins/i18n'
import type { ConversionIssue, ConversionTrayItem } from '../composables/useMediaConversion'

defineProps<{ items: ConversionTrayItem[] }>()
const emit = defineEmits<{ dismiss: [key: string] }>()

function phaseText(item: ConversionTrayItem): string {
  if (item.status === 'completed') return t('music.ui.msg.conversion_done_short', 'Prête — le téléchargement a démarré.')
  if (item.status === 'failed') return issueText(item.issue ?? 'failed')
  if (item.phase === 'download') return t('music.ui.msg.conversion_phase_download', 'Téléchargement de la vidéo…')
  if (item.phase === 'convert') return t('music.ui.msg.conversion_phase_convert', 'Conversion en :format…', { format: item.format.toUpperCase() })
  return t('music.ui.msg.conversion_phase_queued', 'En attente…')
}

function issueText(issue: ConversionIssue): string {
  const texts: Record<ConversionIssue, string> = {
    rate_limited: t('music.ui.msg.conversion_rate_limited', 'Trop de conversions. Réessayez dans une minute.'),
    source_refused: t('music.ui.msg.conversion_source_refused', 'Cette vidéo ne peut pas être convertie.'),
    unavailable: t('music.ui.msg.conversion_unavailable', 'Le service de conversion est indisponible.'),
    timeout: t('music.ui.msg.conversion_timeout', 'La conversion prend trop de temps. Réessayez.'),
    failed: t('music.ui.msg.conversion_failed', 'La conversion a échoué. Réessayez.'),
  }
  return texts[issue]
}
</script>

<template>
  <div
    v-if="items.length > 0"
    class="conversion-tray"
    role="status"
    aria-live="polite"
    data-testid="conversion-tray"
  >
    <div
      v-for="item in items"
      :key="item.key"
      class="conversion-card"
      :class="`conversion-card--${item.status}`"
      data-testid="conversion-card"
    >
      <v-progress-circular
        class="conversion-ring"
        :model-value="item.status === 'failed' ? 0 : (item.progress ?? 0)"
        :indeterminate="item.status !== 'failed' && item.status !== 'completed' && item.progress === null"
        :color="item.status === 'failed' ? 'error' : item.status === 'completed' ? 'success' : 'var(--music-accent, #ff0033)'"
        size="46"
        width="4"
        :aria-label="item.title"
      >
        <v-icon
          v-if="item.status === 'completed'"
          icon="mdi-check"
          size="22"
        />
        <v-icon
          v-else-if="item.status === 'failed'"
          icon="mdi-alert-circle-outline"
          size="22"
        />
        <span
          v-else
          class="conversion-percent"
        >{{ item.progress === null ? '…' : `${item.progress}%` }}</span>
      </v-progress-circular>

      <div class="conversion-text">
        <div class="conversion-title">
          {{ item.title }}
          <span class="conversion-format">{{ item.format.toUpperCase() }}</span>
        </div>
        <div class="conversion-phase">
          {{ phaseText(item) }}
        </div>
      </div>

      <v-btn
        v-if="item.status === 'failed' || item.status === 'completed'"
        icon
        size="x-small"
        variant="text"
        :aria-label="$t('core.common.action.close', 'Fermer')"
        @click="emit('dismiss', item.key)"
      >
        <v-icon
          icon="mdi-close"
          size="18"
        />
      </v-btn>
    </div>
  </div>
</template>

<style scoped>
.conversion-tray {
  position: fixed;
  right: 24px;
  bottom: 112px; /* above the player bar */
  z-index: 2400;
  display: flex;
  flex-direction: column;
  gap: 10px;
  width: min(360px, calc(100vw - 32px));
  pointer-events: none;
}

.conversion-card {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 12px 14px;
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 12px;
  background: #212121;
  color: #ffffff;
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.5);
  pointer-events: auto;
}

.conversion-percent {
  color: #ffffff;
  font-size: 0.7rem;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}

.conversion-text {
  min-width: 0;
  flex: 1;
}

.conversion-title {
  overflow: hidden;
  font-size: 0.9rem;
  font-weight: 600;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.conversion-format {
  margin-left: 6px;
  padding: 1px 6px;
  border-radius: 4px;
  background: rgba(255, 255, 255, 0.14);
  font-size: 0.65rem;
  font-weight: 700;
  letter-spacing: 0.04em;
}

.conversion-phase {
  margin-top: 2px;
  color: #aaaaaa;
  font-size: 0.78rem;
}

.conversion-card--failed .conversion-phase {
  color: #fca5a5;
}

@media (max-width: 640px) {
  .conversion-tray {
    right: 16px;
    bottom: 96px;
  }
}
</style>
