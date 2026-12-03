<script setup lang="ts">
import { computed } from 'vue'

const props = withDefaults(
  defineProps<{
    variant?: 'color' | 'white' | 'monochrome'
    size?: string | number
    width?: string | number
    height?: string | number
    alt?: string
  }>(),
  {
    variant: 'color',
    alt: 'Pixely P Symbol',
  },
)

const src = computed(() => {
  switch (props.variant) {
    case 'white':
      return '/brand/logos/pixely-symbol-white.svg'
    case 'monochrome':
      return '/brand/logos/pixely-symbol-monochrome.svg'
    case 'color':
    default:
      return '/brand/logos/pixely-symbol-color.svg'
  }
})

const resolvedWidth = computed(() => props.width ?? props.size ?? 32)
const resolvedHeight = computed(() => props.height ?? props.size ?? 32)
</script>

<template>
  <img
    :src="src"
    :alt="props.alt"
    :width="resolvedWidth"
    :height="resolvedHeight"
    class="pixely-symbol"
  />
</template>

<style scoped>
.pixely-symbol {
  display: inline-block;
  vertical-align: middle;
  max-width: 100%;
  height: auto;
}
</style>
