export type ThemePreference = 'system' | 'light' | 'dark'
export type EffectiveThemeName = 'pixelyLight' | 'pixelyDark'
export type SystemColorScheme = 'light' | 'dark'

// Keep preference resolution pure so production and Storybook share behavior.
export function resolveEffectiveTheme(
  preference: ThemePreference | null | undefined,
  systemColorScheme: SystemColorScheme,
): EffectiveThemeName {
  const resolvedPreference = preference ?? 'system'
  const dark = resolvedPreference === 'dark'
    || (resolvedPreference === 'system' && systemColorScheme === 'dark')
  return dark ? 'pixelyDark' : 'pixelyLight'
}
