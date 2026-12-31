<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useEngagementStore } from '../store/engagement.store'
import { PixelyPageHeader, PixelyCard } from '@design-system'

const store = useEngagementStore()
const page = ref(1)

async function load(): Promise<void> {
  await store.loadHistory(undefined, page.value)
}

onMounted(load)
</script>

<template>
  <div class="user-history-view">
    <PixelyPageHeader
      :title="$t('core.ui_users.title.history', 'History')"
      :description="$t('core.ui_users.msg.your_recent_activity_across_pixely', 'Your recent activity across Pixely.')"
    />

    <v-progress-linear
      v-if="store.loading"
      indeterminate
      class="mb-4"
    />

    <v-alert
      v-if="store.error"
      type="error"
      class="mb-4"
    >
      {{ store.error }}
    </v-alert>

    <PixelyCard
      v-if="!store.loading && store.history.length === 0"
      accent="core"
    >
      <p class="text-medium-emphasis text-center py-4">{{ $t('core.ui_users.msg.your_history_is_empty', 'Your history is empty.') }}</p>
    </PixelyCard>

    <PixelyCard
      v-else
      accent="core"
    >
      <v-list
        lines="two"
        border
        rounded
      >
        <v-list-item
          v-for="entry in store.history"
          :key="entry.id"
        >
          <template #prepend>
            <v-icon icon="mdi-history" />
          </template>
          <v-list-item-title>{{ entry.action }} — {{ entry.resource_type }}</v-list-item-title>
          <v-list-item-subtitle>{{ entry.resource_id }}</v-list-item-subtitle>
          <template #append>
            <time :datetime="entry.occurred_at">{{ entry.occurred_at }}</time>
          </template>
        </v-list-item>
      </v-list>
    </PixelyCard>

    <div
      v-if="store.historyPages > 1"
      class="d-flex justify-center mt-6"
    >
      <v-pagination
        v-model="page"
        :length="store.historyPages"
        @update:model-value="load"
      />
    </div>
  </div>
</template>
