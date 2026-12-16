// Component tests for the shared language switcher and the flag icons
import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { defineComponent, reactive } from 'vue'
import { flushPromises, mount } from '@vue/test-utils'
import { createVuetify } from 'vuetify'
import * as components from 'vuetify/components'
import * as directives from 'vuetify/directives'

const { i18n } = vi.hoisted(() => ({
  i18n: { locale: 'fr', setLocale: vi.fn() } as { locale: string; setLocale: ReturnType<typeof vi.fn> },
}))

vi.mock('@shared/store/i18n.store', () => {
  const state = reactive(i18n)
  return {
    PUBLIC_LOCALES: [
      { code: 'fr', label: 'Français', flag: '🇫🇷' },
      { code: 'en', label: 'English', flag: '🇬🇧' },
    ],
    useI18nStore: () => state,
  }
})
vi.mock('@shared/plugins/i18n', () => ({ translate: (_key: string, fallback: string) => fallback }))

import { useI18nStore } from '@shared/store/i18n.store'
import PixelyFlag from './PixelyFlag.vue'
import PixelyLanguageSwitcher from './PixelyLanguageSwitcher.vue'

const vuetify = createVuetify({ components, directives })
// The mocked store is reactive: change it through this proxy so the component re-renders.
const i18nStore = useI18nStore() as unknown as { locale: string; setLocale: ReturnType<typeof vi.fn> }

function mountSwitcher() {
  return mount(PixelyLanguageSwitcher, { global: { plugins: [vuetify] }, attachTo: document.body })
}

beforeAll(() => {
  // happy-dom lacks the browser APIs Vuetify overlays rely on.
  Object.defineProperty(window, 'visualViewport', {
    configurable: true,
    value: { width: 1024, height: 768, scale: 1, addEventListener() {}, removeEventListener() {} },
  })
  globalThis.ResizeObserver ??= class {
    observe(): void {}
    unobserve(): void {}
    disconnect(): void {}
  } as unknown as typeof ResizeObserver
})

beforeEach(() => {
  document.body.innerHTML = ''
  i18nStore.locale = 'fr'
  i18nStore.setLocale = vi.fn(async (code: string) => {
    i18nStore.locale = code
  })
})

describe('PixelyFlag', () => {
  it('draws the French tricolour and the Union Jack as inline SVG', () => {
    const fr = mount(PixelyFlag, { props: { code: 'fr' }, global: { plugins: [vuetify] } })
    expect(fr.find('svg').exists()).toBe(true)
    expect(fr.html()).toContain('#0055A4')
    expect(fr.html()).toContain('#EF4135')

    const en = mount(PixelyFlag, { props: { code: 'EN' }, global: { plugins: [vuetify] } })
    expect(en.html()).toContain('#012169')
    expect(en.html()).toContain('#C8102E')
  })

  it('gives each flag instance of an app its own clip-path ids', () => {
    const Pair = defineComponent({
      components: { PixelyFlag },
      template: '<div><PixelyFlag code="en" /><PixelyFlag code="en" /></div>',
    })
    const ids = mount(Pair, { global: { plugins: [vuetify] } })
      .findAll('clipPath')
      .map((node) => node.attributes('id'))

    expect(new Set(ids).size).toBe(ids.length)
  })

  it('is hidden from assistive technology and falls back to a globe for unknown codes', () => {
    const flag = mount(PixelyFlag, { props: { code: 'fr' }, global: { plugins: [vuetify] } })
    expect(flag.find('svg').attributes('aria-hidden')).toBe('true')

    const unknown = mount(PixelyFlag, { props: { code: 'xx' }, global: { plugins: [vuetify] } })
    expect(unknown.find('svg').exists()).toBe(false)
    expect(unknown.find('.mdi-earth').exists()).toBe(true)
  })
})

describe('PixelyLanguageSwitcher', () => {
  it('exposes the active language to assistive technology', () => {
    const wrapper = mountSwitcher()
    const button = wrapper.get('[data-testid="public-language-switch"]')

    expect(button.attributes('aria-label')).toBe('Language : Français')
    expect(button.html()).toContain('#0055A4')
  })

  it('switches language and notifies the parent', async () => {
    const wrapper = mountSwitcher()

    await wrapper.get('[data-testid="public-language-switch"]').trigger('click')
    await flushPromises()
    const option = document.body.querySelector<HTMLElement>('[data-testid="language-option-en"]')
    expect(option).not.toBeNull()
    expect(document.body.querySelector('[data-testid="language-option-fr"]')).not.toBeNull()

    option?.click()
    await flushPromises()

    expect(i18nStore.setLocale).toHaveBeenCalledWith('en')
    expect(wrapper.emitted('change')).toEqual([['en']])
    expect(wrapper.get('[data-testid="public-language-switch"]').attributes('aria-label')).toBe('Language : English')
  })

  it('does nothing when the current language is chosen again', async () => {
    const wrapper = mountSwitcher()

    await wrapper.get('[data-testid="public-language-switch"]').trigger('click')
    await flushPromises()
    document.body.querySelector<HTMLElement>('[data-testid="language-option-fr"]')?.click()
    await flushPromises()

    expect(i18nStore.setLocale).not.toHaveBeenCalled()
    expect(wrapper.emitted('change')).toBeUndefined()
  })

  it('keeps the current language when the catalog cannot be loaded', async () => {
    i18nStore.setLocale = vi.fn().mockRejectedValue(new Error('offline'))
    const wrapper = mountSwitcher()

    await wrapper.get('[data-testid="public-language-switch"]').trigger('click')
    await flushPromises()
    document.body.querySelector<HTMLElement>('[data-testid="language-option-en"]')?.click()
    await flushPromises()

    expect(wrapper.emitted('change')).toBeUndefined()
    expect(wrapper.get('[data-testid="public-language-switch"]').attributes('aria-label')).toBe('Language : Français')
  })
})
