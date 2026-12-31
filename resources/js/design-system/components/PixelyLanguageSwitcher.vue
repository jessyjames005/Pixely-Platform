<script setup lang="ts">
/**
 * Pixely Design System — language switcher shared by every header
 * (public sites, user space, administration).
 *
 * It shows the flag of the active language; hovering or focusing it reveals the
 * language name ("Français", "English") and clicking opens the list. The locale
 * is applied app-wide by the i18n store; parents that want to remember the
 * choice (e.g. in the user's settings) listen to `change`.
 */
import { computed, ref } from 'vue'
import { translate as t } from '@shared/plugins/i18n'
import { PUBLIC_LOCALES, useI18nStore } from '@shared/store/i18n.store'
import PixelyFlag from './PixelyFlag.vue'

const emit = defineEmits<{ change: [code: string] }>()

const i18n = useI18nStore()
const menuOpen = ref(false)

const current = computed(() => PUBLIC_LOCALES.find((locale) => locale.code === i18n.locale) ?? PUBLIC_LOCALES[0])
const buttonLabel = computed(() => `${t('core.profile.preference.locale', 'Language')} : ${current.value.label}`)

async function select(code: string): Promise<void> {
  menuOpen.value = false
  if (code === i18n.locale) return
  try {
    await i18n.setLocale(code)
    emit('change', code)
  } catch {
    // The catalog could not be loaded: keep the current language.
  }
}
</script>

<template>
  <v-menu
    v-model="menuOpen"
    location="bottom end"
  >
    <template #activator="{ props: menuProps }">
      <button
        v-bind="menuProps"
        type="button"
        class="pixely-language-switcher"
        :aria-label="buttonLabel"
        data-testid="public-language-switch"
      >
        <PixelyFlag
          :code="current.code"
          :size="24"
        />
        <v-icon
          icon="mdi-chevron-down"
          size="14"
          aria-hidden="true"
        />
        <v-tooltip
          activator="parent"
          location="bottom"
          :disabled="menuOpen"
          open-delay="150"
        >
          {{ current.label }}
        </v-tooltip>
      </button>
    </template>

    <v-list
      density="compact"
      min-width="170"
    >
      <v-list-item
        v-for="locale in PUBLIC_LOCALES"
        :key="locale.code"
        :active="locale.code === i18n.locale"
        :data-testid="`language-option-${locale.code}`"
        @click="select(locale.code)"
      >
        <template #prepend>
          <PixelyFlag
            :code="locale.code"
            :size="24"
            class="mr-3"
          />
        </template>
        <v-list-item-title>{{ locale.label }}</v-list-item-title>
        <template #append>
          <v-icon
            v-if="locale.code === i18n.locale"
            icon="mdi-check"
            size="small"
          />
        </template>
      </v-list-item>
    </v-list>
  </v-menu>
</template>

<style scoped>
.pixely-language-switcher {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 5px 7px;
  border: 1px solid color-mix(in srgb, currentColor 28%, transparent);
  border-radius: 8px;
  background: transparent;
  color: inherit;
  cursor: pointer;
  transition: background-color 0.15s ease;
}

.pixely-language-switcher:hover,
.pixely-language-switcher:focus-visible {
  background: color-mix(in srgb, currentColor 14%, transparent);
}

.pixely-language-switcher:focus-visible {
  outline: 2px solid currentColor;
  outline-offset: 2px;
}
</style>
