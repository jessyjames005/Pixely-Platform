// Unit tests for the Music -> Media Converter composable
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { apiClient, ApiClientError } from '@shared/services/apiClient'

vi.mock('@shared/services/apiClient', async (importOriginal) => {
  const actual = await importOriginal<typeof import('@shared/services/apiClient')>()
  return { ...actual, apiClient: { get: vi.fn(), post: vi.fn() } }
})

const get = vi.mocked(apiClient.get)
const post = vi.mocked(apiClient.post)

const track = { id: 7, source_type: 'youtube', youtube_video_id: 'abc123' }

async function freshComposable() {
  vi.resetModules()
  const module = await import('./useMediaConversion')
  return module
}

describe('sourceUrlFor', () => {
  it('builds a watch URL for YouTube tracks only', async () => {
    const { sourceUrlFor } = await freshComposable()
    expect(sourceUrlFor(track)).toBe('https://www.youtube.com/watch?v=abc123')
    expect(sourceUrlFor({ id: 1, source_type: 'local' })).toBeNull()
    expect(sourceUrlFor({ id: 2, source_type: 'youtube', youtube_video_id: null })).toBeNull()
  })
})

describe('probe', () => {
  beforeEach(() => {
    get.mockReset()
    post.mockReset()
  })

  it('is available only when yt-dlp and ffmpeg are installed', async () => {
    get.mockResolvedValue({ data: { yt_dlp_available: true, ffmpeg_available: true } })
    const { useMediaConversion } = await freshComposable()
    const conversion = useMediaConversion()

    await conversion.probe()

    expect(conversion.available.value).toBe(true)
    expect(get).toHaveBeenCalledWith('/public/media-converter/status')
  })

  it('is unavailable when a binary is missing', async () => {
    get.mockResolvedValue({ data: { yt_dlp_available: false, ffmpeg_available: true } })
    const { useMediaConversion } = await freshComposable()
    const conversion = useMediaConversion()

    await conversion.probe()

    expect(conversion.available.value).toBe(false)
  })

  it('is unavailable when the extension is disabled (404) and probes once', async () => {
    get.mockRejectedValue(new ApiClientError(404, 'UNKNOWN_ERROR', 'Not found'))
    const { useMediaConversion } = await freshComposable()
    const conversion = useMediaConversion()

    await conversion.probe()
    await conversion.probe()

    expect(conversion.available.value).toBe(false)
    expect(get).toHaveBeenCalledTimes(1)
  })
})

describe('convert', () => {
  beforeEach(() => {
    get.mockReset()
    post.mockReset()
    vi.useFakeTimers()
  })

  it('creates the conversion, polls until completed and triggers the download', async () => {
    post.mockResolvedValue({ data: { id: 'uuid-1', status: 'queued', download_url: null } })
    get
      .mockResolvedValueOnce({ data: { id: 'uuid-1', status: 'processing', download_url: null } })
      .mockResolvedValueOnce({ data: { id: 'uuid-1', status: 'completed', download_url: 'https://x.test/dl' } })
    const click = vi.spyOn(HTMLAnchorElement.prototype, 'click').mockImplementation(() => {})
    const { useMediaConversion } = await freshComposable()
    const conversion = useMediaConversion()

    const done = conversion.convert(track, 'mp3')
    await vi.advanceTimersByTimeAsync(5000)
    await done

    expect(post).toHaveBeenCalledWith('/public/media-converter/conversions', {
      source_url: 'https://www.youtube.com/watch?v=abc123',
      format: 'mp3',
      quality: 'standard',
      rights_confirmed: true,
    })
    expect(click).toHaveBeenCalledTimes(1)
    expect(conversion.jobs['7'].status).toBe('completed')
    click.mockRestore()
  })

  it('maps API failures to an issue code and marks the job failed', async () => {
    post.mockRejectedValue(new ApiClientError(429, 'UNKNOWN_ERROR', 'Too many'))
    const { useMediaConversion } = await freshComposable()
    const conversion = useMediaConversion()

    await expect(conversion.convert(track, 'mp4')).rejects.toMatchObject({ issue: 'rate_limited' })
    expect(conversion.jobs['7'].status).toBe('failed')
  })

  it('refuses tracks that are not YouTube videos', async () => {
    const { useMediaConversion } = await freshComposable()

    await expect(useMediaConversion().convert({ id: 1, source_type: 'local' }, 'mp3')).rejects.toMatchObject({
      issue: 'source_refused',
    })
    expect(post).not.toHaveBeenCalled()
  })

  it('does not start a second conversion for a busy track', async () => {
    post.mockResolvedValue({ data: { id: 'u', status: 'processing', download_url: null } })
    get.mockResolvedValue({ data: { id: 'u', status: 'processing', download_url: null } })
    const { useMediaConversion } = await freshComposable()
    const conversion = useMediaConversion()

    void conversion.convert(track, 'mp3').catch(() => {})
    await vi.advanceTimersByTimeAsync(100)
    await conversion.convert(track, 'mp4')

    expect(post).toHaveBeenCalledTimes(1)
    expect(conversion.isBusy(track)).toBe(true)
  })
})

