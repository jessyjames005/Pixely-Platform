<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useEngagementStore } from '../store/engagement.store'
import { PixelyPageHeader, PixelyCard } from '@design-system'

const store = useEngagementStore()
const page = ref(1)

async function load(): Promise<void> {
  await store.loadFavorites(undefined, page.value)
}

async function remove(resourceType: string, resourceId: string): Promise<void> {
  await store.removeFavorite(resourceType, resourceId)
  await load()
}

onMounted(load)
</script>

<template>
  <div class="user-favorites-view">
    <PixelyPageHeader
      :title="$t('core.ui_users.title.favorites', 'Favorites')"
      :description="$t('core.ui_users.msg.resources_you_have_saved_across_pixely', 'Resources you have saved across Pixely.')"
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
      v-if="!store.loading && store.favorites.length === 0"
      accent="core"
    >
      <p class="text-medium-emphasis text-center py-4">{{ $t('core.ui_users.msg.you_have_no_favorites_yet', 'You have no favorites yet.') }}</p>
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
          v-for="favorite in store.favorites"
          :key="favorite.id"
        >
          <template #prepend>
            <v-icon icon="mdi-heart" />
          </template>
          <v-list-item-title>{{ favorite.resource_type }}</v-list-item-title>
          <v-list-item-subtitle>{{ favorite.resource_id }}</v-list-item-subtitle>
          <template #append>
            <v-btn
              variant="text"
              color="error"
              @click="remove(favorite.resource_type, favorite.resource_id)"
            >
              {{ $t('core.ui_users.action.remove', 'Remove') }}
            </v-btn>
          </template>
        </v-list-item>
      </v-list>
    </PixelyCard>

    <div
      v-if="store.favoritePages > 1"
      class="d-flex justify-center mt-6"
    >
      <v-pagination
        v-model="page"
        :length="store.favoritePages"
        @update:model-value="load"
      />
    </div>
  </div>
</template>
