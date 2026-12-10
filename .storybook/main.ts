import { fileURLToPath, URL } from "node:url";
import type { StorybookConfig } from "@storybook/vue3-vite";

const config: StorybookConfig = {
  stories: [
    "../resources/js/**/*.stories.@(js|jsx|ts|tsx)",
    "../app/**/*.stories.@(js|jsx|ts|tsx)",
  ],
  addons: [
    "@storybook/addon-essentials",
  ],
  framework: {
    name: "@storybook/vue3-vite",
    options: {},
  },
  viteFinal: async (config) => {
    config.resolve = config.resolve || {};
    config.resolve.alias = {
      ...config.resolve.alias,
      "@design-system": fileURLToPath(
        new URL("../resources/js/design-system", import.meta.url),
      ),
      "@shared": fileURLToPath(
        new URL("../resources/js/shared", import.meta.url),
      ),
      "@core/auth": fileURLToPath(
        new URL("../app/Core/Auth/resources/js", import.meta.url),
      ),
      "@core/users": fileURLToPath(
        new URL("../app/Core/Users/resources/js", import.meta.url),
      ),
      "@core/roles": fileURLToPath(
        new URL("../app/Core/Roles/resources/js", import.meta.url),
      ),
      "@core/settings": fileURLToPath(
        new URL("../app/Core/Settings/resources/js", import.meta.url),
      ),
      "@core/websites": fileURLToPath(
        new URL("../app/Core/Websites/Resources/js", import.meta.url),
      ),
      "@extensions/gallery": fileURLToPath(
        new URL("../app/Extensions/Gallery/resources/js", import.meta.url),
      ),
      "@core/extensions": fileURLToPath(
        new URL("../app/Core/Extensions/resources/js", import.meta.url),
      ),
      "@extensions/tuleap": fileURLToPath(
        new URL("../app/Extensions/Tuleap/resources/js", import.meta.url),
      ),
      "@extensions/translations": fileURLToPath(
        new URL("../app/Extensions/Translations/resources/js", import.meta.url),
      ),
      "@extensions/files": fileURLToPath(
        new URL("../app/Extensions/Files/resources/js", import.meta.url),
      ),
      "@extensions/cinema-movie": fileURLToPath(
        new URL("../app/Extensions/CinemaMovie/resources/js", import.meta.url),
      ),
      "@extensions/music": fileURLToPath(
        new URL("../app/Extensions/Music/resources/js", import.meta.url),
      ),
      "@extensions/media-converter": fileURLToPath(
        new URL("../app/Extensions/MediaConverter/resources/js", import.meta.url),
      ),
      "@extensions/lyrics": fileURLToPath(
        new URL("../app/Extensions/Lyrics/resources/js", import.meta.url),
      ),
    };
    return config;
  },
};

export default config;
