<script setup lang="ts">
/**
 * Music Extension Administration View.
 * Manages catalogue resources (tracks, albums, artists, genres) and extension users.
 */
import { ref, onMounted, reactive, computed } from 'vue'
import { useApi } from '@shared/composables/useApi'
import { useConfirmDialog } from '@shared/composables/useConfirmDialog'
import { useNotify } from '@shared/composables/useNotify'
import { useAuthStore } from '@core/auth/store/auth.store'
import MusicCatalogGrid from '../components/MusicCatalogGrid.vue'
import { PixelyPageHeader, PixelyCard, PixelyEmptyState } from '@design-system'
import { translate } from '@shared/plugins/i18n'

const authStore = useAuthStore()
const notify = useNotify()
const { confirm } = useConfirmDialog()

const activeTab = ref<'tracks' | 'albums' | 'artists' | 'genres' | 'users'>('tracks')

// State
const tracks = ref<any[]>([])
const albums = ref<any[]>([])
const artists = ref<any[]>([])
const genres = ref<any[]>([])
const users = ref<any[]>([])
const loading = ref(false)
const error = ref<any>(null)

// User management dialog state
const userDialogOpen = ref(false)
const editingUser = ref<any | null>(null)
const userForm = reactive({
  name: '',
  email: '',
  role: 'listener',
  status: 'active',
})

const userHeaders = computed(() => [
  { title: translate('music.ui.object.form.name_2', 'Nom'), key: 'name' },
  { title: translate('music.ui.object.form.email_2', 'Email'), key: 'email' },
  { title: translate('music.ui.object.form.role_2', 'Rôle'), key: 'role' },
  { title: translate('music.ui.object.form.status_2', 'Statut'), key: 'status' },
  { title: translate('music.ui.object.form.actions', 'Actions'), key: 'actions', align: 'end' as const, sortable: false },
])

async function fetchData(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    const [tRes, aRes, arRes, gRes, uRes] = await Promise.all([
      fetch('/api/v1/music-tracks', { headers: { 'Accept': 'application/vnd.api+json' } }),
      fetch('/api/v1/music-albums', { headers: { 'Accept': 'application/vnd.api+json' } }),
      fetch('/api/v1/music-artists', { headers: { 'Accept': 'application/vnd.api+json' } }),
      fetch('/api/v1/music-genres', { headers: { 'Accept': 'application/vnd.api+json' } }),
      fetch('/api/v1/music-users', { headers: { 'Accept': 'application/vnd.api+json' } }),
    ])

    if (tRes.ok) { const d = await tRes.json(); tracks.value = d.data ?? [] }
    if (aRes.ok) { const d = await aRes.json(); albums.value = d.data ?? [] }
    if (arRes.ok) { const d = await arRes.json(); artists.value = d.data ?? [] }
    if (gRes.ok) { const d = await gRes.json(); genres.value = d.data ?? [] }
    if (uRes.ok) { const d = await uRes.json(); users.value = d.data ?? [] }
  } catch (err: any) {
    error.value = err
  } finally {
    loading.value = false
  }
}

function openCreateUserDialog(): void {
  editingUser.value = null
  userForm.name = ''
  userForm.email = ''
  userForm.role = 'listener'
  userForm.status = 'active'
  userDialogOpen.value = true
}

function openEditUserDialog(user: any): void {
  editingUser.value = user
  userForm.name = user.attributes?.name || user.name || ''
  userForm.email = user.attributes?.email || user.email || ''
  userForm.role = user.attributes?.role || user.role || 'listener'
  userForm.status = user.attributes?.status || user.status || 'active'
  userDialogOpen.value = true
}

async function saveUser(): Promise<void> {
  const payload = {
    data: {
      type: 'music-users',
      ...(editingUser.value ? { id: editingUser.value.id } : {}),
      attributes: {
        name: userForm.name,
        email: userForm.email,
        role: userForm.role,
        status: userForm.status,
      },
    },
  }

  const url = editingUser.value ? `/api/v1/music-users/${editingUser.value.id}` : '/api/v1/music-users'
  const method = editingUser.value ? 'PATCH' : 'POST'

  const res = await fetch(url, {
    method,
    headers: { 'Content-Type': 'application/vnd.api+json', 'Accept': 'application/vnd.api+json' },
    body: JSON.stringify(payload),
  })

  if (res.ok) {
    notify.success(translate('music.ui.msg.user_saved_successfully', 'Utilisateur enregistré avec succès.'))
    userDialogOpen.value = false
    await fetchData()
  } else {
    notify.error(translate('music.ui.msg.error_while_saving_the_user', 'Erreur lors de l\'enregistrement de l\'utilisateur.'))
  }
}

