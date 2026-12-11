import { onBeforeUnmount } from 'vue'
import { useTheme } from 'vuetify'
import { useSettingsStore } from '@core/settings/store/settings.store'
import { createThemePreferenceController, type ThemePreferenceContext } from './themePreferenceController'

export type { ThemePreferenceContext } from './themePreferenceController'

export function useThemePreference(): ThemePreferenceContext {
  const settingsStore = useSettingsStore()
  const theme = useTheme()
  const systemQuery = typeof window !== 'undefined' && window.matchMedia
    ? window.matchMedia('(prefers-color-scheme: dark)')
    : null
  const controller = createThemePreferenceController(settingsStore, theme, systemQuery)

  // The admin shell owns this scope, so leaving admin restores the public theme baseline.
  onBeforeUnmount(controller.dispose)
  return controller
}
