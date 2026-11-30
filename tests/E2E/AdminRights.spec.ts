import { expect, test } from '@playwright/test'
import { ADMIN_PERSONA, EDITOR_PERSONA } from './fixtures/personas'
import { LoginPage } from './poms/LoginPage.pom'
import { AdminDashboardPage } from './poms/AdminDashboardPage.pom'

// Extension navigation entries are nested under the "Extensions" group and are
// filtered by their own permission, not by `system.extensions.view`.
test.describe('Administration navigation rights', () => {
  test('admin user sees Music and Gallery under the Extensions menu', async ({ page }) => {
    const login = new LoginPage(page)
    const dashboard = new AdminDashboardPage(page)

    await login.goto()
    await login.login(ADMIN_PERSONA.email, ADMIN_PERSONA.password)
    await expect(page).toHaveURL(/\/admin/)

    await dashboard.openExtensionsMenu()
    await expect(dashboard.musicLink).toBeVisible()
    await expect(dashboard.galleryLink).toBeVisible()
  })

  test('editor user does NOT see Music navigation link', async ({ page }) => {
    const login = new LoginPage(page)
    const dashboard = new AdminDashboardPage(page)

    await login.goto()
    await login.login(EDITOR_PERSONA.email, EDITOR_PERSONA.password)
    await expect(page).toHaveURL(/\/admin/)

    // The editor role only has gallery.photos.view/manage and no
    // system.extensions.view: the group still lists the extensions it may use.
    await dashboard.openExtensionsMenu()
    await expect(dashboard.galleryLink).toBeVisible()
    // Asserted after Gallery is visible so the navigation has finished loading.
    await expect(dashboard.musicLink).toBeHidden()
    await expect(dashboard.manageExtensionsLink).toBeHidden()
  })
})
