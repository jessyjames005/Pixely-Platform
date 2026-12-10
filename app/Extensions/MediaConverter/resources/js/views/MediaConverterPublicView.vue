<script setup lang="ts">
/**
 * Pixely Media Converter Public View (Inspired by notube.lol interface design)
 * Allows users to input a media URL or search keywords, select format (MP3/MP4),
 * confirm rights, trigger conversion, track real-time progress, and download the converted file.
 */
import { computed, ref, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@core/auth/store/auth.store'
import { translate as t } from '@shared/plugins/i18n'
import { PixelyPublicHeader } from '@design-system'
import { extensionAccents } from '@design-system/tokens/design-tokens'

const router = useRouter()
const authStore = useAuthStore()

const ytDlpAvailable = ref<boolean | null>(null)

onMounted(async () => {
  if (!authStore.initialized) {
    await authStore.checkAuth()
  }
  try {
    const res = await fetch('/api/v1/public/media-converter/status', {
      headers: { 'Accept': 'application/json' },
    })
    const data = await res.json()
    ytDlpAvailable.value = data.data?.yt_dlp_available ?? false
  } catch {
    ytDlpAvailable.value = false
  }
})

// Form state
const sourceUrl = ref('')
const selectedFormat = ref('mp3')
const selectedQuality = ref('standard')
const mediaFile = ref<File | null>(null)
const rightsConfirmed = ref(false)

// Conversion status state
const loading = ref(false)
const errorMessage = ref<string | null>(null)
const conversion = ref<any>(null)
const conversionProgress = ref(0)
const thumbFailed = ref(false)
let pollTimer: number | null = null
let progressTimer: number | null = null

/**
 * Fake progress bar: the API only exposes queued/processing/completed,
 * so we ease towards 92% and jump to 100% when the conversion completes.
 */
function startProgressSimulation(): void {
  conversionProgress.value = 15
  if (progressTimer) clearInterval(progressTimer)
  progressTimer = window.setInterval(() => {
    if (conversionProgress.value < 92) {
      conversionProgress.value = Math.min(92, conversionProgress.value + Math.floor(Math.random() * 10) + 5)
    }
  }, 1500)
}

function stopProgressSimulation(): void {
  if (progressTimer) {
    clearInterval(progressTimer)
    progressTimer = null
  }
}

// Formats and qualities (computed so labels follow the loaded locale)
const formats = computed(() => [
  { label: t('media-converter.public.format.mp3', 'MP3 (Audio)'), value: 'mp3' },
  { label: t('media-converter.public.format.mp4', 'MP4 (Vidéo)'), value: 'mp4' },
])

const qualities = computed(() => [
  { label: t('media-converter.public.quality_option.low', 'Basse (128 kbps / 480p)'), value: 'low' },
  { label: t('media-converter.public.quality_option.standard', 'Standard (192 kbps / 720p)'), value: 'standard' },
  { label: t('media-converter.public.quality_option.high', 'Haute (320 kbps / 1080p)'), value: 'high' },
])

/** Translated message for an API error code, or null when the code is unknown. */
function errorText(code?: string | null): string | null {
  if (!code) return null
  const text = t(`media-converter.error.${String(code).toLowerCase()}`, '')
  return text !== '' ? text : null
}

/**
 * Start conversion request.
 */
async function submitConversion(): Promise<void> {
  if (!sourceUrl.value.trim() && !mediaFile.value) {
    errorMessage.value = t('media-converter.msg.source_required', 'Veuillez saisir un lien ou choisir un fichier.')
    return
  }
  if (sourceUrl.value.trim() && mediaFile.value) {
    errorMessage.value = t('media-converter.msg.source_exclusive', 'Utilisez soit un lien, soit un fichier (pas les deux).')
    return
  }

  loading.value = true
  errorMessage.value = null
  conversion.value = null
  stopPolling()
  stopProgressSimulation()
  conversionProgress.value = 0
  thumbFailed.value = false

  try {
    const body = new FormData()
    if (mediaFile.value) {
      body.append('media_file', mediaFile.value)
    } else {
      body.append('source_url', sourceUrl.value.trim())
    }
    body.append('format', selectedFormat.value)
    body.append('quality', selectedQuality.value)
    body.append('rights_confirmed', rightsConfirmed.value ? '1' : '0')

    const res = await fetch('/api/v1/public/media-converter/conversions', {
      method: 'POST',
      headers: { Accept: 'application/json' },
      body,
    })

    const data = await res.json().catch(() => ({}))

    if (!res.ok) {
      const firstError = data.errors ? (Object.values(data.errors).flat()[0] as string | undefined) : undefined
      throw new Error(errorText(data.code) ?? firstError ?? data.message ?? t('media-converter.msg.conversion_failed', 'La conversion a échoué.'))
    }

    conversion.value = data.data ?? data
    if (['ready', 'completed'].includes(conversion.value.status)) {
      conversionProgress.value = 100
    } else {
      startProgressSimulation()
      startPolling(conversion.value.id)
    }
  } catch (err: any) {
    errorMessage.value = err.message || t('media-converter.msg.request_error', 'Une erreur est survenue lors de la demande de conversion.')
  } finally {
    loading.value = false
  }
}

function onFileChange(event: Event): void {
  const input = event.target as HTMLInputElement
  mediaFile.value = input.files?.[0] ?? null
  if (mediaFile.value) sourceUrl.value = ''
}

/**
 * Poll conversion status until ready, failed, or expired.
 */
function startPolling(id: string): void {
  pollTimer = window.setInterval(async () => {
    try {
      const res = await fetch(`/api/v1/public/media-converter/conversions/${id}`, {
        headers: { 'Accept': 'application/json' },
      })
      if (!res.ok) return
      const data = await res.json()
      conversion.value = data.data ?? data

      if (['ready', 'completed'].includes(conversion.value.status)) {
        conversionProgress.value = 100
        stopProgressSimulation()
        stopPolling()
      } else if (['failed', 'expired'].includes(conversion.value.status)) {
        stopProgressSimulation()
        stopPolling()
      }
    } catch {
      // Network hiccup during poll; keep trying.
    }
  }, 2000)
}

function stopPolling(): void {
  if (pollTimer) {
    clearInterval(pollTimer)
    pollTimer = null
  }
}

onUnmounted(() => {
  stopPolling()
  stopProgressSimulation()
})
</script>

<template>
  <div
    class="pc-app"
    :style="{ '--converter-accent': extensionAccents.light.mediaConverter?.primary ?? '#e11d48' }"
  >
    <h1 class="sr-only">
      Pixely Media Converter
    </h1>

    <PixelyPublicHeader
      home-to="/pixely-converter"
      extension-name="Converter"
      :extension-accent="extensionAccents.light.mediaConverter?.primary ?? '#e11d48'"
      :search-placeholder="$t('media-converter.public.search_placeholder', 'Rechercher...')"
      :is-authenticated="false"
      @login="router.push('/login')"
      @register="router.push('/register')"
    />

    <main class="pc-main">
      <div class="pc-hero">
        <div class="pc-badge">
          {{ $t('media-converter.public.badge', 'Rapide, sécurisé et sans publicité') }}
        </div>
        <h2 class="pc-title">
          {{ $t('media-converter.public.title', 'Convertisseur Multimédia Pixely') }}
        </h2>
        <p class="pc-subtitle">
          {{ $t('media-converter.public.subtitle', 'Convertissez et téléchargez vos vidéos et musiques préférées en MP3 ou MP4 instantanément.') }}
        </p>

        <!-- Converter Form Card (Notube-inspired layout) -->
        <div class="pc-card">
          <form
            class="pc-form"
            @submit.prevent="submitConversion"
          >
            <div class="pc-input-row">
              <input
                v-model="sourceUrl"
                type="text"
                class="pc-url-input"
                :placeholder="$t('media-converter.public.url_placeholder', 'Collez le lien YouTube / Dailymotion / Vimeo...')"
              >
              <select
                v-model="selectedFormat"
                class="pc-select"
              >
                <option
                  v-for="fmt in formats"
                  :key="fmt.value"
                  :value="fmt.value"
                >
                  {{ fmt.label }}
                </option>
              </select>
              <button
                type="submit"
                class="pc-submit-btn"
                :disabled="loading"
              >
                {{ loading ? $t('media-converter.public.submitting', 'Patientez...') : $t('media-converter.public.submit', 'OK') }}
              </button>
            </div>

            <div class="pc-options-row">
              <label class="pc-label">
                {{ $t('media-converter.public.or_file', 'ou un fichier :') }}
                <input
                  type="file"
                  accept="video/*,audio/*"
                  @change="onFileChange"
                >
              </label>
            </div>

            <div class="pc-options-row">
              <div class="pc-quality-group">
                <label class="pc-label">{{ $t('media-converter.public.quality', 'Qualité :') }}</label>
                <select
                  v-model="selectedQuality"
                  class="pc-select-sm"
                >
                  <option
                    v-for="q in qualities"
                    :key="q.value"
                    :value="q.value"
                  >
                    {{ q.label }}
                  </option>
                </select>
              </div>

              <label class="pc-checkbox-label">
                <input
                  v-model="rightsConfirmed"
                  type="checkbox"
                  required
                >
                <span>{{ $t('media-converter.public.rights', 'Je certifie détenir les droits d’utilisation / accord de la source') }}</span>
              </label>
            </div>
          </form>

          <!-- Error Alert -->
          <div
            v-if="errorMessage"
            class="pc-alert pc-alert-error"
            role="alert"
          >
            {{ errorMessage }}
          </div>

          <!-- Conversion Status & Download Result -->
          <div
            v-if="conversion"
            class="pc-result-box"
          >
            <!-- Media identity: thumbnail, title, artist and final file name -->
            <div
              v-if="conversion.title || conversion.thumbnail_url"
              class="pc-media-card"
            >
              <img
                v-if="conversion.thumbnail_url && !thumbFailed"
                :src="conversion.thumbnail_url"
                :alt="conversion.title ?? ''"
                class="pc-media-thumb"
                referrerpolicy="no-referrer"
                loading="lazy"
                @error="thumbFailed = true"
              >
              <div class="pc-media-meta">
                <p
                  v-if="conversion.title"
                  class="pc-media-title"
                >
                  {{ conversion.title }}
                </p>
                <p
                  v-if="conversion.artist"
                  class="pc-media-artist"
                >
                  {{ conversion.artist }}
                </p>
                <p
                  v-if="conversion.filename"
                  class="pc-media-file"
                >
                  {{ conversion.filename }}
                </p>
              </div>
            </div>

            <div class="pc-status-header">
              <span class="pc-status-title">{{ $t('media-converter.public.status_title', 'État de la conversion :') }}</span>
              <span
                class="pc-badge-status"
                :class="conversion.status"
              >
                {{ $t(`media-converter.public.status.${conversion.status}`, conversion.status) }}
              </span>
            </div>

            <div
              v-if="conversion.status === 'processing' || conversion.status === 'queued'"
              class="pc-processing-info"
            >
              <div class="pc-spinner" />
              <div class="pc-progress-wrapper">
                <div class="pc-progress-header">
              <span>{{ $t('media-converter.public.processing', 'Conversion en cours... Veuillez patienter.') }}</span>
                  <span class="pc-progress-pct">{{ conversionProgress }}%</span>
                </div>
                <div class="pc-progress-track">
                  <div
                    class="pc-progress-fill"
                    :style="{ width: `${conversionProgress}%` }"
                  />
                </div>
              </div>
            </div>

            <div
              v-else-if="conversion.status === 'completed'"
              class="pc-ready-info"
            >
              <p class="pc-success-msg">
                {{ $t('media-converter.public.ready', 'Votre fichier converti est prêt !') }}
              </p>
              <a
                :href="`/api/v1/public/media-converter/conversions/${conversion.id}/download`"
                class="pc-download-btn"
                :download="conversion.filename ?? ''"
              >
                📥 {{ $t('media-converter.public.download', 'Télécharger le fichier (:format)', { format: conversion.format.toUpperCase() }) }}
              </a>
              <span class="pc-ttl-note">{{ $t('media-converter.public.ttl_note', 'Disponible pendant encore quelques minutes.') }}</span>
            </div>

            <div
              v-else-if="conversion.status === 'failed' || conversion.status === 'expired'"
              class="pc-error-info"
            >
              <p>{{ errorText(conversion.error_code) ?? $t('media-converter.public.failed', 'Échec de la conversion ou fichier expiré.') }}</p>
              <p
                v-if="conversion.error_code"
                class="pc-error-code"
              >
                {{ $t('media-converter.public.error_code', 'Code erreur : :code', { code: conversion.error_code }) }}
              </p>
            </div>
          </div>

          <!-- System status (yt-dlp availability) -->
          <div
            v-if="ytDlpAvailable !== null"
            class="pc-system-status"
          >
            <span
              class="pc-status-pill"
              :class="ytDlpAvailable ? 'pc-status-pill--ok' : 'pc-status-pill--ko'"
              role="status"
            >
              <span class="pc-status-dot" />
              {{ ytDlpAvailable ? $t('media-converter.public.system.ytdlp_ok', 'yt-dlp disponible') : $t('media-converter.public.system.ytdlp_ko', 'yt-dlp indisponible') }}
            </span>
          </div>
        </div>
      </div>
    </main>
  </div>
</template>

<style scoped>
.pc-app {
  min-height: 100vh;
  background: #0f172a;
  color: #f8fafc;
  font-family: var(--font-sans, ui-sans-serif, system-ui, sans-serif);
  display: flex;
  flex-direction: column;
}

.sr-only {
  position: absolute;
  width: 1px;
  height: 1px;
  padding: 0;
  margin: -1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  white-space: nowrap;
  border: 0;
}

.pc-main {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 3rem 1rem;
}

.pc-hero {
  max-width: 800px;
  width: 100%;
  text-align: center;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 1.25rem;
}

.pc-badge {
  display: inline-block;
  padding: 4px 12px;
  background: rgba(225, 29, 72, 0.15);
  color: #fb7185;
  border-radius: 9999px;
  font-size: 0.75rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

.pc-title {
  font-size: 2.5rem;
  font-weight: 800;
  color: #ffffff;
  margin: 0;
}

.pc-subtitle {
  font-size: 1.05rem;
  color: #94a3b8;
  margin: 0 0 1rem 0;
}

.pc-card {
  width: 100%;
  background: #1e293b;
  border: 1px solid #334155;
  border-radius: 16px;
  padding: 2rem;
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3);
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.pc-form {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.pc-input-row {
  display: flex;
  gap: 8px;
}

.pc-url-input {
  flex: 1;
  background: #0f172a;
  border: 1px solid #475569;
  border-radius: 8px;
  padding: 12px 16px;
  color: #f8fafc;
  font-size: 0.95rem;
  outline: none;
  transition: border-color 0.2s;
}

.pc-url-input:focus {
  border-color: var(--converter-accent);
}

.pc-select, .pc-select-sm {
  background: #0f172a;
  border: 1px solid #475569;
  border-radius: 8px;
  padding: 0 12px;
  color: #f8fafc;
  font-size: 0.9rem;
  outline: none;
}

.pc-submit-btn {
  background: var(--converter-accent);
  color: white;
  border: none;
  border-radius: 8px;
  padding: 0 28px;
  font-size: 1rem;
  font-weight: 800;
  cursor: pointer;
  transition: opacity 0.2s;
}

.pc-submit-btn:hover {
  opacity: 0.9;
}

.pc-options-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 0.85rem;
  color: #94a3b8;
  flex-wrap: wrap;
  gap: 12px;
}

.pc-quality-group {
  display: flex;
  align-items: center;
  gap: 8px;
}

.pc-checkbox-label {
  display: flex;
  align-items: center;
  gap: 6px;
  cursor: pointer;
}

.pc-alert-error {
  background: rgba(239, 68, 68, 0.15);
  border: 1px solid rgba(239, 68, 68, 0.3);
  color: #fca5a5;
  padding: 12px;
  border-radius: 8px;
  font-size: 0.875rem;
  text-align: left;
}

.pc-result-box {
  background: #0f172a;
  border: 1px solid #334155;
  border-radius: 12px;
  padding: 1.5rem;
  display: flex;
  flex-direction: column;
  gap: 1rem;
  text-align: left;
}

.pc-status-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 0.875rem;
}

.pc-badge-status {
  text-transform: uppercase;
  padding: 2px 8px;
  border-radius: 4px;
  font-size: 0.7rem;
  font-weight: 700;
}

.pc-badge-status.queued, .pc-badge-status.processing {
  background: rgba(234, 179, 8, 0.2);
  color: #fde047;
}

.pc-badge-status.ready, .pc-badge-status.completed {
  background: rgba(34, 197, 94, 0.2);
  color: #86efac;
}

.pc-badge-status.failed, .pc-badge-status.expired {
  background: rgba(239, 68, 68, 0.2);
  color: #fca5a5;
}

.pc-processing-info {
  display: flex;
  align-items: center;
  gap: 12px;
  font-size: 0.9rem;
  color: #cbd5e1;
}

.pc-spinner {
  width: 20px;
  height: 20px;
  border: 2px solid #cbd5e1;
  border-top-color: transparent;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

.pc-ready-info {
  display: flex;
  flex-direction: column;
  gap: 12px;
  align-items: center;
}

.pc-success-msg {
  color: #86efac;
  font-weight: 600;
  margin: 0;
}

.pc-download-btn {
  display: inline-block;
  background: var(--converter-accent, #e11d48);
  color: white;
  padding: 12px 24px;
  border-radius: 8px;
  font-weight: 700;
  text-decoration: none;
  transition: background 0.2s;
}

.pc-download-btn:hover {
  filter: brightness(0.9);
}

.pc-ttl-note {
  font-size: 0.75rem;
  color: #64748b;
}
.pc-media-card {
  display: flex;
  gap: 16px;
  align-items: center;
  text-align: left;
  margin-bottom: 1rem;
}

.pc-media-thumb {
  width: 160px;
  aspect-ratio: 16 / 9;
  object-fit: cover;
  border-radius: 10px;
  background: #0f172a;
  flex-shrink: 0;
}

.pc-media-meta {
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.pc-media-meta p {
  margin: 0;
  overflow-wrap: anywhere;
}

.pc-media-title {
  font-weight: 700;
  color: #f8fafc;
}

.pc-media-artist {
  color: #cbd5e1;
  font-size: 0.9rem;
}

.pc-media-file {
  color: #64748b;
  font-size: 0.8rem;
}

@media (max-width: 520px) {
  .pc-media-card {
    flex-direction: column;
    align-items: stretch;
  }

  .pc-media-thumb {
    width: 100%;
  }
}

.pc-system-status {
  display: flex;
  justify-content: flex-end;
  padding-top: 0.25rem;
  border-top: 1px solid #334155;
}

.pc-status-pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 3px 10px;
  border-radius: 9999px;
  font-size: 0.7rem;
  font-weight: 700;
  border: 1px solid transparent;
}

.pc-status-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: currentColor;
}

.pc-status-pill--ok {
  color: #4ade80;
  background: rgba(34, 197, 94, 0.15);
  border-color: rgba(34, 197, 94, 0.4);
}

.pc-status-pill--ko {
  color: #f87171;
  background: rgba(239, 68, 68, 0.15);
  border-color: rgba(239, 68, 68, 0.4);
}

.pc-progress-wrapper {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.pc-progress-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 0.85rem;
  color: #cbd5e1;
}

.pc-progress-pct {
  font-weight: 700;
  color: #f8fafc;
}

.pc-progress-track {
  height: 6px;
  background: #0f172a;
  border-radius: 9999px;
  overflow: hidden;
}

.pc-progress-fill {
  height: 100%;
  background: var(--converter-accent);
  border-radius: 9999px;
  transition: width 0.6s ease;
}
</style>
