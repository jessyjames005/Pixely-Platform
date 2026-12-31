// A single available locale
export interface Locale {
  id: string
  type: string
  code: string
  label: string
}

// Platform-wide settings shape
export interface PlatformSettings {
  site_name: string
  locale: string
}

// Current user's own settings shape
export interface UserSettings {
  locale: string | null
  theme: 'system' | 'light' | 'dark'
  density: 'default' | 'comfortable' | 'compact'
  email_notifications: boolean
  convert_rights_confirmed?: boolean
}
