<script setup lang="ts">
/**
 * One personal playlist: its tracks (with duration and year), playback on the
 * public site, renaming, removing tracks and deleting the playlist.
 */
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { translate as t } from '@shared/plugins/i18n'
import { useNotify } from '@shared/composables/useNotify'
import { usePersonalPlaylists, type PlaylistDetail, type PlaylistItem } from '../../composables/usePersonalPlaylists'
import { fetchTrackMeta, type TrackMeta } from '../../composables/useTrackMeta'
import { playPlaylistLink, playTrackLink, toTrackRow, type TrackRow } from '../../utils/accountTracks'
import AccountPageHeader from '../../components/AccountPageHeader.vue'
import MusicTrackRow from '../../components/MusicTrackRow.vue'
import TrackListStates from '../../components/TrackListStates.vue'

const route = useRoute()
const router = useRouter()
const notify = useNotify()
const lists = usePersonalPlaylists()

const playlistId = computed(() => Number(route.params.id))
const detail = ref<PlaylistDetail | null>(null)
const resolved = ref<Record<string, TrackMeta>>({})
const loading = ref(false)
const failed = ref(false)
const renameDialog = reactive({ open: false, name: '', saving: false })
const deleteDialog = reactive({ open: false, saving: false })

const rows = computed<Array<{ item: PlaylistItem; row: TrackRow }>>(() =>
  (detail.value?.items ?? []).map((item) => ({
    item,
    row: toTrackRow(
      item.youtube_video_id,
      { title: item.title, artist: item.artist, duration_ms: item.duration_ms, artwork_url: item.artwork_url },
      resolved.value[item.youtube_video_id],
    ),
  })),
)

async function load(): Promise<void> {
  loading.value = true
  failed.value = false
  try {
    detail.value = await lists.open(playlistId.value)
    // Playlist items carry no year: resolve it (and any missing length) for display.
    resolved.value = await fetchTrackMeta(detail.value.items.map((item) => item.youtube_video_id))
  } catch {
    failed.value = true
  } finally {
    loading.value = false
  }
}

function openRename(): void {
  renameDialog.name = detail.value?.name ?? ''
  renameDialog.open = true
}

async function saveRename(): Promise<void> {
  const name = renameDialog.name.trim()
  if (!name || !detail.value || renameDialog.saving) return
  renameDialog.saving = true
  try {
    const updated = await lists.rename(detail.value.id, name)
    detail.value = { ...detail.value, name: updated.name }
    renameDialog.open = false
  } catch {
    notify.error(t('music.ui.account.action_failed', 'Action impossible pour le moment. Réessayez.'))
  } finally {
    renameDialog.saving = false
  }
}

async function removeItem(item: PlaylistItem): Promise<void> {
  if (!detail.value) return
  try {
    await lists.removeItem(detail.value.id, item.id)
    detail.value = {
      ...detail.value,
      items: detail.value.items.filter((entry) => entry.id !== item.id),
      items_count: detail.value.items_count - 1,
    }
    notify.success(t('music.ui.msg.removed_from_playlist', 'Retiré de la playlist.'))
  } catch {
    notify.error(t('music.ui.account.action_failed', 'Action impossible pour le moment. Réessayez.'))
  }
}

async function confirmDelete(): Promise<void> {
  if (!detail.value || deleteDialog.saving) return
  deleteDialog.saving = true
  try {
    await lists.remove(detail.value.id)
    deleteDialog.open = false
    notify.success(t('music.ui.msg.playlist_deleted', 'Playlist supprimée.'))
    await router.push('/pixely-music/account/playlists')
  } catch {
    notify.error(t('music.ui.account.action_failed', 'Action impossible pour le moment. Réessayez.'))
  } finally {
    deleteDialog.saving = false
  }
}

onMounted(load)
</script>

