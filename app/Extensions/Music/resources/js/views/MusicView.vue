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

const userHeaders = [
  { title: 'Nom', key: 'name' },
  { title: 'Email', key: 'email' },
  { title: 'Rôle', key: 'role' },
  { title: 'Statut', key: 'status' },
  { title: 'Actions', key: 'actions', align: 'end' as const, sortable: false },
]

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
    notify.success('Utilisateur enregistré avec succès.')
    userDialogOpen.value = false
    await fetchData()
  } else {
    notify.error('Erreur lors de l\'enregistrement de l\'utilisateur.')
  }
}

async function deleteUser(user: any): Promise<void> {
  if (!await confirm({ title: 'Supprimer l\'utilisateur', message: `Supprimer ${user.attributes?.name || user.name} ?`, confirmText: 'Supprimer' })) return
  const res = await fetch(`/api/v1/music-users/${user.id}`, {
    method: 'DELETE',
    headers: { 'Accept': 'application/vnd.api+json' },
  })
  if (res.ok) {
    notify.success('Utilisateur supprimé.')
    await fetchData()
  }
}

onMounted(() => {
  fetchData()
})
</script>

<template>
  <div class="music-admin-view">
    <div class="d-flex align-center justify-between mb-6">
      <h1 class="text-h5 font-weight-bold">
        Music
      </h1>
      <v-btn
        color="success"
        variant="tonal"
        size="small"
        @click="fetchData"
      >
        Actualiser
      </v-btn>
    </div>

    <v-tabs
      v-model="activeTab"
      color="success"
      class="mb-4"
    >
      <v-tab value="tracks">
        Morceaux ({{ tracks.length }})
      </v-tab>
      <v-tab value="albums">
        Albums ({{ albums.length }})
      </v-tab>
      <v-tab value="artists">
        Artistes ({{ artists.length }})
      </v-tab>
      <v-tab value="genres">
        Genres ({{ genres.length }})
      </v-tab>
      <v-tab value="users">
        Utilisateurs Music ({{ users.length }})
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
      <MusicCatalogGrid
        :items="tracks.map(t => ({ id: t.id, title: t.attributes?.title, artwork_url: t.attributes?.artworkUrl, duration_ms: t.attributes?.durationMs }))"
        :loading="loading"
        title="Gestion des Pistes"
      />
    </div>

    <!-- Albums Tab -->
    <div v-if="activeTab === 'albums'">
      <v-card class="pa-4">
        <h3 class="text-subtitle-1 font-weight-bold mb-3">
          Albums de l'extension
        </h3>
        <v-list density="compact">
          <v-list-item
            v-for="album in albums"
            :key="album.id"
            :title="album.attributes?.title"
            :subtitle="`Année: ${album.attributes?.releaseYear || '—'}`"
          />
        </v-list>
        <p
          v-if="albums.length === 0"
          class="text-medium-emphasis"
        >
          Aucun album enregistré.
        </p>
      </v-card>
    </div>

    <!-- Artists Tab -->
    <div v-if="activeTab === 'artists'">
      <v-card class="pa-4">
        <h3 class="text-subtitle-1 font-weight-bold mb-3">
          Artistes
        </h3>
        <v-list density="compact">
          <v-list-item
            v-for="artist in artists"
            :key="artist.id"
            :title="artist.attributes?.name"
            :subtitle="artist.attributes?.slug"
          />
        </v-list>
        <p
          v-if="artists.length === 0"
          class="text-medium-emphasis"
        >
          Aucun artiste enregistré.
        </p>
      </v-card>
    </div>

    <!-- Genres Tab -->
    <div v-if="activeTab === 'genres'">
      <v-card class="pa-4">
        <h3 class="text-subtitle-1 font-weight-bold mb-3">
          Genres musicaux
        </h3>
        <v-chip-group>
          <v-chip
            v-for="genre in genres"
            :key="genre.id"
            class="ma-1"
          >
            {{ genre.attributes?.name }}
          </v-chip>
        </v-chip-group>
        <p
          v-if="genres.length === 0"
          class="text-medium-emphasis"
        >
          Aucun genre enregistré.
        </p>
      </v-card>
    </div>

    <!-- Users Tab (Specific to Music Extension) -->
    <div v-if="activeTab === 'users'">
      <v-card>
        <v-card-title class="d-flex align-center justify-space-between">
          <span>Gestion des Utilisateurs de l'extension Music</span>
          <v-btn
            color="success"
            size="small"
            prepend-icon="mdi-plus"
            @click="openCreateUserDialog"
          >
            Ajouter un utilisateur
          </v-btn>
        </v-card-title>
        <v-data-table
          :headers="userHeaders"
          :items="users.map(u => ({ id: u.id, name: u.attributes?.name, email: u.attributes?.email, role: u.attributes?.role, status: u.attributes?.status }))"
          :loading="loading"
        >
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
      </v-card>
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
            label="Nom"
            class="mb-3"
          />
          <v-text-field
            v-model="userForm.email"
            label="Email"
            type="email"
            class="mb-3"
          />
          <v-select
            v-model="userForm.role"
            :items="['listener', 'artist', 'admin']"
            label="Rôle"
            class="mb-3"
          />
          <v-select
            v-model="userForm.status"
            :items="['active', 'suspended']"
            label="Statut"
          />
        </v-card-text>
        <v-card-actions>
          <v-spacer />
          <v-btn
            variant="text"
            @click="userDialogOpen = false"
          >
            Annuler
          </v-btn>
          <v-btn
            color="success"
            @click="saveUser"
          >
            Enregistrer
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </div>
</template>
