/**
 * Pixely Design System — design tokens.
 *
 * Single source of truth for the visual language shared by the platform core
 * and extensions. Tokens are consumed by components, Vuetify themes and
 * Storybook stories so colors, spacing and typography stay consistent.
 */

export const colors = {
  primary: '#6557E8',
  primaryHover: '#5546D5',
  primaryDark: '#5546D5',
  primaryLight: '#F0EDFF',
  secondary: '#667085',
  success: '#16865A',
  warning: '#B76E00',
  error: '#D64545',
  danger: '#D64545',
  info: '#3975D7',
  surface: '#FFFFFF',
  surfaceVariant: '#F0EDFF',
  background: '#FAFAFC',
  border: '#E4E6EF',
  textPrimary: '#202238',
  textSecondary: '#667085',
  textMuted: '#667085',
  onPrimary: '#FFFFFF',
  onSecondary: '#FFFFFF',
} as const

export const darkColors = {
  primary: '#B2A8FF',
  primaryHover: '#C4BBFF',
  primaryDark: '#C4BBFF',
  primaryLight: '#39344F',
  secondary: '#666577',
  success: '#4CC98A',
  warning: '#F0BD62',
  error: '#FF8585',
  danger: '#FF8585',
  info: '#82B5FF',
  surface: '#242530',
  surfaceVariant: '#30313D',
  background: '#191A22',
  border: '#41424F',
  textPrimary: '#F3F2FA',
  textSecondary: '#C1C0CF',
  textMuted: '#C1C0CF',
  onPrimary: '#241E3E',
  onSecondary: '#FFFFFF',
} as const

export const themes = {
  light: colors,
  dark: darkColors,
} as const

export const typography = {
  fontFamily: "'Inter', ui-sans-serif, system-ui, sans-serif",
  heading: {
    h1: { fontSize: '2rem', fontWeight: 700, lineHeight: 1.25 },
    h2: { fontSize: '1.5rem', fontWeight: 700, lineHeight: 1.3 },
    h3: { fontSize: '1.25rem', fontWeight: 600, lineHeight: 1.35 },
    h4: { fontSize: '1.063rem', fontWeight: 600, lineHeight: 1.4 },
  },
  body: {
    large: { fontSize: '1rem', fontWeight: 400, lineHeight: 1.6 },
    base: { fontSize: '0.875rem', fontWeight: 400, lineHeight: 1.5 },
    small: { fontSize: '0.8125rem', fontWeight: 400, lineHeight: 1.45 },
    caption: { fontSize: '0.75rem', fontWeight: 500, lineHeight: 1.4 },
  },
} as const

export const spacing = {
  xs: '4px',
  sm: '8px',
  md: '16px',
  lg: '24px',
  xl: '32px',
  xxl: '48px',
} as const

export const radius = {
  sm: '6px',
  md: '10px',
  lg: '16px',
  pill: '999px',
} as const

export const elevation = {
  flat: 'none',
  low: '0 1px 2px rgba(32, 34, 56, 0.06)',
  medium: '0 4px 16px rgba(32, 34, 56, 0.08)',
  high: '0 12px 32px rgba(32, 34, 56, 0.12)',
} as const

export type DesignTokens = {
  colors: typeof colors
  themes: typeof themes
  typography: typeof typography
  spacing: typeof spacing
  radius: typeof radius
  elevation: typeof elevation
}

export const designTokens: DesignTokens = {
  colors,
  themes,
  typography,
  spacing,
  radius,
  elevation,
}