async function deleteUser(user: any): Promise<void> {
  if (!await confirm({ title: translate('music.ui.title.delete_user', 'Supprimer l\'utilisateur'), message: translate('music.ui.msg.delete_name', 'Supprimer :name ?', { name: user.attributes?.name || user.name }), confirmText: translate('music.ui.action.delete', 'Supprimer') })) return
  const res = await fetch(`/api/v1/music-users/${user.id}`, {
    method: 'DELETE',
    headers: { 'Accept': 'application/vnd.api+json' },
  })
  if (res.ok) {
    notify.success(translate('music.ui.msg.user_deleted', 'Utilisateur supprimé.'))
    await fetchData()
  }
}

onMounted(() => {
  fetchData()
})
</script>

<template>
  <div class="music-admin-view">
    <PixelyPageHeader
      title="Music Catalog"
      description="Manage tracks, albums, artists, genres and music extension users."
    >
      <template #actions>
        <v-btn
          color="success"
          variant="tonal"
          size="small"
          prepend-icon="mdi-refresh"
          @click="fetchData"
        >
          {{ $t('music.ui.action.refresh', 'Actualiser') }}
        </v-btn>
      </template>
    </PixelyPageHeader>

    <v-tabs
      v-model="activeTab"
      color="success"
      class="mb-4"
    >
      <v-tab value="tracks">
        {{ $t('music.ui.tab.tracks_count', 'Morceaux (:count)', { count: tracks.length }) }}
      </v-tab>
      <v-tab value="albums">
        {{ $t('music.ui.tab.albums_count', 'Albums (:count)', { count: albums.length }) }}
      </v-tab>
      <v-tab value="artists">
        {{ $t('music.ui.tab.artists_count', 'Artistes (:count)', { count: artists.length }) }}
      </v-tab>
      <v-tab value="genres">
        {{ $t('music.ui.tab.genres_count', 'Genres (:count)', { count: genres.length }) }}
      </v-tab>
      <v-tab value="users">
        {{ $t('music.ui.tab.music_users_count', 'Utilisateurs Music (:count)', { count: users.length }) }}
      </v-tab>
    </v-tabs>

    <v-alert
      v-if="error"
      type="error"
      density="compact"
      class="mb-4"
    >
      {{ error.message }}
    </v-alert>

    <!-- Tracks Tab -->
    <div v-if="activeTab === 'tracks'">
      <PixelyCard accent="extension" extension="music">
        <MusicCatalogGrid
          :items="tracks.map(t => ({ id: t.id, title: t.attributes?.title, artwork_url: t.attributes?.artworkUrl, duration_ms: t.attributes?.durationMs }))"
          :loading="loading"
          :title="$t('music.ui.title.track_management', 'Gestion des Pistes')"
        />
      </PixelyCard>
    </div>

    <!-- Albums Tab -->
    <div v-if="activeTab === 'albums'">
      <PixelyCard accent="extension" extension="music">
        <h3 class="text-subtitle-1 font-weight-bold mb-3">
          {{ $t('music.ui.title.extension_albums', 'Albums de l\'extension') }}
        </h3>
        <v-list density="compact" v-if="albums.length > 0">
          <v-list-item
            v-for="album in albums"
            :key="album.id"
            :title="album.attributes?.title"
            :subtitle="`Année: ${album.attributes?.releaseYear || '—'}`"
          />
        </v-list>
        <PixelyEmptyState
          v-else
          icon="mdi-album"
          :title="$t('music.ui.msg.no_albums_saved', 'Aucun album enregistré.')"
        />
      </PixelyCard>
    </div>

    <!-- Artists Tab -->
    <div v-if="activeTab === 'artists'">
      <PixelyCard accent="extension" extension="music">
        <h3 class="text-subtitle-1 font-weight-bold mb-3">
          {{ $t('music.ui.title.artists', 'Artistes') }}
        </h3>
        <v-list density="compact" v-if="artists.length > 0">
          <v-list-item
            v-for="artist in artists"
            :key="artist.id"
            :title="artist.attributes?.name"
            :subtitle="artist.attributes?.slug"
          />
        </v-list>
        <PixelyEmptyState
          v-else
          icon="mdi-account-music"
          :title="$t('music.ui.msg.no_artists_saved', 'Aucun artiste enregistré.')"
        />
      </PixelyCard>
    </div>

    <!-- Genres Tab -->
    <div v-if="activeTab === 'genres'">
      <PixelyCard accent="extension" extension="music">
        <h3 class="text-subtitle-1 font-weight-bold mb-3">
          {{ $t('music.ui.title.music_genres', 'Genres musicaux') }}
        </h3>
        <v-chip-group v-if="genres.length > 0">
          <v-chip
            v-for="genre in genres"
            :key="genre.id"
            class="ma-1"
          >
            {{ genre.attributes?.name }}
          </v-chip>
        </v-chip-group>
        <PixelyEmptyState
          v-else
          icon="mdi-tag-outline"
          :title="$t('music.ui.msg.no_genres_saved', 'Aucun genre enregistré.')"
        />
      </PixelyCard>
    </div>

    <!-- Users Tab (Specific to Music Extension) -->
    <div v-if="activeTab === 'users'">
      <PixelyCard accent="extension" extension="music">
        <div class="d-flex align-center justify-space-between mb-4">
          <span class="text-subtitle-1 font-weight-bold">{{ $t('music.ui.msg.music_extension_user_management', 'Gestion des Utilisateurs de l\'extension Music') }}</span>
          <v-btn
            color="success"
            size="small"
            prepend-icon="mdi-plus"
            @click="openCreateUserDialog"
          >
            {{ $t('music.ui.action.add_a_user', 'Ajouter un utilisateur') }}
          </v-btn>
        </div>
        <v-data-table
          :headers="userHeaders"
          :items="users.map(u => ({ id: u.id, name: u.attributes?.name, email: u.attributes?.email, role: u.attributes?.role, status: u.attributes?.status }))"
          :loading="loading"
        >
          <template #no-data>
            <PixelyEmptyState
              icon="mdi-account-group-outline"
              title="No users found"
            />
          </template>
          <template #item.role="{ item }">
            <v-chip
              size="small"
              color="success"
              variant="tonal"
            >
              {{ item.role }}
            </v-chip>
          </template>
          <template #item.status="{ item }">
            <v-chip
              size="small"
              :color="item.status === 'active' ? 'success' : 'error'"
              variant="flat"
            >
              {{ item.status }}
            </v-chip>
          </template>
          <template #item.actions="{ item }">
            <v-btn
              icon="mdi-pencil"
              size="small"
              variant="text"
              @click="openEditUserDialog(users.find(u => u.id === item.id))"
            />
            <v-btn
              icon="mdi-delete"
              size="small"
              variant="text"
              color="error"
              @click="deleteUser(item)"
            />
          </template>
        </v-data-table>
      </PixelyCard>
    </div>

    <!-- User Edit Dialog -->
    <v-dialog
      v-model="userDialogOpen"
      max-width="500"
    >
      <v-card :title="editingUser ? 'Modifier l\'utilisateur Music' : 'Ajouter un utilisateur Music'">
        <v-card-text>
          <v-text-field
            v-model="userForm.name"
            :label="$t('music.ui.object.form.name', 'Nom')"
            class="mb-3"
          />
          <v-text-field
            v-model="userForm.email"
            :label="$t('music.ui.object.form.email', 'Email')"
            type="email"
            class="mb-3"
          />
          <v-select
            v-model="userForm.role"
            :items="['listener', 'artist', 'admin']"
            :label="$t('music.ui.object.form.role', 'Rôle')"
            class="mb-3"
          />
          <v-select
            v-model="userForm.status"
            :items="['active', 'suspended']"
            :label="$t('music.ui.object.form.status', 'Statut')"
          />
        </v-card-text>
        <v-card-actions>
          <v-spacer />
          <v-btn
            variant="text"
            @click="userDialogOpen = false"
          >
            {{ $t('music.ui.action.cancel', 'Annuler') }}
          </v-btn>
          <v-btn
            color="success"
            @click="saveUser"
          >
            {{ $t('music.ui.action.save', 'Enregistrer') }}
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </div>
</template>
