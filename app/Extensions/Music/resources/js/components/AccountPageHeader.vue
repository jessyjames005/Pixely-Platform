<script setup lang="ts">
// Title block shared by the pages of the Pixely Music account.
defineProps<{ title: string; subtitle?: string }>()
</script>

<template>
  <header class="aph">
    <div class="aph__text">
      <h1 class="aph__title">
        {{ title }}
      </h1>
      <p
        v-if="subtitle"
        class="aph__subtitle"
      >
        {{ subtitle }}
      </p>
    </div>
    <div class="aph__actions">
      <slot name="actions" />
    </div>
  </header>
</template>

<style scoped>
.aph {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 20px;
}

.aph__title {
  margin: 0;
  font-size: 1.9rem;
  font-weight: 700;
  letter-spacing: -0.01em;
}

.aph__subtitle {
  margin: 4px 0 0;
  color: var(--mac-muted);
}

.aph__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}
</style>
