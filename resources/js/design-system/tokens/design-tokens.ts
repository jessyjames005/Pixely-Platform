/**
 * Pixely Design System — design tokens.
 *
 * Single source of truth for the visual language shared by the platform core
 * and extensions. Tokens are consumed by components, Vuetify themes and
 * Storybook stories so colors, spacing and typography stay consistent.
 */

export const colors = {
  primary: '#7029E8',
  primaryHover: '#5B1ED4',
  primaryDark: '#5B1ED4',
  primaryLight: '#F3EEFF',
  secondary: '#53658B',
  success: '#16865A',
  warning: '#B76E00',
  error: '#D64545',
  danger: '#D64545',
  info: '#08B9F2',
  surface: '#FFFFFF',
  surfaceLight: '#F8F9FC',
  surfaceVariant: '#F3EEFF',
  background: '#FAFAFC',
  border: '#E4E6EF',
  textPrimary: '#101B3A',
  textSecondary: '#53658B',
  textMuted: '#53658B',
  onPrimary: '#FFFFFF',
  onSecondary: '#FFFFFF',
  navy: '#101B3A',
  cyan: '#08B9F2',
  blue: '#1768F5',
  violet: '#7029E8',
  blueGrey: '#53658B',
} as const

export const darkColors = {
  primary: '#9D66FF',
  primaryHover: '#B285FF',
  primaryDark: '#B285FF',
  primaryLight: '#2B1A4A',
  secondary: '#8295BE',
  success: '#4CC98A',
  warning: '#F0BD62',
  error: '#FF8585',
  danger: '#FF8585',
  info: '#08B9F2',
  surface: '#162247',
  surfaceLight: '#1C2C5E',
  surfaceVariant: '#202F5B',
  background: '#101B3A',
  border: '#354875',
  textPrimary: '#F3F4F8',
  textSecondary: '#A4B5D6',
  textMuted: '#A4B5D6',
  onPrimary: '#101B3A',
  onSecondary: '#FFFFFF',
  navy: '#101B3A',
  cyan: '#08B9F2',
  blue: '#1768F5',
  violet: '#7029E8',
  blueGrey: '#53658B',
} as const

export const themes = {
  light: colors,
  dark: darkColors,
} as const

export const extensionAccents = {
  light: {
    movies: { primary: '#032541', accent: '#01b4e4', secondary: '#90cea1' },
    music: { primary: '#168A58', accent: '#2FAF78', secondary: '#6D8D7D' },
    gallery: { primary: '#be123c', accent: '#e11d48', secondary: '#fb7185' },
    mediaConverter: { primary: '#e11d48', accent: '#fb7185', secondary: '#fda4af' },
    blog: { primary: '#08b9f2', accent: '#22d3ee', secondary: '#67e8f9' },
    store: { primary: '#b76e00', accent: '#f59e0b', secondary: '#fbbf24' },
  },
  dark: {
    movies: { primary: '#0d3b66', accent: '#38bdf8', secondary: '#86efac' },
    music: { primary: '#53C98F', accent: '#8BE3B0', secondary: '#A4B5D6' },
    gallery: { primary: '#e11d48', accent: '#fb7185', secondary: '#fda4af' },
    mediaConverter: { primary: '#fb7185', accent: '#fda4af', secondary: '#fecdd3' },
    blog: { primary: '#38bdf8', accent: '#7dd3fc', secondary: '#bae6fd' },
    store: { primary: '#f59e0b', accent: '#fbbf24', secondary: '#fde68a' },
  },
} as const