describe('conversion progress and tray', () => {
  const payload = (status: string, progress: number | null, phase: string | null, downloadUrl: string | null = null) => ({
    data: { id: 'u-1', status, progress, phase, download_url: downloadUrl },
  })

  beforeEach(() => {
    get.mockReset()
    post.mockReset()
    vi.useFakeTimers()
  })

  it('follows the real progress reported by the server and clears the tray after success', async () => {
    post.mockResolvedValue(payload('queued', 0, 'queued'))
    get
      .mockResolvedValueOnce(payload('processing', 34, 'download'))
      .mockResolvedValueOnce(payload('processing', 82.6, 'convert'))
      .mockResolvedValueOnce(payload('completed', 100, 'done', 'https://x.test/dl'))
    const click = vi.spyOn(HTMLAnchorElement.prototype, 'click').mockImplementation(() => {})
    const { useMediaConversion } = await freshComposable()
    const conversion = useMediaConversion()

    const done = conversion.convert({ ...track, title: 'Levitating' }, 'mp3')
    await vi.advanceTimersByTimeAsync(1)
    expect(conversion.tray.value).toMatchObject([{ key: '7', title: 'Levitating', format: 'mp3', status: 'queued', progress: 0 }])

    await vi.advanceTimersByTimeAsync(1500)
    expect(conversion.tray.value[0]).toMatchObject({ status: 'processing', progress: 34, phase: 'download' })

    await vi.advanceTimersByTimeAsync(1500)
    expect(conversion.tray.value[0]).toMatchObject({ progress: 83, phase: 'convert' })

    await vi.advanceTimersByTimeAsync(1500)
    await done
    expect(conversion.tray.value[0]).toMatchObject({ status: 'completed', progress: 100 })
    expect(click).toHaveBeenCalledTimes(1)

    await vi.advanceTimersByTimeAsync(4000)
    expect(conversion.tray.value).toEqual([])
    click.mockRestore()
  })

  it('keeps a failed conversion in the tray until dismissed or timed out', async () => {
    post.mockRejectedValue(new ApiClientError(429, 'UNKNOWN_ERROR', 'Too many'))
    const { useMediaConversion } = await freshComposable()
    const conversion = useMediaConversion()

    await expect(conversion.convert(track, 'mp4')).rejects.toMatchObject({ issue: 'rate_limited' })
    expect(conversion.tray.value[0]).toMatchObject({ status: 'failed', issue: 'rate_limited', progress: null })

    conversion.dismiss('7')
    expect(conversion.tray.value).toEqual([])
  })

  it('removes a failed conversion on its own after a while', async () => {
    post.mockRejectedValue(new Error('network'))
    const { useMediaConversion } = await freshComposable()
    const conversion = useMediaConversion()

    await expect(conversion.convert(track, 'mp3')).rejects.toMatchObject({ issue: 'failed' })
    await vi.advanceTimersByTimeAsync(12000)

    expect(conversion.tray.value).toEqual([])
  })

  it('shows an unknown progress as null and clamps odd values', async () => {
    post.mockResolvedValue(payload('processing', null, null))
    get
      .mockResolvedValueOnce(payload('processing', 140, 'convert'))
      .mockResolvedValueOnce(payload('failed', null, null))
    const { useMediaConversion } = await freshComposable()
    const conversion = useMediaConversion()

    const done = conversion.convert(track, 'mp3').catch(() => {})
    await vi.advanceTimersByTimeAsync(1)
    expect(conversion.tray.value[0].progress).toBeNull()

    await vi.advanceTimersByTimeAsync(1500)
    expect(conversion.tray.value[0].progress).toBe(100)

    await vi.advanceTimersByTimeAsync(1500)
    await done
  })
})
