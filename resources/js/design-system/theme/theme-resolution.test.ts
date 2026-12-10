import { describe, expect, it } from 'vitest'
import { resolveEffectiveTheme } from './theme-resolution'

// Keep the pure token-to-Vuetify mapping independent from application settings.
describe('theme preference resolution', () => {
  it('resolves system, light, and dark preferences to the registered Vuetify themes', () => {
    expect(resolveEffectiveTheme('system', 'light')).toBe('pixelyLight')
    expect(resolveEffectiveTheme('system', 'dark')).toBe('pixelyDark')
    expect(resolveEffectiveTheme('light', 'dark')).toBe('pixelyLight')
    expect(resolveEffectiveTheme('dark', 'light')).toBe('pixelyDark')
  })
})
