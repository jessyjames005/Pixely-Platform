<script setup lang="ts">
/**
 * Pixely Design System — country flag as inline SVG.
 *
 * Emoji flags are not drawn by Windows (they fall back to the letters "FR"),
 * so the language switcher uses real vector flags that look the same everywhere.
 */
import { computed, useId } from 'vue'

const props = withDefaults(
  defineProps<{
    /** Locale code: "fr", "en" (any other code falls back to a globe). */
    code: string
    /** Rendered width in px, the height follows the 3:2 ratio. */
    size?: number
  }>(),
  { size: 24 },
)

const uid = useId()
const clipId = computed(() => `pixely-flag-${uid}`)
const height = computed(() => Math.round((props.size * 2) / 3))
const normalized = computed(() => props.code.toLowerCase())
</script>

<template>
  <svg
    v-if="normalized === 'fr'"
    class="pixely-flag"
    xmlns="http://www.w3.org/2000/svg"
    viewBox="0 0 3 2"
    :width="size"
    :height="height"
    aria-hidden="true"
    focusable="false"
  >
    <rect
      width="1"
      height="2"
      fill="#0055A4"
    />
    <rect
      x="1"
      width="1"
      height="2"
      fill="#FFFFFF"
    />
    <rect
      x="2"
      width="1"
      height="2"
      fill="#EF4135"
    />
  </svg>

  <svg
    v-else-if="normalized === 'en'"
    class="pixely-flag"
    xmlns="http://www.w3.org/2000/svg"
    viewBox="0 0 60 40"
    :width="size"
    :height="height"
    aria-hidden="true"
    focusable="false"
  >
    <defs>
      <clipPath :id="`${clipId}-frame`">
        <rect
          width="60"
          height="40"
        />
      </clipPath>
      <clipPath :id="`${clipId}-diagonals`">
        <path d="M30,20 h30 v20 z v20 h-30 z h-30 v-20 z v-20 h30 z" />
      </clipPath>
    </defs>
    <g :clip-path="`url(#${clipId}-frame)`">
      <rect
        width="60"
        height="40"
        fill="#012169"
      />
      <path
        d="M0,0 L60,40 M60,0 L0,40"
        stroke="#FFFFFF"
        stroke-width="8"
      />
      <path
        d="M0,0 L60,40 M60,0 L0,40"
        :clip-path="`url(#${clipId}-diagonals)`"
        stroke="#C8102E"
        stroke-width="5"
      />
      <path
        d="M30,0 v40 M0,20 h60"
        stroke="#FFFFFF"
        stroke-width="13"
      />
      <path
        d="M30,0 v40 M0,20 h60"
        stroke="#C8102E"
        stroke-width="8"
      />
    </g>
  </svg>

  <v-icon
    v-else
    class="pixely-flag"
    icon="mdi-earth"
    :size="size"
    aria-hidden="true"
  />
</template>

<style scoped>
.pixely-flag {
  display: inline-block;
  flex: none;
  border-radius: 3px;
  box-shadow: 0 0 0 1px rgba(0, 0, 0, 0.18);
  vertical-align: middle;
}
</style>
