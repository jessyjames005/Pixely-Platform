<script setup lang="ts">
const props = withDefaults(
  defineProps<{
    size?: string | number
    alt?: string
  }>(),
  {
    alt: 'Pixely Wordmark',
  },
)
</script>

<template>
  <span
    class="pixely-wordmark"
    role="img"
    :aria-label="props.alt"
  >
    Pixely
  </span>
</template>

<style scoped>
.pixely-wordmark {
  font-weight: 700;
  letter-spacing: -0.02em;
  font-family: var(--px-font-family, inherit);
  color: inherit;
  display: inline-block;
}
</style>
