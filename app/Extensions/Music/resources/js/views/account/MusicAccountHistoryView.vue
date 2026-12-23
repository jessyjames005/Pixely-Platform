<script setup lang="ts">
/**
 * Listening history: what was played and when, with a one-click replay.
 */
import { computed, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { useEngagementStore } from '@core/users/store/engagement.store'
import { useI18nStore } from '@shared/store/i18n.store'
import { fetchTrackMeta, type TrackMeta } from '../../composables/useTrackMeta'
import { formatDateTime, needsMeta, playTrackLink, toTrackRow } from '../../utils/accountTracks'
import AccountPageHeader from '../../components/AccountPageHeader.vue'
import MusicTrackRow from '../../components/MusicTrackRow.vue'
import TrackListStates from '../../components/TrackListStates.vue'

const RESOURCE_TYPE = 'music.track'

const router = useRouter()
const engagement = useEngagementStore()
const i18n = useI18nStore()

const page = ref(1)
const resolved = ref<Record<string, TrackMeta>>({})
const failed = ref(false)
const loading = ref(false)

const entries = computed(() =>
  engagement.history.map((entry) => ({
    key: entry.id,
    row: toTrackRow(entry.resource_id, entry.metadata, resolved.value[entry.resource_id]),
    playedAt: formatDateTime(entry.occurred_at, i18n.locale),
  })),
)

async function load(): Promise<void> {
  loading.value = true
  failed.value = false
  await engagement.loadHistory(RESOURCE_TYPE, page.value)
  failed.value = engagement.error !== null
  loading.value = false

  const incomplete = engagement.history.filter((entry) => needsMeta(entry.metadata, entry.resource_id)).map((entry) => entry.resource_id)
  if (incomplete.length > 0) {
    resolved.value = { ...resolved.value, ...(await fetchTrackMeta(incomplete)) }
  }
}

watch(page, load)
onMounted(load)
</script>

<template>
  <section data-testid="account-history">
    <AccountPageHeader
      :title="$t('music.ui.account.history', 'Historique')"
      :subtitle="$t('music.ui.account.history_subtitle', 'Les titres que vous avez écoutés récemment.')"
    />

    <TrackListStates
      :loading="loading"
      :error="failed"
      :empty="entries.length === 0"
      :empty-text="$t('music.ui.account.empty_history', 'Votre historique est vide. Lancez un titre sur le site pour le retrouver ici.')"
      @retry="load"
    />

    <div v-if="entries.length > 0">
      <MusicTrackRow
        v-for="entry in entries"
        :key="entry.key"
        :row="entry.row"
        @play="router.push(playTrackLink(entry.row.id))"
      >
        <template #meta>
          <span v-if="entry.playedAt"> · {{ $t('music.ui.account.played_at', 'Écouté le :date', { date: entry.playedAt }) }}</span>
        </template>
      </MusicTrackRow>
    </div>

    <v-pagination
      v-if="engagement.historyPages > 1"
      v-model="page"
      :length="engagement.historyPages"
      class="mt-6"
      density="comfortable"
    />
  </section>
</template>