<template>
  <section data-testid="account-playlist">
    <RouterLink
      to="/pixely-music/account/playlists"
      class="back-link"
    >
      <v-icon
        icon="mdi-arrow-left"
        size="18"
      />
      {{ $t('music.ui.account.playlists', 'Playlists') }}
    </RouterLink>

    <AccountPageHeader
      :title="detail?.name ?? ''"
      :subtitle="detail ? $t('music.ui.msg.count_tracks', ':count titres', { count: detail.items_count }) : undefined"
    >
      <template #actions>
        <v-btn
          class="mac-accent-btn"
          variant="flat"
          prepend-icon="mdi-play"
          :disabled="!detail || detail.items_count === 0"
          @click="router.push(playPlaylistLink(playlistId))"
        >
          {{ $t('music.ui.account.play', 'Lire') }}
        </v-btn>
        <v-btn
          variant="outlined"
          prepend-icon="mdi-pencil-outline"
          :disabled="!detail"
          @click="openRename"
        >
          {{ $t('music.ui.account.rename', 'Renommer') }}
        </v-btn>
        <v-btn
          variant="outlined"
          color="error"
          prepend-icon="mdi-delete-outline"
          :disabled="!detail"
          @click="deleteDialog.open = true"
        >
          {{ $t('music.ui.action.delete_playlist', 'Supprimer la playlist') }}
        </v-btn>
      </template>
    </AccountPageHeader>

    <TrackListStates
      :loading="loading"
      :error="failed"
      :empty="Boolean(detail) && rows.length === 0"
      :empty-text="$t('music.ui.account.empty_playlist', 'Cette playlist est vide. Ajoutez-y des titres depuis le menu ⋮ du site.')"
      @retry="load"
    />

    <div v-if="rows.length > 0">
      <MusicTrackRow
        v-for="entry in rows"
        :key="entry.item.id"
        :row="entry.row"
        @play="router.push(playTrackLink(entry.row.id))"
      >
        <template #actions>
          <v-btn
            icon
            variant="text"
            size="small"
            :aria-label="`${$t('music.ui.account.remove', 'Retirer')} : ${entry.row.title}`"
            @click="removeItem(entry.item)"
          >
            <v-icon
              icon="mdi-playlist-remove"
              size="20"
            />
          </v-btn>
        </template>
      </MusicTrackRow>
    </div>

    <v-dialog
      v-model="renameDialog.open"
      max-width="420"
    >
      <v-card class="pa-4">
        <v-card-title>{{ $t('music.ui.account.rename', 'Renommer') }}</v-card-title>
        <v-card-text>
          <v-text-field
            v-model="renameDialog.name"
            maxlength="100"
            variant="outlined"
            density="compact"
            hide-details
            autofocus
            @keyup.enter="saveRename"
          />
        </v-card-text>
        <v-card-actions class="justify-end">
          <v-btn
            variant="text"
            @click="renameDialog.open = false"
          >
            {{ $t('music.ui.action.cancel', 'Annuler') }}
          </v-btn>
          <v-btn
            class="mac-accent-btn"
            variant="flat"
            :disabled="!renameDialog.name.trim()"
            :loading="renameDialog.saving"
            @click="saveRename"
          >
            {{ $t('music.ui.account.save', 'Enregistrer') }}
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <v-dialog
      v-model="deleteDialog.open"
      max-width="420"
    >
      <v-card class="pa-4">
        <v-card-title>{{ $t('music.ui.action.delete_playlist', 'Supprimer la playlist') }}</v-card-title>
        <v-card-text>
          {{ $t('music.ui.msg.delete_playlist_confirm', 'Cette playlist et son contenu seront supprimés. Cette action est définitive.') }}
        </v-card-text>
        <v-card-actions class="justify-end">
          <v-btn
            variant="text"
            @click="deleteDialog.open = false"
          >
            {{ $t('music.ui.action.cancel', 'Annuler') }}
          </v-btn>
          <v-btn
            color="error"
            variant="flat"
            :loading="deleteDialog.saving"
            @click="confirmDelete"
          >
            {{ $t('music.ui.action.delete_playlist', 'Supprimer la playlist') }}
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </section>
</template>

<style scoped>
.back-link {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  margin-bottom: 12px;
  color: var(--mac-muted);
  text-decoration: none;
}

.back-link:hover {
  color: var(--mac-text);
}
</style>
