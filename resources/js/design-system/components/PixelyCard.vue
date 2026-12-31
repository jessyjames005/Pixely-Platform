<script setup lang="ts">
import { computed } from 'vue'
import type { PixelyCardProps } from './props'
import { extensionAccents } from '../tokens/design-tokens'

const props = withDefaults(
  defineProps<PixelyCardProps>(),
  {
    accent: 'none',
  }
)

const cardStyle = computed(() => {
  const base = {
    borderRadius: 'var(--px-radius-lg)',
    padding: '24px',
    backgroundColor: 'rgb(var(--v-theme-surface))',
    position: 'relative' as const,
    overflow: 'hidden',
  }

  if (props.accent !== 'none') {
    return {
      ...base,
      background: `
        radial-gradient(circle at 100% 0, color-mix(in srgb, rgb(var(--v-theme-primary)) 10%, transparent), transparent 14rem),
        rgb(var(--v-theme-surface))
      `,
    }
  }

  return base
})

const accentGradient = computed(() => {
  if (props.accent === 'none') return ''

  if (props.accent === 'core') {
    return 'linear-gradient(90deg, rgb(var(--v-theme-primary)), rgb(var(--v-theme-info)) 72%, rgb(var(--v-theme-primary-light)))'
  }

  if (props.accent === 'extension' && props.extension) {
    const ext = props.extension
    const extObj = extensionAccents.light[ext as keyof typeof extensionAccents.light]
    if (extObj) {
      return `linear-gradient(90deg, ${extObj.primary}, ${extObj.accent} 72%, ${extObj.secondary})`
    }
    return 'linear-gradient(90deg, rgb(var(--v-theme-primary)), rgb(var(--v-theme-info)) 72%, rgb(var(--v-theme-primary-light)))'
  }

  if (props.accent === 'custom' && props.customAccent) {
    return props.customAccent
  }

  return ''
})
</script>

<template>
  <v-card
    class="pixely-card"
    :style="cardStyle"
    elevation="0"
    border
  >
    <div
      v-if="accent !== 'none' && accentGradient"
      class="pixely-card__accent"
      :style="{
        position: 'absolute',
        top: 0,
        left: 0,
        right: 0,
        height: '3px',
        background: accentGradient,
        zIndex: 1,
      }"
      aria-hidden="true"
    />

    <header
      v-if="heading || title || subtitle"
      class="mb-4"
    >
      <div
        v-if="heading"
        class="text-caption text-medium-emphasis text-uppercase mb-1"
      >
        {{ heading }}
      </div>
      <div
        v-if="title"
        class="text-h6 font-weight-bold"
      >
        {{ title }}
      </div>
      <div
        v-if="subtitle"
        class="text-body-2 text-medium-emphasis"
      >
        {{ subtitle }}
      </div>
    </header>

    <p
      v-if="description"
      class="text-body-2 text-medium-emphasis mb-4"
    >
      {{ description }}
    </p>

    <slot name="header" />
    <slot />

    <div v-if="$slots.actions" class="mt-4">
      <slot name="actions" />
    </div>
  </v-card>
</template>
