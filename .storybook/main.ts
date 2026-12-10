import type { StorybookConfig } from '@storybook/vue3-vite'
import { fileURLToPath, URL } from 'node:url'
import { mergeConfig } from 'vite'

const config: StorybookConfig = {
  stories: [
    '../resources/js/**/*.stories.@(js|jsx|ts|tsx)',
    '../app/Extensions/**/resources/js/**/*.stories.@(js|jsx|ts|tsx)',
  ],
  // Serve source brand files at the same URL path used by the application.
  staticDirs: [
    { from: '../public/brand', to: '/brand' },
  ],
  addons: [
    '@storybook/addon-essentials',
  ],
  framework: {
    name: '@storybook/vue3-vite',
    options: {},
  },
  // Keep the public component import path aligned with Vite and TypeScript.
  viteFinal: async (config) => mergeConfig(config, {
    resolve: {
      alias: {
        '@design-system': fileURLToPath(new URL('../resources/js/design-system', import.meta.url)),
      },
    },
  }),
  docs: {},
}

export default config
