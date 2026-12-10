import type { Preview } from "@storybook/vue3";
import { setup } from "@storybook/vue3";
import { createPinia } from "pinia";
import { vuetify } from "../resources/js/shared/plugins/vuetify";
import { i18nPlugin } from "../resources/js/shared/plugins/i18n";
import "@fontsource/inter/400.css";
import "@fontsource/inter/500.css";
import "@fontsource/inter/600.css";
import "@fontsource/inter/700.css";
import "@mdi/font/css/materialdesignicons.css";
import "../resources/js/shared/styles/design-system.scss";

setup((app) => {
  app.use(createPinia());
  app.use(vuetify);
  app.use(i18nPlugin);
});

const preview: Preview = {
  parameters: {
    actions: { argTypesRegex: "^on[A-Z].*" },
    controls: {
      matchers: {
        color: /(background|color)$/i,
        date: /Date$/,
      },
    },
    backgrounds: {
      default: 'light',
      values: [
        { name: 'light', value: '#f8fafc' },
        { name: 'dark', value: '#0f172a' },
      ],
    },
    viewport: {
      viewports: {
        mobile: {
          name: 'Mobile (375px)',
          styles: { width: '375px', height: '667px' },
        },
        tablet: {
          name: 'Tablet (768px)',
          styles: { width: '768px', height: '1024px' },
        },
        desktop: {
          name: 'Desktop (1440px)',
          styles: { width: '1440px', height: '900px' },
        },
      },
    },
  },
  globalTypes: {
    theme: {
      name: 'Theme',
      description: 'Global theme for Pixely Design System',
      defaultValue: 'pixelyLight',
      toolbar: {
        icon: 'circlehollow',
        items: [
          { value: 'pixelyLight', title: 'Light Theme' },
          { value: 'pixelyDark', title: 'Dark Theme' },
        ],
        showName: true,
      },
    },
  },
  decorators: [
    (story, context) => {
      const theme = context.globals.theme || 'pixelyLight';
      if (vuetify && vuetify.theme) {
        vuetify.theme.global.name.value = theme;
      }
      return {
        components: { story },
        template: '<v-app><div class="pa-4"><story /></div></v-app>',
      };
    },
  ],
};

export default preview;
