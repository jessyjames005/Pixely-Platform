import { test, expect, type Page } from '@playwright/test'
import { MusicPublicPage } from './poms/MusicPublicPage.pom'

// The home page is built from YouTube-backed endpoints (dynamic playlist
// sections and the default playlist). Their content depends on the network
// and on the upstream service, so these tests serve deterministic fixtures
// instead of asserting on whatever YouTube returns on the day.
const DECADE_PLAYLISTS = ['2020s', '2010s', '2000s', '1990s'].map((title, index) => ({
  id: `decade-${index}`,
  title: `Hits ${title}`,
  subtitle: 'YouTube Music',
  description: '',
  image: '',
  playlistId: `PL-decade-${index}`,
}))

// No `youtube_video_id`: selecting the first track must not load the external
// YouTube IFrame player during the test.
const TOP_CHARTS = [1, 2, 3].map((index) => ({
  id: `video-${index}`,
  title: `Fixture track ${index}`,
  artist: { name: 'Fixture artist' },
  artwork_url: null,
  source_type: 'external',
  youtube_video_id: null,
  duration_ms: 180_000,
}))

async function mockMusicCatalogue(page: Page): Promise<void> {
  const json = (body: unknown) => ({ status: 200, contentType: 'application/json', body: JSON.stringify(body) })

  await page.route(/\/api\/v1\/public\/music\/tracks/, (route) => route.fulfill(json({ data: [] })))
  await page.route(/\/api\/v1\/public\/music\/playlist-videos/, (route) => route.fulfill(json({ data: TOP_CHARTS })))
  await page.route(/\/api\/v1\/public\/music\/playlists/, (route) => route.fulfill(json({
    data: [{ id: 'decades', title: 'Par décennie', playlists: DECADE_PLAYLISTS }],
  })))
  await page.route(/\/api\/v1\/public\/lyrics\/available/, (route) => route.fulfill(json({ available: false })))
}

