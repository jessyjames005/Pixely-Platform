import { computed, watch, type ComputedRef } from 'vue'
import type { UserSettings } from '@core/settings/models/Settings'
import {
  resolveEffectiveTheme,
  type ThemePreference,
} from '../../design-system/theme/theme-resolution'

export interface ThemePreferenceSettings {
  userSettings: UserSettings | null
  updateUserSettings(payload: Partial<UserSettings>): Promise<void>
}

export interface ThemeState {
  global: {
    name: { value: string }
  }
}

export interface SystemColorSchemeQuery {
  readonly matches: boolean
  addEventListener(type: 'change', listener: () => void): void
  removeEventListener(type: 'change', listener: () => void): void
}

export interface ThemePreferenceContext {
  preference: ComputedRef<ThemePreference>
  isDark: ComputedRef<boolean>
  setPreference(preference: ThemePreference): Promise<void>
}

export function createThemePreferenceController(
  settingsStore: ThemePreferenceSettings,
  theme: ThemeState,
  systemQuery: SystemColorSchemeQuery | null,
): ThemePreferenceContext & { dispose(): void } {
  const baselineTheme = theme.global.name.value
  const preference = computed(() => settingsStore.userSettings?.theme ?? 'system')
  const isDark = computed(() => theme.global.name.value === 'pixelyDark')

  function applyTheme(): void {
    const systemColorScheme = systemQuery?.matches ? 'dark' : 'light'
    theme.global.name.value = resolveEffectiveTheme(preference.value, systemColorScheme)
  }

  const stopWatchingPreference = watch(preference, applyTheme, { immediate: true })
  const onSystemColorSchemeChange = (): void => {
    if (preference.value === 'system') applyTheme()
  }
  systemQuery?.addEventListener('change', onSystemColorSchemeChange)

  return {
    preference,
    isDark,
    async setPreference(nextPreference): Promise<void> {
      // Store updates are authoritative; a rejected request leaves the active theme unchanged.
      await settingsStore.updateUserSettings({ theme: nextPreference })
    },
    dispose(): void {
      stopWatchingPreference()
      systemQuery?.removeEventListener('change', onSystemColorSchemeChange)
      theme.global.name.value = baselineTheme
    },
  }
}
