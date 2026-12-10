<script setup lang="ts">
/**
 * Pixely Media Converter Public View (Inspired by notube.lol interface design)
 * Allows users to input a media URL or search keywords, select format (MP3/MP4),
 * confirm rights, trigger conversion, track real-time progress, and download the converted file.
 */
import { ref, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@core/auth/store/auth.store'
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
const selectedQuality = ref('hd')
const rightsConfirmed = ref(true)

// Conversion status state
const loading = ref(false)
const errorMessage = ref<string | null>(null)
const conversion = ref<any>(null)
const conversionProgress = ref(0)
let pollTimer: number | null = null
let progressTimer: number | null = null

function startProgressSimulation() {
  conversionProgress.value = 15
  if (progressTimer) clearInterval(progressTimer)
  progressTimer = window.setInterval(() => {
    if (conversionProgress.value < 92) {
      conversionProgress.value += Math.floor(Math.random() * 10) + 5
      if (conversionProgress.value > 92) conversionProgress.value = 92
    }
  }, 400)
}

function stopProgressSimulation() {
  if (progressTimer) {
    clearInterval(progressTimer)
    progressTimer = null
  }
}

// Formats available
const formats = [
  { label: 'MP3 (Audio)', value: 'mp3' },
  { label: 'MP4 (Video)', value: 'mp4' },
  { label: 'MP3 HD (High Quality)', value: 'mp3-hd' },
]

const qualities = [
  { label: 'Standard', value: 'standard' },
  { label: 'HD / High Quality', value: 'hd' },
]

/**
 * Start conversion request.
 */
async function submitConversion(): void {
  if (!sourceUrl.value.trim()) {
    errorMessage.value = 'Veuillez saisir une URL de média valide.'
    return
  }

  loading.value = true
  errorMessage.value = null
  conversion.value = null
  stopPolling()

  try {
    const res = await fetch('/api/v1/public/media-converter/conversions', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
      },
      body: JSON.stringify({
        source_url: sourceUrl.value,
        format: selectedFormat.value,
        quality: selectedQuality.value,
        rights_confirmed: rightsConfirmed.value,
      }),
    })

    const data = await res.json()

    if (!res.ok) {
      throw new Error(data.message || 'La conversion a échoué.')
    }

    conversion.value = data.data ?? data
    if (['ready', 'completed'].includes(conversion.value.status)) {
      conversionProgress.value = 100
    } else {
      startProgressSimulation()
      startPolling(conversion.value.uuid)
    }
  } catch (err: any) {
    errorMessage.value = err.message || 'Une erreur est survenue lors de la demande de conversion.'
  } finally {
    loading.value = false
  }
}

/**
 * Poll conversion status until ready, completed, failed, or expired.
 */
function startPolling(uuid: string): void {
  pollTimer = window.setInterval(async () => {
    try {
      const res = await fetch(`/api/v1/public/media-converter/conversions/${uuid}`, {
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
  }, 1000)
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
      search-placeholder="Rechercher..."
      :is-authenticated="Boolean(authStore.user)"
      :user-name="authStore.user?.name"
      :user-email="authStore.user?.email"
      @login="router.push({ name: 'converter.login' })"
      @register="router.push({ name: 'converter.register' })"
      @logout="authStore.logout(); router.push('/pixely-converter')"
      @profile="router.push('/account/profile')"
    />

    <main class="pc-main">
      <div class="pc-hero">
        <div class="pc-badge d-flex align-center ga-2 flex-wrap">
          <span>Rapide, sécurisé et sans publicité</span>
          <v-chip
            v-if="ytDlpAvailable !== null"
            size="x-small"
            :color="ytDlpAvailable ? 'success' : 'warning'"
            variant="tonal"
          >
            {{ ytDlpAvailable ? 'yt-dlp disponible' : 'Mode démo (yt-dlp absent)' }}
          </v-chip>
        </div>
        <h2 class="pc-title">Convertisseur Multimédia Pixely</h2>
        <p class="pc-subtitle">
          Convertissez et téléchargez vos vidéos et musiques préférées en MP3 ou MP4 instantanément.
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
                placeholder="Insérez le lien de la vidéo ou recherchez des mots-clés..."
                required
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
                {{ loading ? 'Patientez...' : 'OK' }}
              </button>
            </div>

            <div class="pc-options-row">
              <div class="pc-quality-group">
                <label class="pc-label">Qualité :</label>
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
                <span>Je certifie détenir les droits d'utilisation / accord de la source</span>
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
            <div class="pc-status-header">
              <span class="pc-status-title">État de la conversion :</span>
              <span
                class="pc-badge-status"
                :class="conversion.status"
              >
                {{ conversion.status.toUpperCase() }}
              </span>
            </div>

            <div
              v-if="['processing', 'queued'].includes(conversion.status)"
              class="pc-processing-info"
            >
              <div class="pc-spinner" />
              <div class="pc-progress-wrapper">
                <div class="pc-progress-header">
                  <span>Traitement en cours par FFmpeg... Veuillez patienter.</span>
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
              v-else-if="['ready', 'completed'].includes(conversion.status)"
              class="pc-ready-info"
            >
              <p class="pc-success-msg">Votre fichier converti est prêt !</p>
              <a
                :href="conversion.download_url ?? `/api/v1/public/media-converter/conversions/${conversion.uuid}/download`"
                class="pc-download-btn"
                download
              >
                📥 Télécharger le fichier ({{ conversion.format.toUpperCase() }})
              </a>
              <span class="pc-ttl-note">Disponible pendant encore quelques minutes.</span>
            </div>

            <div
              v-else-if="conversion.status === 'failed' || conversion.status === 'expired'"
              class="pc-error-info"
            >
              <p>Échec de la conversion ou fichier expiré. Code erreur : {{ conversion.error_code ?? 'INCONNU' }}</p>
            </div>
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
  padding: 2px 8px;
  border-radius: 4px;
  font-size: 0.7rem;
  font-weight: 700;
}

.pc-badge-status.queued, .pc-badge-status.processing {
  background: rgba(234, 179, 8, 0.2);
  color: #fde047;
}

.pc-badge-status.ready {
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
  background: #22c55e;
  color: white;
  padding: 12px 24px;
  border-radius: 8px;
  font-weight: 700;
  text-decoration: none;
  transition: background 0.2s;
}

.pc-download-btn:hover {
  background: #16a34a;
}

.pc-ttl-note {
  font-size: 0.75rem;
  color: #64748b;
}
</style>
