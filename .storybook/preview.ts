import type { Preview } from '@storybook/vue3'
import { setup } from '@storybook/vue3'
import '@fontsource/inter/400.css'
import '@fontsource/inter/500.css'
import '@fontsource/inter/600.css'
import '@fontsource/inter/700.css'
import '@mdi/font/css/materialdesignicons.css'
import '../resources/js/shared/styles/design-system.scss'
import { resolveEffectiveTheme } from '@design-system'
import { vuetify } from '../resources/js/shared/plugins/vuetify'

setup((app) => {
  app.use(vuetify)
})

const preview: Preview = {
  decorators: [
    (story, context) => {
      // Separate preference and system globals let stories simulate both OS appearances.
      vuetify.theme.global.name.value = resolveEffectiveTheme(
        context.globals.themePreference,
        context.globals.systemColorScheme,
      )

      return {
        components: { story },
        template: '<v-app><story /></v-app>',
      }
    },
  ],
  globalTypes: {
    themePreference: {
      name: 'Theme preference',
      description: 'Select the saved preference used to resolve the active Vuetify theme.',
      defaultValue: 'system',
      toolbar: {
        icon: 'circlehollow',
        items: [
          { value: 'system', title: 'System' },
          { value: 'light', title: 'Light' },
          { value: 'dark', title: 'Dark' },
        ],
        dynamicTitle: true,
      },
    },
    systemColorScheme: {
      name: 'System color scheme',
      description: 'Simulated operating-system appearance when the preference is System.',
      defaultValue: 'light',
      toolbar: {
        icon: 'browser',
        items: [
          { value: 'light', title: 'System light' },
          { value: 'dark', title: 'System dark' },
        ],
        dynamicTitle: true,
      },
    },
  },
  initialGlobals: {
    themePreference: 'system',
    systemColorScheme: 'light',
  },
  parameters: {
    actions: { argTypesRegex: '^on[A-Z].*' },
    controls: {
      matchers: {
        color: /(background|color)$/i,
        date: /Date$/,
      },
    },
  },
}

export default preview