test.describe('Pixely Music public page', () => {
  test.beforeEach(async ({ page }) => {
    await mockMusicCatalogue(page)
  })

  // Provider failures must be announced globally instead of appearing as valid empty results.
  test('shows a global notice when no public lyrics provider is approved', async ({ page }) => {
    await page.route(/\/api\/v1\/public\/lyrics\/available/, (route) => route.fulfill({
      status: 403,
      contentType: 'application/json',
      body: JSON.stringify({ code: 'NO_PUBLIC_LYRICS_PROVIDER_APPROVED' }),
    }))

    const music = new MusicPublicPage(page)
    await music.goto()

    await expect(page.getByTestId('music-provider-notice')).toContainText(/rights-approved provider|fournisseur autorisé/i)
  })

  test('shows a global notice when the public lyrics provider is unavailable', async ({ page }) => {
    await page.route(/\/api\/v1\/public\/lyrics\/available/, (route) => route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({ available: true }),
    }))
    await page.route(/\/api\/v1\/public\/lyrics\?/, (route) => route.fulfill({
      status: 503,
      contentType: 'application/json',
      body: JSON.stringify({ code: 'LYRICS_PROVIDER_UNAVAILABLE' }),
    }))

    const music = new MusicPublicPage(page)
    await music.goto()
    const firstQueueItem = page.locator('.zm-queue-item').first()
    await firstQueueItem.locator('button').first().click()
    await page.getByText('Paroles', { exact: true }).click()

    await expect(page.getByTestId('music-provider-notice')).toContainText(/temporarily unavailable|temporairement indisponibles/i)
  })

  test('keeps the Lyrics notice visible when YouTube also fails', async ({ page }) => {
    await page.route(/\/api\/v1\/public\/lyrics\/available/, (route) => route.fulfill({
      status: 403,
      contentType: 'application/json',
      body: JSON.stringify({ code: 'NO_PUBLIC_LYRICS_PROVIDER_APPROVED' }),
    }))
    await page.route(/\/api\/v1\/public\/music\/youtube-search/, (route) => route.fulfill({
      status: 503,
      contentType: 'application/json',
      body: JSON.stringify({ code: 'YOUTUBE_PROVIDER_UNAVAILABLE' }),
    }))

    const music = new MusicPublicPage(page)
    await music.goto()
    await page.locator('input[type="search"]').fill('fixture search')
    await page.locator('input[type="search"]').press('Enter')

    await expect(page.getByTestId('music-provider-notice')).toContainText(/rights-approved provider|fournisseur autorisé/i)
  })

  // The later successful lookup proves a Lyrics notice clears on provider recovery.
  test('clears a recovered Lyrics notice after a successful availability check', async ({ page }) => {
    const initialTrackTitles = new Set<string>()
    let lyricsProviderRecovered = false

    await page.route(/\/api\/v1\/public\/lyrics\/available/, (route) => {
      const requestUrl = new URL(route.request().url())
      const song = requestUrl.searchParams.get('song') ?? ''
      initialTrackTitles.add(song)
      if (lyricsProviderRecovered) {
        return route.fulfill({
          status: 200,
          contentType: 'application/json',
          body: JSON.stringify({ available: false }),
        })
      }

      return route.fulfill({
        status: 403,
        contentType: 'application/json',
        body: JSON.stringify({ code: 'NO_PUBLIC_LYRICS_PROVIDER_APPROVED' }),
      })
    })
    await page.route(/\/api\/v1\/public\/music\/youtube-search/, (route) => {
      lyricsProviderRecovered = true
      return route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          data: [{
            ...TOP_CHARTS[0],
            id: 'recovery-track',
            title: 'Recovery track',
          }],
        }),
      })
    })

    const music = new MusicPublicPage(page)
    await music.goto()
    await expect(page.getByTestId('music-provider-notice')).toContainText(/rights-approved provider|fournisseur autorisé/i)
    await expect.poll(() => initialTrackTitles.size).toBeGreaterThanOrEqual(TOP_CHARTS.length)

    await page.locator('input[type="search"]').fill('recovery')
    await page.locator('input[type="search"]').press('Enter')

    await expect(page.getByText('Recovery track', { exact: true })).toBeVisible()
    await expect(page.getByTestId('music-provider-notice')).toHaveCount(0)
  })

  test('does not present a failed default playlist as a successful empty result', async ({ page }) => {
    await page.route(/\/api\/v1\/public\/music\/playlist-videos/, (route) => route.fulfill({
      status: 503,
      contentType: 'application/json',
      body: JSON.stringify({ code: 'YOUTUBE_PROVIDER_UNAVAILABLE' }),
    }))

    const music = new MusicPublicPage(page)
    await music.goto()

    await expect(page.getByTestId('music-provider-notice')).toContainText(/YouTube/i)
    await expect(music.topChartsCards).toHaveCount(0)
  })

  test('does not present failed playlist loading as an empty category list', async ({ page }) => {
    await page.route(/\/api\/v1\/public\/music\/playlists/, (route) => route.fulfill({
      status: 503,
      contentType: 'application/json',
      body: JSON.stringify({ code: 'YOUTUBE_PROVIDER_UNAVAILABLE' }),
    }))

    const music = new MusicPublicPage(page)
    await music.goto()

    await expect(page.getByTestId('music-provider-notice')).toContainText(/YouTube/i)
    await expect(music.decadeCards).toHaveCount(0)
    await expect(page.getByText('Aucune catégorie YouTube disponible pour le moment.')).toHaveCount(0)
  })

  test('shows the provider notice when YouTube search fails instead of keeping old results', async ({ page }) => {
    await page.route(/\/api\/v1\/public\/music\/youtube-search/, (route) => route.fulfill({
      status: 503,
      contentType: 'application/json',
      body: JSON.stringify({ code: 'YOUTUBE_PROVIDER_UNAVAILABLE' }),
    }))

    const music = new MusicPublicPage(page)
    await music.goto()
    await expect(music.topChartsCards).toHaveCount(TOP_CHARTS.length)

    await page.locator('input[type="search"]').fill('fixture search')
    await page.locator('input[type="search"]').press('Enter')

    await expect(page.getByTestId('music-provider-notice')).toContainText(/YouTube/i)
    await expect(music.topChartsCards).toHaveCount(0)
  })

  test('shows a playlist-specific failure when a category cannot be loaded', async ({ page }) => {
    await page.route(/\/api\/v1\/public\/music\/playlist-videos\?playlistId=PL-decade-0$/, (route) => route.fulfill({
      status: 503,
      contentType: 'application/json',
      body: JSON.stringify({ code: 'YOUTUBE_PROVIDER_UNAVAILABLE' }),
    }))

    const music = new MusicPublicPage(page)
    await music.goto()
    await music.decadeCards.first().click()

    await expect(page.getByTestId('music-provider-notice')).toContainText(/YouTube/i)
    await expect(page.getByText(/playlist could not be loaded|playlist ne peut pas être chargée/i)).toBeVisible()
  })

  // Hold the first response so a completed newer request can prove stale success is ignored.
  test('ignores stale category success when a newer category request completed', async ({ page }) => {
    let releaseStaleResponse!: () => void
    const staleResponseGate = new Promise<void>((resolve) => {
      releaseStaleResponse = resolve
    })
    let categoryRequestCount = 0

    await page.route(/\/api\/v1\/public\/music\/playlist-videos\?playlistId=PL-decade-0$/, async (route) => {
      categoryRequestCount += 1
      if (categoryRequestCount === 1) {
        await staleResponseGate
        await route.fulfill({
          status: 200,
          contentType: 'application/json',
          body: JSON.stringify({ data: [{ ...TOP_CHARTS[0], title: 'Stale category result' }] }),
        })
        return
      }

      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({ data: [{ ...TOP_CHARTS[0], title: 'Fresh category result' }] }),
      })
    })

    const music = new MusicPublicPage(page)
    await music.goto()
    await music.decadeCards.first().click()
    await expect.poll(() => categoryRequestCount).toBe(1)
    await page.locator('.zm-back-btn').click()
    await music.decadeCards.first().click()
    await expect(page.getByText('Fresh category result', { exact: true })).toBeVisible()

    const staleResponse = page.waitForResponse((response) =>
      response.url().includes('playlistId=PL-decade-0') && response.status() === 200,
    )
    releaseStaleResponse()
    await staleResponse
    await page.evaluate(() => new Promise<void>((resolve) => {
      requestAnimationFrame(() => requestAnimationFrame(() => resolve()))
    }))

    await expect(page.getByText('Fresh category result', { exact: true })).toBeVisible()
    await expect(page.getByText('Stale category result', { exact: true })).toHaveCount(0)
  })

  test('presents a successful lyrics no-match as an explicit empty state', async ({ page }) => {
    await page.route(/\/api\/v1\/public\/lyrics\/available/, (route) => route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({ available: true }),
    }))
    await page.route(/\/api\/v1\/public\/lyrics\?/, (route) => route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({ status: 'no_match', data: null }),
    }))

    const music = new MusicPublicPage(page)
    await music.goto()
    const firstQueueItem = page.locator('.zm-queue-item').first()
    await firstQueueItem.locator('button').first().click()
    await page.getByText('Paroles', { exact: true }).click()

    await expect(page.getByRole('status')).toContainText(/No lyrics were found|Aucune parole n’a été trouvée/i)
  })

  test('loads the music public surface with ZeffyrMusic branding', async ({ page }) => {
    const music = new MusicPublicPage(page)
    await music.goto()
    await expect(music.brand).toBeVisible()
    await expect(page).toHaveTitle(/Pixely Platform/)
    // Accessible heading exists (visually hidden sr-only h1).
    await expect(page.getByRole('heading', { level: 1 })).toBeVisible()
  })

  test('renders decade category cards', async ({ page }) => {
    const music = new MusicPublicPage(page)
    await music.goto()
    await expect(music.decadeCards).toHaveCount(DECADE_PLAYLISTS.length)
    for (let index = 0; index < DECADE_PLAYLISTS.length; index += 1) {
      await expect(music.decadeCards.nth(index)).toBeVisible()
    }
  })

  test('renders Top Charts section with album cards', async ({ page }) => {
    const music = new MusicPublicPage(page)
    await music.goto()
    await expect(music.topChartsHeading).toBeVisible()
    await expect(music.topChartsGrid).toBeVisible()
    await expect(music.topChartsCards).toHaveCount(TOP_CHARTS.length)
    await expect(music.topChartsCards.first()).toBeVisible()
  })

  test('renders bottom player bar', async ({ page }) => {
    const music = new MusicPublicPage(page)
    await music.goto()
    await expect(music.playerBar).toBeVisible()
  })

  test('renders sidebar now-playing section', async ({ page }) => {
    const music = new MusicPublicPage(page)
    await music.goto()
    await expect(music.nowPlayingSection).toBeVisible()
  })
})
