// Converts a Music video to MP3/MP4 through the Media Converter extension.
// The feature is only offered when that extension is enabled (its public API
// answers the status probe) and ready (yt-dlp and ffmpeg are installed).
import { reactive, ref } from 'vue'
import { apiClient, ApiClientError } from '@shared/services/apiClient'

export type ConversionFormat = 'mp3' | 'mp4'
export type ConversionJobStatus = 'queued' | 'processing' | 'completed' | 'failed'

export interface ConversionJob {
  status: ConversionJobStatus
  format: ConversionFormat
  // Real progress reported by the server (0-100); null when it is not known.
  progress: number | null
  phase: string | null
}

// What the conversion tray shows for one conversion (running, just finished or failed).
export interface ConversionTrayItem {
  key: string
  title: string
  format: ConversionFormat
  status: ConversionJobStatus
  progress: number | null
  phase: string | null
  issue: ConversionIssue | null
}

// Message codes the UI maps to translated texts.
export type ConversionIssue = 'rate_limited' | 'source_refused' | 'unavailable' | 'timeout' | 'failed'

export interface ConvertibleTrack {
  id: number | string
  title?: string
  source_type: string
  youtube_video_id?: string | null
}

interface ConversionPayload {
  data: {
    id: string
    status: string
    progress?: number | null
    phase?: string | null
    download_url: string | null
  }
}

interface StatusPayload {
  data: { yt_dlp_available: boolean; ffmpeg_available: boolean }
}

const PROBE_PATH = '/public/media-converter/status'
const CONVERSIONS_PATH = '/public/media-converter/conversions'
const POLL_INTERVAL_MS = 1500
const DONE_VISIBLE_MS = 4000 // a finished conversion stays visible briefly, then leaves the tray
const FAILED_VISIBLE_MS = 12000
const MAX_POLLS = 150 // 5 minutes

// null = not probed yet. Shared by every consumer of the composable.
const available = ref<boolean | null>(null)
let probing: Promise<void> | null = null
const jobs = reactive<Record<string, ConversionJob>>({})
const tray = ref<ConversionTrayItem[]>([])

function upsertTray(item: ConversionTrayItem): void {
  const index = tray.value.findIndex((entry) => entry.key === item.key)
  if (index === -1) tray.value = [...tray.value, item]
  else tray.value = tray.value.map((entry, i) => (i === index ? item : entry))
}

function dismiss(key: string): void {
  tray.value = tray.value.filter((entry) => entry.key !== key)
}

function normalizeProgress(value: number | null | undefined): number | null {
  return typeof value === 'number' && Number.isFinite(value) ? Math.min(Math.max(Math.round(value), 0), 100) : null
}

// Only YouTube videos can be converted: they are what the Music site plays.
export function sourceUrlFor(track: ConvertibleTrack): string | null {
  if (track.source_type !== 'youtube' || !track.youtube_video_id) return null
  return `https://www.youtube.com/watch?v=${encodeURIComponent(track.youtube_video_id)}`
}

function issueFor(error: unknown): ConversionIssue {
  if (error instanceof ApiClientError) {
    if (error.status === 429) return 'rate_limited'
    if (error.status === 422) return 'source_refused'
    if (error.status === 503 || error.status === 404) return 'unavailable'
  }
  return 'failed'
}

export class ConversionError extends Error {
  public readonly issue: ConversionIssue

  constructor(issue: ConversionIssue) {
    super(issue)
    this.issue = issue
  }
}

function triggerDownload(url: string, filename: string): void {
  const link = document.createElement('a')
  link.href = url
  link.download = filename
  link.rel = 'noopener'
  document.body.appendChild(link)
  link.click()
  link.remove()
}

const wait = (ms: number): Promise<void> => new Promise((resolve) => setTimeout(resolve, ms))

export function useMediaConversion() {
  // Asks the Media Converter API whether it is there and usable. When the
  // extension is disabled its routes do not exist, so the probe fails -> false.
  function probe(): Promise<void> {
    if (available.value !== null) return Promise.resolve()
    probing ??= apiClient
      .get<StatusPayload>(PROBE_PATH)
      .then((response) => {
        available.value = response.data.yt_dlp_available && response.data.ffmpeg_available
      })
      .catch(() => {
        available.value = false
      })
      .finally(() => {
        probing = null
      })
    return probing
  }

  function isBusy(track: ConvertibleTrack): boolean {
    const job = jobs[String(track.id)]
    return job !== undefined && (job.status === 'queued' || job.status === 'processing')
  }

  // Creates the conversion, follows its real progress and starts the download.
  // The caller is responsible for having collected the user's rights confirmation.
  async function convert(track: ConvertibleTrack, format: ConversionFormat): Promise<void> {
    const sourceUrl = sourceUrlFor(track)
    if (sourceUrl === null) throw new ConversionError('source_refused')

    const key = String(track.id)
    if (isBusy(track)) return

    const title = track.title ?? key
    const show = (status: ConversionJobStatus, progress: number | null, phase: string | null, issue: ConversionIssue | null = null): void => {
      jobs[key] = { status, format, progress, phase }
      upsertTray({ key, title, format, status, progress, phase, issue })
    }

    show('queued', 0, 'queued')

    try {
      const created = await apiClient.post<ConversionPayload>(CONVERSIONS_PATH, {
        source_url: sourceUrl,
        format,
        quality: 'standard',
        rights_confirmed: true,
      })

      let current = created.data
      for (let attempt = 0; attempt < MAX_POLLS && current.status !== 'completed'; attempt += 1) {
        if (current.status === 'failed' || current.status === 'expired') throw new ConversionError('failed')
        show(current.status === 'queued' ? 'queued' : 'processing', normalizeProgress(current.progress), current.phase ?? null)
        await wait(POLL_INTERVAL_MS)
        current = (await apiClient.get<ConversionPayload>(`${CONVERSIONS_PATH}/${created.data.id}`)).data
      }

      if (current.status !== 'completed' || !current.download_url) throw new ConversionError('timeout')

      show('completed', 100, 'done')
      setTimeout(() => dismiss(key), DONE_VISIBLE_MS)
      triggerDownload(current.download_url, `${created.data.id}.${format}`)
    } catch (error) {
      const issue = error instanceof ConversionError ? error.issue : issueFor(error)
      show('failed', null, null, issue)
      setTimeout(() => dismiss(key), FAILED_VISIBLE_MS)
      throw error instanceof ConversionError ? error : new ConversionError(issue)
    }
  }

  return { available, jobs, tray, probe, isBusy, convert, dismiss }
}
