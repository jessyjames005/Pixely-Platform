<script setup lang="ts">
// Loading, error and empty states shared by the account lists.
defineProps<{ loading: boolean; error: boolean; empty: boolean; emptyText: string }>()
const emit = defineEmits<{ retry: [] }>()
</script>

<template>
  <div class="tls">
    <v-progress-linear
      v-if="loading"
      indeterminate
      color="var(--music-accent)"
      class="mb-4"
    />

    <v-alert
      v-if="error && !loading"
      type="error"
      variant="tonal"
      class="mb-4"
    >
      {{ $t('music.ui.account.load_error', 'Impossible de charger vos données pour le moment.') }}
      <template #append>
        <v-btn
          variant="text"
          @click="emit('retry')"
        >
          {{ $t('music.ui.account.retry', 'Réessayer') }}
        </v-btn>
      </template>
    </v-alert>

    <p
      v-else-if="empty && !loading"
      class="tls__empty"
      data-testid="empty-state"
    >
      {{ emptyText }}
    </p>
  </div>
</template>

<style scoped>
.tls__empty {
  margin: 40px 0;
  color: var(--mac-muted);
  text-align: center;
}
</style>