export const typography = {
  fontFamily: "'Inter', ui-sans-serif, system-ui, sans-serif",
  cssScale: {
    xs: '0.75rem',
    sm: '0.875rem',
    md: '1rem',
    lg: '1.125rem',
    xl: '1.25rem',
    '2xl': '1.5rem',
    '3xl': '1.875rem',
    display: 'clamp(2rem, 4vw, 2.75rem)',
    lineHeightTight: '1.25',
    lineHeightNormal: '1.5',
    lineHeightRelaxed: '1.7',
  },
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

// These values preserve the existing CSS scales while keeping their editable
// definitions in this token module alongside the semantic TypeScript tokens.
export const stylesheetScale = {
  spacing: {
    0: '0',
    1: '0.25rem',
    2: '0.5rem',
    3: '0.75rem',
    4: '1rem',
    5: '1.25rem',
    6: '1.5rem',
    8: '2rem',
    10: '2.5rem',
    12: '3rem',
    16: '4rem',
  },
  radius: {
    sm: '0.25rem',
    md: '0.5rem',
    lg: '0.75rem',
    xl: '1rem',
    pill: radius.pill,
  },
  elevation: {
    1: '0 1px 2px rgb(15 23 42 / 8%)',
    2: '0 4px 12px rgb(15 23 42 / 10%)',
    3: '0 12px 28px rgb(15 23 42 / 14%)',
  },
  interaction: {
    focusRingWidth: '3px',
    focusRingOffset: '2px',
  },
  layout: {
    contentMaxWidth: '80rem',
    layoutGutter: 'clamp(1rem, 2.5vw, 2rem)',
  },
} as const

export const stylesheetTokens = {
  '--px-font-family': typography.fontFamily,
  '--px-font-size-xs': typography.cssScale.xs,
  '--px-font-size-sm': typography.cssScale.sm,
  '--px-font-size-md': typography.cssScale.md,
  '--px-font-size-lg': typography.cssScale.lg,
  '--px-font-size-xl': typography.cssScale.xl,
  '--px-font-size-2xl': typography.cssScale['2xl'],
  '--px-font-size-3xl': typography.cssScale['3xl'],
  '--px-font-size-display': typography.cssScale.display,
  '--px-line-height-tight': typography.cssScale.lineHeightTight,
  '--px-line-height-normal': typography.cssScale.lineHeightNormal,
  '--px-line-height-relaxed': typography.cssScale.lineHeightRelaxed,
  '--px-space-0': stylesheetScale.spacing[0],
  '--px-space-1': stylesheetScale.spacing[1],
  '--px-space-2': stylesheetScale.spacing[2],
  '--px-space-3': stylesheetScale.spacing[3],
  '--px-space-4': stylesheetScale.spacing[4],
  '--px-space-5': stylesheetScale.spacing[5],
  '--px-space-6': stylesheetScale.spacing[6],
  '--px-space-8': stylesheetScale.spacing[8],
  '--px-space-10': stylesheetScale.spacing[10],
  '--px-space-12': stylesheetScale.spacing[12],
  '--px-space-16': stylesheetScale.spacing[16],
  '--px-radius-sm': stylesheetScale.radius.sm,
  '--px-radius-md': stylesheetScale.radius.md,
  '--px-radius-lg': stylesheetScale.radius.lg,
  '--px-radius-xl': stylesheetScale.radius.xl,
  '--px-radius-pill': stylesheetScale.radius.pill,
  '--px-elevation-1': stylesheetScale.elevation[1],
  '--px-elevation-2': stylesheetScale.elevation[2],
  '--px-elevation-3': stylesheetScale.elevation[3],
  '--px-focus-ring-width': stylesheetScale.interaction.focusRingWidth,
  '--px-focus-ring-offset': stylesheetScale.interaction.focusRingOffset,
  '--px-content-max-width': stylesheetScale.layout.contentMaxWidth,
  '--px-layout-gutter': stylesheetScale.layout.layoutGutter,
} as const

// Keep token-block formatting shared between the generator and its freshness test.
export function renderStylesheetTokens(): string {
  const declarations = Object.entries(stylesheetTokens)
    .map(([name, value]) => `  ${name}: ${value};`)
    .join('\n')

  return [
    '/* BEGIN GENERATED PIXELY DESIGN TOKENS */',
    '',
    '/* Generated from resources/js/design-system/tokens/design-tokens.ts. Do not edit directly. */',
    ':root {',
    declarations,
    '}',
    '',
    '/* END GENERATED PIXELY DESIGN TOKENS */',
  ].join('\n')
}

export type DesignTokens = {
  colors: typeof colors
  themes: typeof themes
  extensionAccents: typeof extensionAccents
  typography: typeof typography
  spacing: typeof spacing
  radius: typeof radius
  elevation: typeof elevation
  stylesheetScale: typeof stylesheetScale
  stylesheetTokens: typeof stylesheetTokens
}

export const designTokens: DesignTokens = {
  colors,
  themes,
  extensionAccents,
  typography,
  spacing,
  radius,
  elevation,
  stylesheetScale,
  stylesheetTokens,
}
