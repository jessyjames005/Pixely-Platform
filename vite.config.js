import { fileURLToPath, URL } from "node:url";
import { defineConfig } from "vite";
import vue from "@vitejs/plugin-vue";
import vuetify from "vite-plugin-vuetify";

export default defineConfig(async () => {
  let laravelPlugin = null;
  if (!process.env.STORYBOOK) {
    const laravel = (await import("laravel-vite-plugin")).default;
    laravelPlugin = laravel({
      input: ["resources/css/app.css", "resources/js/app.ts"],
      refresh: true,
    });
  }

  return {
    plugins: [
      laravelPlugin,
      vue(),
      vuetify({ autoImport: true }),
    ].filter(Boolean),
    resolve: {
      alias: {
        "@design-system": fileURLToPath(
          new URL("./resources/js/design-system", import.meta.url),
        ),
        "@shared": fileURLToPath(
          new URL("./resources/js/shared", import.meta.url),
        ),
        "@core/auth": fileURLToPath(
          new URL("./app/Core/Auth/resources/js", import.meta.url),
        ),
        "@core/users": fileURLToPath(
          new URL("./app/Core/Users/resources/js", import.meta.url),
        ),
        "@core/roles": fileURLToPath(
          new URL("./app/Core/Roles/resources/js", import.meta.url),
        ),
        "@core/settings": fileURLToPath(
          new URL("./app/Core/Settings/resources/js", import.meta.url),
        ),
        "@core/websites": fileURLToPath(
          new URL("./app/Core/Websites/Resources/js", import.meta.url),
        ),
        "@extensions/gallery": fileURLToPath(
          new URL("./app/Extensions/Gallery/resources/js", import.meta.url),
        ),
        "@core/extensions": fileURLToPath(
          new URL("./app/Core/Extensions/resources/js", import.meta.url),
        ),
        "@extensions/tuleap": fileURLToPath(
          new URL("./app/Extensions/Tuleap/resources/js", import.meta.url),
        ),
        "@extensions/translations": fileURLToPath(
          new URL("./app/Extensions/Translations/resources/js", import.meta.url),
        ),
        "@extensions/files": fileURLToPath(
          new URL("./app/Extensions/Files/resources/js", import.meta.url),
        ),
        "@extensions/cinema-movie": fileURLToPath(
          new URL("./app/Extensions/CinemaMovie/resources/js", import.meta.url),
        ),
        "@extensions/music": fileURLToPath(
          new URL("./app/Extensions/Music/resources/js", import.meta.url),
        ),
        "@extensions/media-converter": fileURLToPath(
          new URL("./app/Extensions/MediaConverter/resources/js", import.meta.url),
        ),
        "@extensions/lyrics": fileURLToPath(
          new URL("./app/Extensions/Lyrics/resources/js", import.meta.url),
        ),
      },
    },
    server: {
      host: "0.0.0.0",
      port: 5173,
      strictPort: true,
      origin: "http://localhost:5173",
      // The Laravel app is served by nginx on :8080 in Docker while Vite serves
      // assets on :5173. Allow the app origin to load cross-origin dev assets.
      cors: {
        origin: [
          "http://localhost",
          "http://127.0.0.1",
          "http://localhost:8080",
          "http://127.0.0.1:8080",
          "http://localhost:5173",
          "http://127.0.0.1:5173",
        ],
      },

      watch: {
        ignored: ["**/storage/framework/views/**"],
      },
    },
    test: {
      environment: "happy-dom",
      globals: true,
      include: ["resources/js/**/*.test.ts", "app/**/resources/js/**/*.test.ts"],
      // Vuetify ships CSS imports that Node cannot load: let Vite process the package
      // so component tests can mount real Vuetify components.
      server: { deps: { inline: ["vuetify"] } },
    },
  };
});
