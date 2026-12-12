// Loads and caches the merged translation catalog (every module,
// every group) for the current locale. Backed by Core's public
// GET /locales/{locale} endpoint — works before login too, since the
// login screen itself needs translated text.
import { defineStore } from 'pinia'
import { apiClient } from '@shared/services/apiClient'

// Deeply nested: { [module]: { [group]: { [key]: string } } }
type Catalog = Record<string, unknown>

interface I18nState {
  locale: string
  catalog: Catalog
  loaded: boolean
}

// Languages offered by the public sites' language switcher.
export const PUBLIC_LOCALES = [
  { code: 'fr', label: 'Français', flag: '🇫🇷' },
  { code: 'en', label: 'English', flag: '🇬🇧' },
] as const

const STORAGE_KEY = 'pixely.locale'

// An explicit choice (stored by setLocale) wins over the browser-language guess.
function initialLocale(): string {
  try {
    const stored = localStorage.getItem(STORAGE_KEY)
    if (stored && PUBLIC_LOCALES.some((locale) => locale.code === stored)) return stored
  } catch {
    // Storage can be blocked (private mode); fall back to the browser guess.
  }
  return navigator.language?.toLowerCase().startsWith('fr') ? 'fr' : 'en'
}

const DEFAULT_LOCALE = initialLocale()

export const useI18nStore = defineStore('i18n', {
  state: (): I18nState => ({
    locale: DEFAULT_LOCALE,
    catalog: {},
    loaded: false,
  }),

  actions: {
    async load(locale: string): Promise<void> {
      const result = await apiClient.getResource<{ locale: string; catalog: Catalog }>(
        `/translation-catalogs/${locale}`,
      )
      this.catalog = result?.catalog ?? {}
      this.locale = locale
      this.loaded = true
      document.documentElement.lang = locale
    },

    // No-op if already on that locale — avoids a redundant refetch
    // when e.g. the user's saved preference matches the browser guess.
    async setLocale(locale: string): Promise<void> {
      if (locale === this.locale && this.loaded) return
      await this.load(locale)
      try {
        localStorage.setItem(STORAGE_KEY, locale)
      } catch {
        // Not persisted; the choice still applies for this session.
      }
    },
  },
})
