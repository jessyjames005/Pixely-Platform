// Vuetify themes consume the canonical semantic palettes from design tokens.
import 'vuetify/styles'
import { createVuetify, type ThemeDefinition } from 'vuetify'
import { themes } from '@design-system'

type ThemePalette = (typeof themes)[keyof typeof themes]

function createTheme(palette: ThemePalette, dark: boolean): ThemeDefinition {
  return {
    dark,
    colors: {
      background: palette.background,
      surface: palette.surface,
      'surface-light': palette.surfaceLight,
      'surface-variant': palette.surfaceVariant,
      'on-background': palette.textPrimary,
      'on-surface': palette.textPrimary,
      'on-surface-variant': palette.textSecondary,
      primary: palette.primary,
      'primary-hover': palette.primaryHover,
      'primary-light': palette.primaryLight,
      'on-primary': palette.onPrimary,
      secondary: palette.secondary,
      'on-secondary': palette.onSecondary,
      outline: palette.border,
      error: palette.error,
      info: palette.info,
      success: palette.success,
      warning: palette.warning,
    },
  }
}

const pixelyLight = createTheme(themes.light, false)
const pixelyDark = createTheme(themes.dark, true)

export const vuetify = createVuetify({
  theme: {
    defaultTheme: 'pixelyLight',
    themes: {
      pixelyLight,
      pixelyDark,
    },
  },
  defaults: {
    VBtn: { rounded: 'lg' },
    VCard: { rounded: 'lg', elevation: 1 },
    VAlert: { rounded: 'lg' },
    VTextField: { variant: 'outlined', color: 'primary' },
    VSelect: { variant: 'outlined', color: 'primary' },
    VTextarea: { variant: 'outlined', color: 'primary' },
  },
})
