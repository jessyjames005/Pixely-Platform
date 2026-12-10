import { expect, test } from '@playwright/test'
import { ADMIN_PERSONA } from '../../../../../tests/E2E/fixtures/personas'
import { LoginPage } from '../../../../../tests/E2E/poms/LoginPage.pom'

test('logs in and opens the Music administration screen', async ({ page }) => {
  // The LoginPage POM waits for the real authentication response and verifies
  // the session; navigating straight after clicking "submit" raced the login
  // request and ran against unauthenticated defaults.
  const login = new LoginPage(page)
  await login.goto()
  expect(await login.login(ADMIN_PERSONA.email, ADMIN_PERSONA.password)).toBe(200)
  await expect(page).toHaveURL(/\/admin/)

  await page.goto('/admin/music', { waitUntil: 'domcontentloaded' })

  await expect(page.getByRole('heading', { name: 'Music', exact: true })).toBeVisible()
})
