<script setup lang="ts">
// Reusable section frame gives profile settings a consistent SaaS page rhythm.
defineProps<{
  title: string
  subtitle: string
  icon: string
}>()
</script>

<template>
  <v-card
    class="profile-section-card"
    variant="flat"
    role="region"
    :aria-label="title"
  >
    <v-card-item class="profile-section-card__header">
      <template #prepend>
        <v-avatar
          class="profile-section-card__icon"
          size="42"
          rounded="lg"
        >
          <v-icon
            :icon="icon"
            size="21"
            aria-hidden="true"
          />
        </v-avatar>
      </template>

      <template #title>
        <h2 class="profile-section-card__title">
          {{ title }}
        </h2>
      </template>

      <template #subtitle>
        <p class="profile-section-card__subtitle">
          {{ subtitle }}
        </p>
      </template>

      <template #append>
        <div class="profile-section-card__actions">
          <slot name="actions" />
        </div>
      </template>
    </v-card-item>

    <v-divider />

    <v-card-text class="profile-section-card__content">
      <slot />
    </v-card-text>
  </v-card>
</template>
