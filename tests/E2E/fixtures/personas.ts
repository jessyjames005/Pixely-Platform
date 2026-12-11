const password = process.env.E2E_USER_PASSWORD ?? process.env.E2E_PASSWORD

if (!password) {
  throw new Error('E2E_USER_PASSWORD or E2E_PASSWORD must be set before running Playwright.')
}

export const ADMIN_PERSONA = {
  email: process.env.E2E_USER_EMAIL ?? 'admin@pixely.test',
  password,
} as const

/**
 * Restricted persona seeded by `database/seeders/E2eUserSeeder.php` with the
 * `editor` role (`gallery.photos.view` / `gallery.photos.manage` only).
 *
 * Its e-mail is deliberately NOT read from `E2E_USER_EMAIL`: CI and
 * docker-compose.e2e.yml set that variable to the administrator, which would
 * silently turn this persona into an admin and make permission tests pass or
 * fail for the wrong reason.
 */
export const EDITOR_PERSONA = {
  email: 'editor@pixely.test',
  password,
} as const
