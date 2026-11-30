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
