<script setup lang="ts">
/**
 * PixelyWordmark component.
 * Renders the Pixely wordmark for administration branding and logo lockups.
 * Supports variant prop ('navy' | 'white' | 'auto') for light/dark theme adaptation.
 */
import { computed } from 'vue'
import { useThemePreference } from '@shared/composables/useThemePreference'

const props = withDefaults(
  defineProps<{
    variant?: 'navy' | 'white' | 'auto'
    size?: string | number
    alt?: string
  }>(),
  {
    variant: 'auto',
    alt: 'Pixely Wordmark',
  },
)

const { isDark } = useThemePreference()

const resolvedVariant = computed(() => {
  if (props.variant === 'auto') {
    return isDark.value ? 'white' : 'navy'
  }
  return props.variant
})
</script>

<template>
  <span
    class="pixely-wordmark"
    :class="[`pixely-wordmark--${resolvedVariant}`]"
    role="img"
    :aria-label="props.alt"
    :style="props.size ? { fontSize: typeof props.size === 'number' ? `${props.size}px` : props.size } : {}"
  >
    Pixely
  </span>
</template>

<style scoped>
.pixely-wordmark {
  font-weight: 700;
  letter-spacing: -0.02em;
  font-family: var(--px-font-family, inherit);
  display: inline-block;
  line-height: 1;
}

.pixely-wordmark--navy {
  color: #101B3A;
}

.pixely-wordmark--white {
  color: #FFFFFF;
}
</style>
