/**
 * Storybook Main Configuration for Pixely Platform.
 * 
 * Configures story discovery, Storybook vue3-vite framework, essential and accessibility addons,
 * and Vite alias / plugin resolution matching the application's build setup.
 */
import type { StorybookConfig } from '@storybook/vue3-vite'
import { mergeConfig } from 'vite'
import vuetify from 'vite-plugin-vuetify'
import { fileURLToPath, URL } from 'node:url'

const config: StorybookConfig = {
  // Discover stories across Design System components and extension components
  stories: [
    '../resources/js/**/*.stories.@(ts|tsx|js|jsx)',
    '../app/**/*.stories.@(ts|tsx|js|jsx)',
  ],
  addons: ['@storybook/addon-essentials', '@storybook/addon-a11y'],
  framework: {
    name: '@storybook/vue3-vite',
    options: {},
  },
  async viteFinal(config) {
    return mergeConfig(config, {
      base: process.env.STORYBOOK_BASE || (process.env.GITHUB_ACTIONS ? '/Pixely-Platform/' : '/'),
      plugins: [
        vuetify({ autoImport: true }),
      ],
      resolve: {
        alias: {
          '@design-system': fileURLToPath(new URL('../resources/js/design-system', import.meta.url)),
          '@shared': fileURLToPath(new URL('../resources/js/shared', import.meta.url)),
          '@core/auth': fileURLToPath(new URL('../app/Core/Auth/resources/js', import.meta.url)),
          '@core/users': fileURLToPath(new URL('../app/Core/Users/resources/js', import.meta.url)),
          '@core/roles': fileURLToPath(new URL('../app/Core/Roles/resources/js', import.meta.url)),
          '@core/settings': fileURLToPath(new URL('../app/Core/Settings/resources/js', import.meta.url)),
          '@core/websites': fileURLToPath(new URL('../app/Core/Websites/Resources/js', import.meta.url)),
          '@core/extensions': fileURLToPath(new URL('../app/Core/Extensions/resources/js', import.meta.url)),
          '@extensions/gallery': fileURLToPath(new URL('../app/Extensions/Gallery/resources/js', import.meta.url)),
          '@extensions/tuleap': fileURLToPath(new URL('../app/Extensions/Tuleap/resources/js', import.meta.url)),
          '@extensions/translations': fileURLToPath(new URL('../app/Extensions/Translations/resources/js', import.meta.url)),
          '@extensions/files': fileURLToPath(new URL('../app/Extensions/Files/resources/js', import.meta.url)),
          '@extensions/cinema-movie': fileURLToPath(new URL('../app/Extensions/CinemaMovie/resources/js', import.meta.url)),
          '@extensions/music': fileURLToPath(new URL('../app/Extensions/Music/resources/js', import.meta.url)),
          '@extensions/media-converter': fileURLToPath(new URL('../app/Extensions/MediaConverter/resources/js', import.meta.url)),
          '@extensions/lyrics': fileURLToPath(new URL('../app/Extensions/Lyrics/resources/js', import.meta.url)),
        },
      },
    })
  },
}

export default config
