import { reactive, ref } from 'vue'
import { describe, expect, it, vi } from 'vitest'
import type { UserSettings } from '@core/settings/models/Settings'
import {
  createThemePreferenceController,
  type SystemColorSchemeQuery,
  type ThemePreferenceSettings,
  type ThemeState,
} from './themePreferenceController'

function createSettingsStore(initialTheme: UserSettings['theme']): ThemePreferenceSettings {
  let settingsStore: ThemePreferenceSettings
  const updateUserSettings = vi.fn(async (payload: Partial<UserSettings>) => {
    settingsStore.userSettings = {
      ...settingsStore.userSettings!,
      ...payload,
    }
  })

  settingsStore = reactive({
    userSettings: {
      locale: null,
      theme: initialTheme,
      density: 'default' as const,
      email_notifications: true,
    },
    updateUserSettings,
  })
  return settingsStore
}

// This controllable query verifies system changes without depending on the host OS setting.
function createSystemQuery(initiallyDark: boolean) {
  let dark = initiallyDark
  let listener: (() => void) | undefined
  const query: SystemColorSchemeQuery = {
    get matches() {
      return dark
    },
    addEventListener: vi.fn((_type, callback) => {
      listener = callback
    }),
    removeEventListener: vi.fn((_type, callback) => {
      if (listener === callback) listener = undefined
    }),
  }

  return {
    query,
    setScheme(scheme: 'light' | 'dark') {
      dark = scheme === 'dark'
      listener?.()
    },
  }
}

function createThemeState(): ThemeState {
  return { global: { name: ref('pixelyLight') } }
}

describe('application theme preference controller', () => {
  it('updates on system changes only in system mode and cleans up the listener', async () => {
    const settingsStore = createSettingsStore('system')
    const theme = createThemeState()
    const system = createSystemQuery(false)
    const controller = createThemePreferenceController(settingsStore, theme, system.query)

    expect(theme.global.name.value).toBe('pixelyLight')
    system.setScheme('dark')
    expect(theme.global.name.value).toBe('pixelyDark')

    await controller.setPreference('light')
    system.setScheme('dark')
    expect(theme.global.name.value).toBe('pixelyLight')

    controller.dispose()
    expect(system.query.removeEventListener).toHaveBeenCalledOnce()
  })

  it('does not apply an unsaved preference when persistence fails', async () => {
    const settingsStore = createSettingsStore('system')
    settingsStore.updateUserSettings = vi.fn().mockRejectedValue(new Error('Save failed'))
    const theme = createThemeState()
    const system = createSystemQuery(false)
    const controller = createThemePreferenceController(settingsStore, theme, system.query)

    await expect(controller.setPreference('dark')).rejects.toThrow('Save failed')
    expect(theme.global.name.value).toBe('pixelyLight')
    expect(settingsStore.userSettings?.theme).toBe('system')

    controller.dispose()
  })

  it('restores the public theme baseline when the admin controller is disposed', () => {
    const settingsStore = createSettingsStore('dark')
    const theme = createThemeState()
    const controller = createThemePreferenceController(settingsStore, theme, null)

    expect(theme.global.name.value).toBe('pixelyDark')

    controller.dispose()

    // Public pages use the Vuetify baseline rather than the saved admin preference.
    expect(theme.global.name.value).toBe('pixelyLight')
  })
})
