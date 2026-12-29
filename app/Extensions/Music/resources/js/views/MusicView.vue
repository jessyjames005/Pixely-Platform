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
import MusicCatalogManager from '../components/MusicCatalogManager.vue'
import { PixelyPageHeader, PixelyCard, PixelyEmptyState } from '@design-system'
import { translate } from '@shared/plugins/i18n'

const authStore = useAuthStore()
const notify = useNotify()
const { confirm } = useConfirmDialog()

const activeTab = ref<'tracks' | 'albums' | 'artists' | 'genres' | 'users'>('tracks')

// State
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
    const uRes = await fetch('/api/v1/music-users', { headers: { 'Accept': 'application/vnd.api+json' } })
    if (!uRes.ok) throw new Error(translate('music.ui.msg.load_failed', 'Chargement impossible.'))
    users.value = (await uRes.json()).data ?? []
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
      :subtitle="$t('music.ui.msg.admin_subtitle', 'Morceaux, albums, artistes, genres et utilisateurs.')"
      icon="mdi-music"
    >
      <template #actions>
        <v-btn
          color="primary"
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
      color="primary"
      class="mb-4"
    >
      <v-tab value="tracks">
        {{ $t('music.ui.tab.tracks', 'Morceaux') }}
      </v-tab>
      <v-tab value="albums">
        {{ $t('music.ui.tab.albums', 'Albums') }}
      </v-tab>
      <v-tab value="artists">
        {{ $t('music.ui.tab.artists', 'Artistes') }}
      </v-tab>
      <v-tab value="genres">
        {{ $t('music.ui.tab.genres', 'Genres') }}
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

    <!-- Catalogue tabs: one manager, recreated per resource. -->
    <MusicCatalogManager
      v-if="activeTab !== 'users'"
      :key="activeTab"
      :resource="activeTab"
    />

    <!-- Users Tab (Specific to Music Extension) -->
    <div v-if="activeTab === 'users'">
      <PixelyCard accent="extension" extension="music">
        <div class="d-flex align-center justify-space-between mb-4">
          <span class="text-subtitle-1 font-weight-bold">{{ $t('music.ui.msg.music_extension_user_management', 'Gestion des Utilisateurs de l\'extension Music') }}</span>
          <v-btn
            color="primary"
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
              color="primary"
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
            color="primary"
            @click="saveUser"
          >
            {{ $t('music.ui.action.save', 'Enregistrer') }}
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </div>
</template>
