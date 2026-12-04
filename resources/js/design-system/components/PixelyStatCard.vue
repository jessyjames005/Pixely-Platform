<script setup lang="ts">
import { computed } from 'vue'
import type { PixelyStatCardProps } from './props'

const props = withDefaults(
  defineProps<PixelyStatCardProps>(),
  {
    icon: 'mdi-chart-line',
    iconColor: 'primary',
    iconBackground: 'rgb(var(--v-theme-primary-light))',
    trendDirection: 'up',
  },
)

const trendColor = computed(() => {
  if (props.trendDirection === 'down') return 'rgb(var(--v-theme-error))'
  if (props.trendDirection === 'flat') return 'rgb(var(--v-theme-on-surface-variant))'
  return 'rgb(var(--v-theme-success))'
})

const trendBackground = computed(() => `color-mix(in srgb, ${trendColor.value} 12%, transparent)`)

const cardStyle = {
  borderRadius: 'var(--px-radius-lg)',
  padding: '24px',
  backgroundColor: 'rgb(var(--v-theme-surface))',
}

const trendIcon = computed(() => {
  if (props.trendDirection === 'down') return 'mdi-arrow-down'
  if (props.trendDirection === 'flat') return 'mdi-minus'
  return 'mdi-arrow-up'
})
</script>

<template>
  <v-card
    class="pixely-stat-card"
    :style="cardStyle"
    elevation="0"
    border
  >
    <div class="d-flex align-start justify-space-between mb-3">
      <span class="text-caption text-medium-emphasis">{{ label }}</span>
      <v-chip
        v-if="trend"
        size="x-small"
        variant="flat"
        :style="{
          backgroundColor: trendBackground,
          color: 'rgb(var(--v-theme-on-surface))',
          fontWeight: 600,
        }"
      >
        <v-icon
          :icon="trendIcon"
          :color="trendColor"
          size="12"
          start
        />
        {{ trend }}
      </v-chip>
    </div>

    <div class="d-flex align-center ga-3">
      <v-avatar
        rounded="lg"
        size="44"
        :style="{ backgroundColor: iconBackground }"
      >
        <v-icon
          :icon="icon"
          :color="iconColor"
        />
      </v-avatar>
      <div>
        <div class="text-h6 font-weight-bold">
          {{ value }}
        </div>
        <div
          v-if="hint"
          class="text-caption text-medium-emphasis"
        >
          {{ hint }}
        </div>
      </div>
    </div>
  </v-card>
</template>
