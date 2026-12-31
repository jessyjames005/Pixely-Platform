<script setup lang="ts">
// MediaConverter administration screen — starting skeleton.
import { onMounted } from 'vue'
import { useApi } from '@shared/composables/useApi'
import { useMediaConverterStore } from '../store/media-converter.store'
import { PixelyPageHeader, PixelyCard, PixelyEmptyState } from '@design-system'

const store = useMediaConverterStore()
const { loading, error, execute: fetchItems } = useApi(store.fetchItems)

onMounted(() => {
  fetchItems()
})
</script>

<template>
  <div>
    <PixelyPageHeader
      title="Media Converter"
      subtitle="Convert audio and video assets across formats."
    />

    <PixelyCard
      accent="extension"
      extension="mediaConverter"
    >
      <v-alert v-if="error" type="error" density="compact" class="mb-4">{{ error.message }}</v-alert>
      <div v-if="loading" class="text-center py-6 text-medium-emphasis">
        {{ $t('media-converter.ui.msg.loading', 'Loading…') }}
      </div>
      <PixelyEmptyState
        v-else-if="store.items.length === 0"
        icon="mdi-video-box"
        :title="$t('media-converter.ui.msg.no_items_yet', 'No items yet.')"
      />
    </PixelyCard>
  </div>
</template>
