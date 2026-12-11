/**
 * Storybook Preview Configuration for Pixely Platform.
 * 
 * Registers Vue 3 plugins (Pinia, Vuetify 3, i18n), global CSS styling, design system tokens,
 * theme switching between light and dark Pixely themes, and responsive viewports.
 */
import type { Preview, Decorator } from '@storybook/vue3'
import { setup } from '@storybook/vue3'
import { createPinia } from 'pinia'
import { vuetify } from '../resources/js/shared/plugins/vuetify'
import { i18nPlugin } from '../resources/js/shared/plugins/i18n'

// Import Inter font weights, Material Design Icons, and Pixely Design System stylesheets
import '@fontsource/inter/400.css'
import '@fontsource/inter/500.css'
import '@fontsource/inter/600.css'
import '@fontsource/inter/700.css'
import '@mdi/font/css/materialdesignicons.css'
import '../resources/js/shared/styles/design-system.scss'

// Configure global Vue app plugins for Storybook rendering environment
setup((app) => {
  app.use(createPinia())
  app.use(vuetify)
  app.use(i18nPlugin)
})

// Decorate stories to apply the selected Pixely theme (light or dark)
const themeDecorator: Decorator = (story, context) => {
  const theme = context.globals.theme || 'light'
  vuetify.theme.global.name.value = theme === 'dark' ? 'pixelyDark' : 'pixelyLight'
  return story()
}

const preview: Preview = {
  decorators: [themeDecorator],
  parameters: {
    actions: { argTypesRegex: '^on[A-Z].*' },
    controls: {
      matchers: {
        color: /(background|color)$/i,
        date: /Date$/i,
      },
    },
    // Define responsive viewports matching Pixely platform breakpoints
    viewport: {
      viewports: {
        mobile: {
          name: 'Mobile (sm - 640px)',
          styles: { width: '640px', height: '840px' },
        },
        tablet: {
          name: 'Tablet (md - 768px)',
          styles: { width: '768px', height: '1024px' },
        },
        desktop: {
          name: 'Desktop (lg - 1280px)',
          styles: { width: '1280px', height: '900px' },
        },
        widescreen: {
          name: 'Widescreen (2xl - 1536px)',
          styles: { width: '1536px', height: '960px' },
        },
      },
    },
  },
  // Add global toolbar control for theme selection
  globalTypes: {
    theme: {
      name: 'Theme',
      description: 'Global theme for Pixely Design System',
      defaultValue: 'light',
      toolbar: {
        icon: 'circlehollow',
        items: [
          { value: 'light', title: 'Light Theme', icon: 'sun' },
          { value: 'dark', title: 'Dark Theme', icon: 'moon' },
        ],
        showName: true,
      },
    },
  },
}

export default preview
