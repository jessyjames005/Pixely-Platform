<script setup lang="ts">
/**
 * Favorites of the listener: cover, title, artist, year and duration, with
 * search, sorting and one-click playback on the public site.
 */
import { computed, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { useEngagementStore } from '@core/users/store/engagement.store'
import { translate as t } from '@shared/plugins/i18n'
import { useNotify } from '@shared/composables/useNotify'
import { fetchTrackMeta, type TrackMeta } from '../../composables/useTrackMeta'
import {
  filterRows,
  needsMeta,
  playTrackLink,
  sortRows,
  toTrackRow,
  type TrackRow,
  type TrackSort,
} from '../../utils/accountTracks'
import AccountPageHeader from '../../components/AccountPageHeader.vue'
import MusicTrackRow from '../../components/MusicTrackRow.vue'
import TrackListStates from '../../components/TrackListStates.vue'

const RESOURCE_TYPE = 'music.track'

const router = useRouter()
const notify = useNotify()
const engagement = useEngagementStore()

const page = ref(1)
const query = ref('')
const sort = ref<TrackSort>('recent')
const resolved = ref<Record<string, TrackMeta>>({})
const failed = ref(false)
const loading = ref(false)

const sortOptions = computed<Array<{ value: TrackSort; title: string }>>(() => [
  { value: 'recent', title: t('music.ui.account.sort_recent', 'Ajoutés récemment') },
  { value: 'title', title: t('music.ui.account.sort_title', 'Titre') },
  { value: 'artist', title: t('music.ui.account.sort_artist', 'Artiste') },
  { value: 'year', title: t('music.ui.account.sort_year', 'Année') },
])

const allRows = computed<TrackRow[]>(() =>
  engagement.favorites.map((favorite) => toTrackRow(favorite.resource_id, favorite.metadata, resolved.value[favorite.resource_id])),
)
const rows = computed(() => sortRows(filterRows(allRows.value, query.value), sort.value))

async function load(): Promise<void> {
  loading.value = true
  failed.value = false
  await engagement.loadFavorites(RESOURCE_TYPE, page.value)
  failed.value = engagement.error !== null
  loading.value = false

  // Older favorites were saved with a title only: complete them for display.
  const incomplete = engagement.favorites.filter((favorite) => needsMeta(favorite.metadata, favorite.resource_id)).map((favorite) => favorite.resource_id)
  if (incomplete.length > 0) {
    resolved.value = { ...resolved.value, ...(await fetchTrackMeta(incomplete)) }
  }
}

async function remove(row: TrackRow): Promise<void> {
  try {
    await engagement.removeFavorite(RESOURCE_TYPE, row.id)
    notify.success(t('music.ui.account.favorite_removed', 'Retiré de vos favoris.'))
  } catch {
    notify.error(t('music.ui.account.action_failed', 'Action impossible pour le moment. Réessayez.'))
  }
}

watch(page, load)
onMounted(load)
</script>

<template>
  <section data-testid="account-favorites">
    <AccountPageHeader
      :title="$t('music.ui.account.favorites', 'Favoris')"
      :subtitle="$t('music.ui.account.favorites_subtitle', 'Les titres que vous avez aimés.')"
    >
      <template #actions>
        <v-text-field
          v-model="query"
          :label="$t('music.ui.account.search_placeholder', 'Rechercher un titre ou un artiste')"
          prepend-inner-icon="mdi-magnify"
          density="compact"
          variant="outlined"
          hide-details
          clearable
          style="min-width: 260px"
        />
        <v-select
          v-model="sort"
          :items="sortOptions"
          item-title="title"
          item-value="value"
          :label="$t('music.ui.account.sort_label', 'Trier par')"
          density="compact"
          variant="outlined"
          hide-details
          style="min-width: 190px"
        />
      </template>
    </AccountPageHeader>

    <TrackListStates
      :loading="loading"
      :error="failed"
      :empty="rows.length === 0"
      :empty-text="query
        ? $t('music.ui.account.no_match', 'Aucun titre ne correspond à votre recherche.')
        : $t('music.ui.account.empty_favorites', 'Vous n\'avez pas encore de favoris. Ajoutez-en depuis le site avec le menu ⋮ ou le cœur du lecteur.')"
      @retry="load"
    />

    <div
      v-if="rows.length > 0"
      class="favorites-list"
    >
      <MusicTrackRow
        v-for="row in rows"
        :key="row.id"
        :row="row"
        @play="router.push(playTrackLink(row.id))"
      >
        <template #actions>
          <v-btn
            icon
            variant="text"
            size="small"
            :aria-label="`${$t('music.ui.account.remove', 'Retirer')} : ${row.title}`"
            @click="remove(row)"
          >
            <v-icon
              icon="mdi-heart-broken-outline"
              size="20"
            />
          </v-btn>
        </template>
      </MusicTrackRow>
    </div>

    <v-pagination
      v-if="engagement.favoritePages > 1"
      v-model="page"
      :length="engagement.favoritePages"
      class="mt-6"
      density="comfortable"
    />
  </section>
</template>
