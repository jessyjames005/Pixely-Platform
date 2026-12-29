<script setup lang="ts">
/**
 * Pixely Media Converter Public View
 * Queue up to N links or files (N comes from the API), convert them as one batch,
 * track each conversion, and download files one by one or as a single ZIP.
 */
import { computed, ref, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@core/auth/store/auth.store'
import { useConvertRightsPreference } from '@core/settings/composables/useConvertRightsPreference'
import { translate as t } from '@shared/plugins/i18n'
import { PixelyPublicHeader } from '@design-system'
import { extensionAccents } from '@design-system/tokens/design-tokens'

const router = useRouter()
const authStore = useAuthStore()

const API = '/api/v1/public/media-converter'

// The page stays open to everyone, but converting needs an account: the API
// only answers signed-in users (the availability probe is the one exception).
const signedIn = computed(() => Boolean(authStore.user))

function xsrfToken(): string | null {
  const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/)
  return match ? decodeURIComponent(match[1]) : null
}

// Same-origin request carrying the session cookie and the CSRF header.
function apiFetch(path: string, init: RequestInit = {}): Promise<Response> {
  const headers = new Headers(init.headers)
  headers.set('Accept', 'application/json')
  const token = xsrfToken()
  if (token && !headers.has('X-XSRF-TOKEN')) headers.set('X-XSRF-TOKEN', token)

  return fetch(`${API}${path}`, { ...init, headers, credentials: 'same-origin' })
}

function signInRequiredText(): string {
  return t('media-converter.media-converter.msg.sign_in_required', 'Connectez-vous ou créez un compte pour lancer une conversion.')
}
const FINAL_STATUSES = ['completed', 'failed', 'expired']

interface QueueItem {
  key: string
  label: string
  url?: string
  file?: File
}

interface ResultEntry {
  key: string
  label: string
  conversion: any | null
  error: string | null
  progress: number
  thumbFailed: boolean
}

const ytDlpAvailable = ref<boolean | null>(null)
const maxItems = ref(5)

onMounted(async () => {
  if (!authStore.initialized) {
    await authStore.checkAuth()
  }
  try {
    const res = await fetch(`${API}/status`, { headers: { Accept: 'application/json' } })
    const data = await res.json()
    ytDlpAvailable.value = data.data?.yt_dlp_available ?? false
    maxItems.value = Number(data.data?.max_batch_items) > 0 ? Number(data.data.max_batch_items) : 5
  } catch {
    ytDlpAvailable.value = false
  }
})

// Header search (YouTube keywords)
interface SearchResult {
  id: string
  title: string
  channel: string | null
  duration: number | null
  thumbnail_url: string
  url: string
}

const searchQuery = ref('')
const searchActive = ref(false)
const searchedFor = ref('')
const searchResults = ref<SearchResult[]>([])
const searchLoading = ref(false)
const searchError = ref<string | null>(null)
let searchRequestId = 0

// Form state
const urlInput = ref('')
const queue = ref<QueueItem[]>([])
const selectedFormat = ref('mp3')
const selectedQuality = ref('standard')
const rightsConfirmed = ref(false)
const convertRights = useConvertRightsPreference()
onMounted(async () => {
  if (await convertRights.load()) rightsConfirmed.value = true
})
const fileInput = ref<HTMLInputElement | null>(null)

// Result state
const loading = ref(false)
const errorMessage = ref<string | null>(null)
const entries = ref<ResultEntry[]>([])
const batchId = ref<string | null>(null)
let pollTimer: number | null = null
let progressTimer: number | null = null

const isFull = computed(() => queue.value.length >= maxItems.value)

const convertLabel = computed(() =>
  queue.value.length > 0
    ? t('media-converter.media-converter.public.convert_n', 'Convertir (:count)', { count: queue.value.length })
    : t('media-converter.media-converter.public.convert', 'Convertir'),
)

const completedCount = computed(() => entries.value.filter((e) => e.conversion?.status === 'completed').length)
const allSettled = computed(
  () => entries.value.length > 0 && entries.value.every((e) => !e.conversion || FINAL_STATUSES.includes(e.conversion.status)),
)
const showZip = computed(() => allSettled.value && completedCount.value >= 2)

// Formats and qualities (computed so labels follow the loaded locale)
const formats = computed(() => [
  { label: t('media-converter.media-converter.public.format.mp3', 'MP3 (Audio)'), value: 'mp3' },
  { label: t('media-converter.media-converter.public.format.mp4', 'MP4 (Vidéo)'), value: 'mp4' },
])

