<script setup lang="ts">
// MediaConverter administration screen — starting skeleton.
import { onMounted } from 'vue'
import { useApi } from '@shared/composables/useApi'
import { useMediaConverterStore } from '../store/media-converter.store'

const store = useMediaConverterStore()
const { loading, error, execute: fetchItems } = useApi(store.fetchItems)

onMounted(() => {
  fetchItems()
})
</script>

<template>
  <div>
    <h1 class="text-h5 mb-4">MediaConverter</h1>

    <v-card>
      <v-card-text>
        <v-alert v-if="error" type="error" density="compact">{{ error.message }}</v-alert>
        <p v-if="loading">{{ $t('media-converter.ui.msg.loading', 'Loading…') }}</p>
        <p v-else-if="store.items.length === 0" class="text-medium-emphasis">{{ $t('media-converter.ui.msg.no_items_yet', 'No items yet.') }}</p>
      </v-card-text>
    </v-card>
  </div>
</template>
