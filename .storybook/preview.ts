import type { Preview } from '@storybook/vue3'
import { setup } from '@storybook/vue3'
import '@fontsource/inter/400.css'
import '@fontsource/inter/500.css'
import '@fontsource/inter/600.css'
import '@fontsource/inter/700.css'
import '@mdi/font/css/materialdesignicons.css'
import '../resources/js/shared/styles/design-system.scss'
import { vuetify } from '../resources/js/shared/plugins/vuetify'

setup((app) => {
  app.use(vuetify)
})

const preview: Preview = {
  decorators: [
    (story) => ({
      components: { story },
      template: '<v-app><story /></v-app>',
    }),
  ],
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