const qualities = computed(() => [
  { label: t('media-converter.media-converter.public.quality_option.low', 'Basse (128 kbps / 480p)'), value: 'low' },
  { label: t('media-converter.media-converter.public.quality_option.standard', 'Standard (192 kbps / 720p)'), value: 'standard' },
  { label: t('media-converter.media-converter.public.quality_option.high', 'Haute (320 kbps / 1080p)'), value: 'high' },
])

/** Translated message for an API error code, or null when the code is unknown. */
function errorText(code?: string | null): string | null {
  if (!code) return null
  const text = t(`media-converter.error.${String(code).toLowerCase()}`, '')
  return text !== '' ? text : null
}

/** RFC 4122 v4 id; crypto.randomUUID only exists in secure contexts, so fall back. */
function uuidv4(): string {
  if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
    return crypto.randomUUID()
  }
  const bytes = crypto.getRandomValues(new Uint8Array(16))
  bytes[6] = (bytes[6] & 0x0f) | 0x40
  bytes[8] = (bytes[8] & 0x3f) | 0x80
  const hex = Array.from(bytes, (b) => b.toString(16).padStart(2, '0')).join('')
  return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`
}

function limitMessage(): string {
  return t('media-converter.media-converter.msg.max_items', 'Maximum :max liens ou fichiers par conversion.', { max: maxItems.value })
}

/** Add the typed link(s) to the queue; several pasted links are split on spaces/commas. */
function addUrls(): void {
  errorMessage.value = null
  const candidates = urlInput.value.split(/[\s,]+/).filter(Boolean)
  const rejected: string[] = []

  for (const candidate of candidates) {
    if (!/^https?:\/\/\S+$/i.test(candidate)) {
      rejected.push(candidate)
      continue
    }
    if (queue.value.some((item) => item.url === candidate)) continue
    if (isFull.value) {
      errorMessage.value = limitMessage()
      break
    }
    queue.value.push({ key: uuidv4(), label: candidate, url: candidate })
  }

  urlInput.value = rejected.join(' ')
  if (rejected.length > 0 && errorMessage.value === null) {
    errorMessage.value = t('media-converter.media-converter.msg.url_invalid', 'Lien invalide (http:// ou https:// requis).')
  }
}

function onFilesChange(event: Event): void {
  errorMessage.value = null
  const input = event.target as HTMLInputElement
  for (const file of Array.from(input.files ?? [])) {
    if (isFull.value) {
      errorMessage.value = limitMessage()
      break
    }
    queue.value.push({ key: uuidv4(), label: file.name, file })
  }
  input.value = '' // allow picking the same file again after removing it
}

function isQueued(url: string): boolean {
  return queue.value.some((item) => item.url === url)
}

function formatDuration(seconds: number | null): string {
  if (seconds === null) return ''
  const hours = Math.floor(seconds / 3600)
  const minutes = Math.floor((seconds % 3600) / 60)
  const rest = String(seconds % 60).padStart(2, '0')
  return hours > 0 ? `${hours}:${String(minutes).padStart(2, '0')}:${rest}` : `${minutes}:${rest}`
}

/** Header search: a pasted link is queued directly, any other text searches YouTube. */
async function runSearch(): Promise<void> {
  const term = searchQuery.value.trim()
  if (term === '') {
    closeSearch()
    return
  }

  if (/^https?:\/\/\S+$/i.test(term)) {
    urlInput.value = term
    addUrls()
    searchQuery.value = ''
    closeSearch()
    return
  }
  if (term.length < 2) return

  if (!signedIn.value) {
    searchActive.value = true
    searchedFor.value = term
    searchError.value = signInRequiredText()
    return
  }

  const current = ++searchRequestId
  searchActive.value = true
  searchedFor.value = term
  searchLoading.value = true
  searchError.value = null
  searchResults.value = []

  try {
    const res = await apiFetch(`/search?q=${encodeURIComponent(term)}`)
    const data = await res.json().catch(() => ({}))
    if (current !== searchRequestId) return
    if (res.status === 401) throw new Error(signInRequiredText())
    if (!res.ok) throw new Error(errorText(data.code) ?? t('media-converter.media-converter.msg.request_error', 'Une erreur est survenue lors de la demande de conversion.'))
    searchResults.value = data.data ?? []
  } catch (err: any) {
    if (current === searchRequestId) searchError.value = err.message
  } finally {
    if (current === searchRequestId) searchLoading.value = false
  }
}

function closeSearch(): void {
  searchRequestId++
  searchActive.value = false
  searchResults.value = []
  searchError.value = null
  searchLoading.value = false
}

function addResult(result: SearchResult): void {
  errorMessage.value = null
  if (isQueued(result.url)) return
  if (isFull.value) {
    errorMessage.value = limitMessage()
    return
  }
  queue.value.push({ key: uuidv4(), label: result.title, url: result.url })
}

function removeItem(key: string): void {
  queue.value = queue.value.filter((item) => item.key !== key)
  errorMessage.value = null
}

/**
 * Create one conversion per queued item (sequentially, so large uploads stay
 * within server body limits), all sharing one batch id.
 */
async function submitConversion(): Promise<void> {
  if (!signedIn.value) {
    errorMessage.value = signInRequiredText()
    return
  }

  if (urlInput.value.trim()) addUrls()
  if (queue.value.length === 0) {
    errorMessage.value ??= t('media-converter.media-converter.msg.source_required', 'Veuillez saisir un lien ou choisir un fichier.')
    return
  }

  loading.value = true
  errorMessage.value = null
  stopPolling()
  stopProgress()

  const items = [...queue.value]
  const id = uuidv4()
  batchId.value = id
  entries.value = items.map((item) => ({
    key: item.key,
    label: item.label,
    conversion: null,
    error: null,
    progress: 0,
    thumbFailed: false,
  }))

  try {
    for (const [index, item] of items.entries()) {
      const entry = entries.value[index]
      try {
        const body = new FormData()
        if (item.file) {
          body.append('media_file', item.file)
        } else if (item.url) {
          body.append('source_url', item.url)
        }
        body.append('format', selectedFormat.value)
        body.append('quality', selectedQuality.value)
        body.append('rights_confirmed', rightsConfirmed.value ? '1' : '0')
        body.append('batch_id', id)

        const res = await apiFetch('/conversions', { method: 'POST', body })
        const data = await res.json().catch(() => ({}))

        if (data.data) entry.conversion = data.data
        if (res.status === 401) {
          entry.error = signInRequiredText()
        } else if (!res.ok) {
          const firstError = data.errors ? (Object.values(data.errors).flat()[0] as string | undefined) : undefined
          entry.error = errorText(data.code) ?? firstError ?? data.message ?? t('media-converter.media-converter.msg.conversion_failed', 'La conversion a échoué.')
        } else {
          entry.progress = 15
        }
      } catch {
        entry.error = t('media-converter.media-converter.msg.request_error', 'Une erreur est survenue lors de la demande de conversion.')
      }
    }

    queue.value = []
    urlInput.value = ''

    if (entries.value.some((e) => e.conversion && !FINAL_STATUSES.includes(e.conversion.status))) {
      startProgress()
      startPolling()
    }
  } finally {
    loading.value = false
  }
}

/** Fake progress bars: the API only exposes queued/processing/completed. */
function startProgress(): void {
  stopProgress()
  progressTimer = window.setInterval(() => {
    for (const entry of entries.value) {
      const status = entry.conversion?.status
      if (status === 'completed') {
        entry.progress = 100
      } else if ((status === 'queued' || status === 'processing') && entry.progress < 92) {
        entry.progress = Math.min(92, entry.progress + Math.floor(Math.random() * 10) + 5)
      }
    }
  }, 1500)
}

function stopProgress(): void {
  if (progressTimer) {
    clearInterval(progressTimer)
    progressTimer = null
  }
}

/** One request refreshes every conversion of the batch. */
async function pollBatch(): Promise<void> {
  if (!batchId.value) return
  try {
    const res = await apiFetch(`/batches/${batchId.value}`)
    if (!res.ok) return
    const body = await res.json()
    const list: any[] = body.data?.conversions ?? []

    for (const entry of entries.value) {
      const fresh = list.find((c) => c.id === entry.conversion?.id)
      if (!fresh) continue
      entry.conversion = fresh
      if (fresh.status === 'completed') entry.progress = 100
    }

    if (allSettled.value) {
      stopPolling()
      stopProgress()
    }
  } catch {
    // Network hiccup during poll; keep trying.
  }
}

function startPolling(): void {
  stopPolling()
  void pollBatch()
  pollTimer = window.setInterval(pollBatch, 2000)
}

function stopPolling(): void {
  if (pollTimer) {
    clearInterval(pollTimer)
    pollTimer = null
  }
}

onUnmounted(() => {
  stopPolling()
  stopProgress()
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
      v-model:search-query="searchQuery"
      home-to="/pixely-converter"
      extension-name="Converter"
      :extension-accent="extensionAccents.light.mediaConverter?.primary ?? '#e11d48'"
      :search-placeholder="$t('media-converter.media-converter.public.search_placeholder', 'Rechercher une vidéo YouTube...')"
      :is-authenticated="signedIn"
      :user-name="authStore.user?.name"
      :user-email="authStore.user?.email"
      @search="runSearch"
      @login="router.push('/login')"
      @register="router.push('/register')"
      @logout="authStore.logout(); router.push('/pixely-converter')"
      @profile="router.push('/account/profile')"
    />

    <main class="pc-main">
      <div class="pc-hero">
        <div class="pc-badge">
          {{ $t('media-converter.media-converter.public.badge', 'Rapide, sécurisé et sans publicité') }}
        </div>
        <h2 class="pc-title">
          {{ $t('media-converter.media-converter.public.title', 'Convertisseur Multimédia Pixely') }}
        </h2>
        <p class="pc-subtitle">
          {{ $t('media-converter.media-converter.public.subtitle', 'Convertissez et téléchargez vos vidéos et musiques préférées en MP3 ou MP4 instantanément.') }}
        </p>

        <!-- Converter Form Card (Notube-inspired layout) -->
        <div class="pc-card">
          <!-- YouTube search results from the header search box -->
          <section
            v-if="searchActive"
            class="pc-search-panel"
            aria-live="polite"
          >
            <div class="pc-search-header">
              <span class="pc-status-title">{{ $t('media-converter.media-converter.public.search_title', 'Résultats pour « :query »', { query: searchedFor }) }}</span>
              <button
                type="button"
                class="pc-queue-remove"
                :aria-label="$t('media-converter.media-converter.public.search_close', 'Fermer les résultats')"
                @click="closeSearch"
              >
                ✕
              </button>
            </div>

            <p
              v-if="searchLoading"
              class="pc-search-state"
            >
              {{ $t('media-converter.media-converter.public.search_loading', 'Recherche en cours...') }}
            </p>
            <p
              v-else-if="searchError"
              class="pc-search-state"
              role="alert"
            >
              {{ searchError }}
            </p>
            <p
              v-else-if="searchResults.length === 0"
              class="pc-search-state"
            >
              {{ $t('media-converter.media-converter.public.search_empty', 'Aucun résultat pour cette recherche.') }}
            </p>
            <ul
              v-else
              class="pc-search-list"
            >
              <li
                v-for="result in searchResults"
                :key="result.id"
                class="pc-search-item"
              >
                <img
                  :src="result.thumbnail_url"
                  :alt="result.title"
                  class="pc-search-thumb"
                  referrerpolicy="no-referrer"
                  loading="lazy"
                >
                <div class="pc-search-meta">
                  <p class="pc-media-title">
                    {{ result.title }}
                  </p>
                  <p class="pc-media-artist">
                    {{ [result.channel, formatDuration(result.duration)].filter(Boolean).join(' · ') }}
                  </p>
                </div>
                <button
                  type="button"
                  class="pc-submit-btn pc-search-add"
                  :disabled="isFull || isQueued(result.url)"
                  @click="addResult(result)"
                >
                  {{ isQueued(result.url) ? $t('media-converter.media-converter.public.search_added', 'Ajouté') : $t('media-converter.media-converter.public.search_add', 'Ajouter') }}
                </button>
              </li>
            </ul>
          </section>

          <form
            class="pc-form"
            @submit.prevent="submitConversion"
          >
            <div class="pc-input-row">
              <input
                v-model="urlInput"
                type="text"
                class="pc-url-input"
                :disabled="isFull"
                :placeholder="$t('media-converter.media-converter.public.url_placeholder', 'Collez un lien YouTube / Dailymotion / Vimeo...')"
                @keydown.enter.prevent="addUrls"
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
                type="button"
                class="pc-submit-btn"
                :disabled="isFull || !urlInput.trim()"
                @click="addUrls"
              >
                {{ $t('media-converter.media-converter.public.add', 'Ajouter') }}
              </button>
            </div>

            <div class="pc-options-row">
              <label class="pc-label">
                {{ $t('media-converter.media-converter.public.or_file', 'ou des fichiers :') }}
                <input
                  ref="fileInput"
                  type="file"
                  multiple
                  accept="video/*,audio/*"
                  :disabled="isFull"
                  @change="onFilesChange"
                >
              </label>

              <span
                class="pc-counter"
                :class="{ 'pc-counter--full': isFull }"
                role="status"
              >
                {{ $t('media-converter.media-converter.public.limit_hint', 'Jusqu’à :max liens ou fichiers', { max: maxItems }) }}
                ·
                <strong>{{ $t('media-converter.media-converter.public.counter', ':count/:max', { count: queue.length, max: maxItems }) }}</strong>
              </span>
            </div>

            <ul
              v-if="queue.length > 0"
              class="pc-queue"
            >
              <li
                v-for="item in queue"
                :key="item.key"
                class="pc-queue-item"
              >
                <span
                  class="pc-queue-icon"
                  aria-hidden="true"
                >{{ item.file ? '🎵' : '🔗' }}</span>
                <span
                  class="pc-queue-label"
                  :title="item.label"
                >{{ item.label }}</span>
                <button
                  type="button"
                  class="pc-queue-remove"
                  :aria-label="$t('media-converter.media-converter.public.remove', 'Retirer')"
                  @click="removeItem(item.key)"
                >
                  ✕
                </button>
              </li>
            </ul>

            <div class="pc-options-row">
              <div class="pc-quality-group">
                <label class="pc-label">{{ $t('media-converter.media-converter.public.quality', 'Qualité :') }}</label>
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
                <span>{{ $t('media-converter.media-converter.public.rights', 'Je certifie détenir les droits d’utilisation / accord de la source') }}</span>
              </label>
            </div>

            <button
              type="submit"
              class="pc-submit-btn pc-convert-btn"
              :disabled="!signedIn || loading || (queue.length === 0 && !urlInput.trim())"
              :title="!signedIn ? signInRequiredText() : undefined"
            >
              {{ loading ? $t('media-converter.media-converter.public.submitting', 'Patientez...') : convertLabel }}
            </button>
          </form>

          <!-- Error Alert -->
          <div
            v-if="errorMessage"
            class="pc-alert pc-alert-error"
            role="alert"
          >
            {{ errorMessage }}
          </div>

          <!-- One result card per converted item -->
          <div
            v-if="entries.length > 0"
            class="pc-results"
          >
            <div
              v-for="entry in entries"
              :key="entry.key"
              class="pc-result-box"
            >
              <!-- Media identity: thumbnail, title, artist and final file name -->
              <div class="pc-media-card">
                <img
                  v-if="entry.conversion?.thumbnail_url && !entry.thumbFailed"
                  :src="entry.conversion.thumbnail_url"
                  :alt="entry.conversion.title ?? ''"
                  class="pc-media-thumb"
                  referrerpolicy="no-referrer"
                  loading="lazy"
                  @error="entry.thumbFailed = true"
                >
                <div class="pc-media-meta">
                  <p class="pc-media-title">
                    {{ entry.conversion?.title ?? entry.label }}
                  </p>
                  <p
                    v-if="entry.conversion?.artist"
                    class="pc-media-artist"
                  >
                    {{ entry.conversion.artist }}
                  </p>
                  <p
                    v-if="entry.conversion?.filename"
                    class="pc-media-file"
                  >
                    {{ entry.conversion.filename }}
                  </p>
                </div>
              </div>

              <!-- Creation failed (invalid link, limit reached, ...) -->
              <div
                v-if="!entry.conversion"
                class="pc-error-info"
              >
                <p>{{ entry.error }}</p>
              </div>

              <template v-else>
                <div class="pc-status-header">
                  <span class="pc-status-title">{{ $t('media-converter.media-converter.public.status_title', 'État de la conversion :') }}</span>
                  <span
                    class="pc-badge-status"
                    :class="entry.conversion.status"
                  >
                    {{ $t(`media-converter.public.status.${entry.conversion.status}`, entry.conversion.status) }}
                  </span>
                </div>

                <div
                  v-if="entry.conversion.status === 'processing' || entry.conversion.status === 'queued'"
                  class="pc-processing-info"
                >
                  <div class="pc-spinner" />
                  <div class="pc-progress-wrapper">
                    <div class="pc-progress-header">
                      <span>{{ $t('media-converter.media-converter.public.processing', 'Conversion en cours... Veuillez patienter.') }}</span>
                      <span class="pc-progress-pct">{{ entry.progress }}%</span>
                    </div>
                    <div class="pc-progress-track">
                      <div
                        class="pc-progress-fill"
                        :style="{ width: `${entry.progress}%` }"
                      />
                    </div>
                  </div>
                </div>

                <div
                  v-else-if="entry.conversion.status === 'completed'"
                  class="pc-ready-info"
                >
                  <p class="pc-success-msg">
                    {{ $t('media-converter.media-converter.public.ready', 'Votre fichier converti est prêt !') }}
                  </p>
                  <a
                    :href="`${API}/conversions/${entry.conversion.id}/download`"
                    class="pc-download-btn"
                    :download="entry.conversion.filename ?? ''"
                  >
                    📥 {{ $t('media-converter.media-converter.public.download', 'Télécharger le fichier (:format)', { format: entry.conversion.format.toUpperCase() }) }}
                  </a>
                  <span class="pc-ttl-note">{{ $t('media-converter.media-converter.public.ttl_note', 'Disponible pendant encore quelques minutes.') }}</span>
                </div>

                <div
                  v-else
                  class="pc-error-info"
                >
                  <p>{{ errorText(entry.conversion.error_code) ?? $t('media-converter.media-converter.public.failed', 'Échec de la conversion ou fichier expiré.') }}</p>
                  <p
                    v-if="entry.conversion.error_code"
                    class="pc-error-code"
                  >
                    {{ $t('media-converter.media-converter.public.error_code', 'Code erreur : :code', { code: entry.conversion.error_code }) }}
                  </p>
                </div>
              </template>
            </div>

            <!-- Several finished files: one ZIP -->
            <div
              v-if="showZip"
              class="pc-zip-bar"
            >
              <a
                :href="`${API}/batches/${batchId}/download`"
                class="pc-download-btn"
                download
              >
                🗜️ {{ $t('media-converter.media-converter.public.download_zip', 'Tout télécharger (ZIP · :count fichiers)', { count: completedCount }) }}
              </a>
              <span class="pc-ttl-note">{{ $t('media-converter.media-converter.public.ttl_note', 'Disponible pendant encore quelques minutes.') }}</span>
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
              {{ ytDlpAvailable ? $t('media-converter.media-converter.public.system.ytdlp_ok', 'yt-dlp disponible') : $t('media-converter.media-converter.public.system.ytdlp_ko', 'yt-dlp indisponible') }}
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

.pc-signin-notice {
  margin: 0 auto 1rem;
  max-width: 720px;
  padding: 0.75rem 1rem;
  border-radius: 8px;
  background: rgba(225, 29, 72, 0.08);
  color: #9f1239;
  font-size: 0.9rem;
  text-align: center;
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

.pc-search-panel {
  background: #0f172a;
  border: 1px solid #334155;
  border-radius: 12px;
  padding: 1rem;
  margin-bottom: 1rem;
  text-align: left;
}

.pc-search-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 0.75rem;
}

.pc-search-state {
  margin: 0;
  color: #94a3b8;
  font-size: 0.9rem;
}

.pc-search-list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.pc-search-item {
  display: flex;
  align-items: center;
  gap: 12px;
}

.pc-search-thumb {
  width: 96px;
  aspect-ratio: 16 / 9;
  object-fit: cover;
  border-radius: 8px;
  background: #1e293b;
  flex-shrink: 0;
}

.pc-search-meta {
  flex: 1;
  min-width: 0;
}

.pc-search-meta p {
  margin: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.pc-search-add {
  padding: 8px 16px;
  font-size: 0.85rem;
}

.pc-counter {
  color: #94a3b8;
  font-size: 0.8rem;
}

.pc-counter strong {
  color: #f8fafc;
}

.pc-counter--full strong {
  color: var(--converter-accent);
}

.pc-queue {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.pc-queue-item {
  display: flex;
  align-items: center;
  gap: 10px;
  background: #0f172a;
  border: 1px solid #334155;
  border-radius: 8px;
  padding: 8px 12px;
  text-align: left;
}

.pc-queue-label {
  flex: 1;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  color: #e2e8f0;
  font-size: 0.85rem;
}

.pc-queue-remove {
  background: transparent;
  border: none;
  color: #94a3b8;
  cursor: pointer;
  font-size: 0.9rem;
}

.pc-queue-remove:hover {
  color: var(--converter-accent);
}

.pc-convert-btn {
  width: 100%;
  padding: 14px 28px;
}

.pc-submit-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.pc-results {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.pc-zip-bar {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  padding-top: 0.5rem;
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
