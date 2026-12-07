<script setup lang="ts">
import { computed } from 'vue'

const props = withDefaults(
  defineProps<{
    variant?: 'color' | 'dark-background' | 'white' | 'monochrome'
    size?: string | number
    width?: string | number
    height?: string | number
    alt?: string
  }>(),
  {
    variant: 'color',
    alt: 'Pixely Platform Logo',
  },
)

const src = computed(() => {
  switch (props.variant) {
    case 'dark-background':
      // The version query refreshes browsers that cached the former SVG with an opaque backdrop.
      return '/brand/logos/pixely-logo-dark-background.svg?v=transparent-2'
    case 'white':
      return '/brand/logos/pixely-logo-white.svg?v=transparent-2'
    case 'monochrome':
      return '/brand/logos/pixely-logo-monochrome.svg'
    case 'color':
    default:
      return '/brand/logos/pixely-logo-color.svg'
  }
})

const resolvedWidth = computed(() => props.width ?? props.size)
const resolvedHeight = computed(() => props.height ?? props.size)
</script>

<template>
  <img
    :src="src"
    :alt="props.alt"
    :width="resolvedWidth"
    :height="resolvedHeight"
    class="pixely-logo"
  >
</template>

<style scoped>
.pixely-logo {
  display: inline-block;
  vertical-align: middle;
  max-width: 100%;
  height: auto;
}
</style>
