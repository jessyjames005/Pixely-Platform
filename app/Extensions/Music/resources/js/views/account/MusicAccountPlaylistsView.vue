<script setup lang="ts">
/**
 * The listener's personal playlists: browse, create and open them.
 */
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { translate as t } from '@shared/plugins/i18n'
import { useNotify } from '@shared/composables/useNotify'
import { usePersonalPlaylists } from '../../composables/usePersonalPlaylists'
import { playPlaylistLink } from '../../utils/accountTracks'
import AccountPageHeader from '../../components/AccountPageHeader.vue'
import TrackListStates from '../../components/TrackListStates.vue'

const router = useRouter()
const notify = useNotify()
const lists = usePersonalPlaylists()

const loading = ref(false)
const failed = ref(false)
const newName = ref('')
const creating = ref(false)

async function load(): Promise<void> {
  loading.value = true
  failed.value = false
  try {
    await lists.load(true)
  } catch {
    failed.value = true
  } finally {
    loading.value = false
  }
}

async function create(): Promise<void> {
  const name = newName.value.trim()
  if (!name || creating.value) return
  creating.value = true
  try {
    const playlist = await lists.create(name)
    newName.value = ''
    await router.push(`/pixely-music/account/playlists/${playlist.id}`)
  } catch {
    notify.error(t('music.ui.account.action_failed', 'Action impossible pour le moment. Réessayez.'))
  } finally {
    creating.value = false
  }
}

onMounted(load)
</script>

<template>
  <section data-testid="account-playlists">
    <AccountPageHeader
      :title="$t('music.ui.account.playlists', 'Playlists')"
      :subtitle="$t('music.ui.account.playlists_subtitle', 'Vos playlists personnelles.')"
    >
      <template #actions>
        <v-text-field
          v-model="newName"
          :label="$t('music.ui.msg.new_playlist_name', 'Nouvelle playlist')"
          maxlength="100"
          density="compact"
          variant="outlined"
          hide-details
          style="min-width: 240px"
          @keyup.enter="create"
        />
        <v-btn
          :disabled="!newName.trim()"
          :loading="creating"
          class="mac-accent-btn"
          variant="flat"
          prepend-icon="mdi-plus"
          @click="create"
        >
          {{ $t('music.ui.account.create_playlist', 'Créer') }}
        </v-btn>
      </template>
    </AccountPageHeader>

    <TrackListStates
      :loading="loading"
      :error="failed"
      :empty="lists.playlists.value.length === 0"
      :empty-text="$t('music.ui.account.empty_playlists', 'Vous n\'avez pas encore de playlist. Créez-en une ci-dessus ou depuis le menu ⋮ d\'un titre.')"
      @retry="load"
    />

    <div class="playlist-grid">
      <article
        v-for="playlist in lists.playlists.value"
        :key="playlist.id"
        class="playlist-card"
        data-testid="playlist-card"
      >
        <div class="playlist-card__cover-wrap">
          <RouterLink
            :to="`/pixely-music/account/playlists/${playlist.id}`"
            class="playlist-card__cover"
            :aria-label="playlist.name"
          >
            <img
              v-if="playlist.cover_url"
              :src="playlist.cover_url"
              alt=""
              loading="lazy"
            >
            <span
              v-else
              aria-hidden="true"
            >♪</span>
          </RouterLink>
          <v-btn
            class="playlist-card__play mac-accent-btn"
            icon
            size="small"
            :disabled="playlist.items_count === 0"
            :aria-label="`${$t('music.ui.account.play', 'Lire')} : ${playlist.name}`"
            @click="router.push(playPlaylistLink(playlist.id))"
          >
            <v-icon icon="mdi-play" />
          </v-btn>
        </div>
        <RouterLink
          :to="`/pixely-music/account/playlists/${playlist.id}`"
          class="playlist-card__text"
        >
          <div class="playlist-card__name">
            {{ playlist.name }}
          </div>
          <div class="playlist-card__count">
            {{ $t('music.ui.msg.count_tracks', ':count titres', { count: playlist.items_count }) }}
          </div>
        </RouterLink>
      </article>
    </div>
  </section>
</template>

<style scoped>
.playlist-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(190px, 1fr));
  gap: 20px;
}

.playlist-card__cover-wrap {
  position: relative;
}

.playlist-card__cover {
  display: flex;
  align-items: center;
  justify-content: center;
  aspect-ratio: 1;
  overflow: hidden;
  border-radius: 10px;
  background: var(--mac-surface-strong);
  color: var(--mac-muted);
  font-size: 3rem;
  text-decoration: none;
}

.playlist-card__cover img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.playlist-card__text {
  display: block;
  color: inherit;
  text-decoration: none;
}

.playlist-card__name {
  margin-top: 10px;
  overflow: hidden;
  font-weight: 600;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.playlist-card__count {
  color: var(--mac-muted);
  font-size: 0.85rem;
}

.playlist-card__play {
  position: absolute;
  right: 10px;
  bottom: 10px;
  opacity: 0;
  transition: opacity 0.15s ease;
}

.playlist-card:hover .playlist-card__play,
.playlist-card__play:focus-visible {
  opacity: 1;
}
</style>
