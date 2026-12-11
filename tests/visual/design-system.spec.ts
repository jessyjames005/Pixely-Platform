import { test, expect } from '@playwright/test'

const stories = [
  { name: 'logo', id: 'design-system-components-pixelylogo--default' },
  { name: 'symbol', id: 'design-system-components-pixelysymbol--default' },
  { name: 'wordmark', id: 'design-system-components-pixelywordmark--default' },
  { name: 'public-header', id: 'design-system-components-pixelypublicheader--default' },
  { name: 'card', id: 'design-system-components-pixelycard--default' },
  { name: 'empty-state', id: 'design-system-components-pixelyemptystate--default' },
  { name: 'stat-card', id: 'design-system-components-pixelystatcard--default' },
  { name: 'login-page', id: 'design-system-components-auth-pixelyloginpage--default' },
]

test.describe('Pixely Design System Visual Regression', () => {
  for (const story of stories) {
    test(`renders ${story.name} correctly`, async ({ page }, testInfo) => {
      await page.goto(`/iframe.html?id=${story.id}&viewMode=story`)
      await page.waitForLoadState('networkidle')
      await page.addStyleTag({
        content: `
          *, *::before, *::after {
            animation-duration: 0s !important;
            transition-duration: 0s !important;
            caret-color: transparent !important;
          }
        `,
      })
      await page.waitForTimeout(600)
      const projectName = testInfo.project.name
      await expect(page).toHaveScreenshot(`${projectName}-${story.name}.png`, { fullPage: true })
    })
  }
})
