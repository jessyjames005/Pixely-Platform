<script setup lang="ts">
/**
 * CinemaMovie Extension Administration View with Movies, Genres, and Cinema Users management.
 */
import { computed, onMounted, reactive, ref } from 'vue'
import { useApi } from '@shared/composables/useApi'
import { useConfirmDialog } from '@shared/composables/useConfirmDialog'
import { useNotify } from '@shared/composables/useNotify'
import { translate as t } from '@shared/plugins/i18n'
import { useAuthStore } from '@core/auth/store/auth.store'
import { useCinemaMovieStore } from '../store/cinema-movie.store'
import CinemaCatalogGrid from '../components/CinemaCatalogGrid.vue'
import type { CinemaMovieItem, MovieStatus, PublicationStatus } from '../models/CinemaMovie'
import { PixelyPageHeader, PixelyCard, PixelyEmptyState } from '@design-system'

interface MovieForm {
  originalTitle: string
  releaseDate: string
  runtimeMinutes: number | null
  ageRating: string
  productionStatus: MovieStatus
  publicationStatus: PublicationStatus
  englishTitle: string
  englishOverview: string
  frenchTitle: string
  frenchOverview: string
  posterId: string | null
  backdropId: string | null
}

const activeTab = ref<'movies' | 'genres' | 'users'>('movies')

const headers = [
  { title: t('cinema-movie.cinema-movie.object.movie.title', 'Title'), key: 'title' },
  { title: t('cinema-movie.cinema-movie.object.movie.release_date', 'Release date'), key: 'releaseDate' },
  { title: t('cinema-movie.cinema-movie.object.movie.production_status.label', 'Production'), key: 'productionStatus' },
  { title: t('cinema-movie.cinema-movie.object.movie.publication_status.label', 'Publication'), key: 'publicationStatus' },
  { title: '', key: 'actions', align: 'end' as const, sortable: false },
]
const genreHeaders = [
  { title: t('cinema-movie.cinema-movie.object.genre.name', 'Genre'), key: 'name' },
  { title: t('cinema-movie.cinema-movie.object.genre.slug', 'Slug'), key: 'slug' },
  { title: '', key: 'actions', align: 'end' as const, sortable: false },
]

const userHeaders = computed(() => [
  { title: translate('cinema-movie.ui.object.form.name_2', 'Nom'), key: 'name' },
  { title: translate('cinema-movie.ui.object.form.email_2', 'Email'), key: 'email' },
  { title: translate('cinema-movie.ui.object.form.role_2', 'Rôle'), key: 'role' },
  { title: translate('cinema-movie.ui.object.form.status_2', 'Statut'), key: 'status' },
  { title: translate('cinema-movie.ui.object.form.actions', 'Actions'), key: 'actions', align: 'end' as const, sortable: false },
])

const cinemaUsers = ref<any[]>([])
const usersLoading = ref(false)
const userDialogOpen = ref(false)
const editingUser = ref<any | null>(null)
const userForm = reactive({
  name: '',
  email: '',
  role: 'viewer',
  status: 'active',
})

const productionStatuses: MovieStatus[] = [
  'rumored', 'planned', 'in_production', 'post_production', 'released', 'canceled',
]
const publicationStatuses: PublicationStatus[] = ['draft', 'published', 'archived']
const productionStatusItems = computed(() => productionStatuses.map((value) => ({
  title: t(`cinema-movie.object.movie.production_status.${value}`, value.replaceAll('_', ' ')),
  value,
})))
const publicationStatusItems = computed(() => publicationStatuses.map((value) => ({
  title: t(`cinema-movie.object.movie.publication_status.${value}`, value),
  value,
})))
const perPage = 20

const authStore = useAuthStore()
const store = useCinemaMovieStore()
const notify = useNotify()
const { confirm } = useConfirmDialog()
const { loading, error, execute: fetchItems } = useApi(store.fetchItems)
const { loading: saving, error: saveError, execute: submitSave } = useApi(store.saveMovie)
const { loading: deleting, error: deleteError, execute: submitDelete } = useApi(store.deleteMovie)
const { loading: genresLoading, error: genresError, execute: fetchGenres } = useApi(store.fetchGenres)
const { loading: mediaLoading, error: mediaError, execute: fetchMediaFiles } = useApi(store.fetchMediaFiles)
const { loading: savingGenre, error: genreSaveError, execute: submitGenreSave } = useApi(store.saveGenre)
const { loading: deletingGenre, error: genreDeleteError, execute: submitGenreDelete } = useApi(store.deleteGenre)

const dialogOpen = ref(false)
const genreDialogOpen = ref(false)
const editingMovie = ref<CinemaMovieItem | null>(null)
const editingGenre = ref<string | null>(null)
const currentPage = ref(1)
const form = reactive<MovieForm>(emptyForm())
const selectedGenreIds = ref<string[]>([])
const englishGenreName = ref('')
const frenchGenreName = ref('')
const isEditing = computed(() => editingMovie.value !== null)

function emptyForm(): MovieForm {
  return {
    originalTitle: '',
    releaseDate: '',
    runtimeMinutes: null,
    ageRating: '',
    productionStatus: 'rumored',
    publicationStatus: 'draft',
    englishTitle: '',
    englishOverview: '',
    frenchTitle: '',
    frenchOverview: '',
    posterId: null,
    backdropId: null,
  }
}

async function fetchCinemaUsers(): Promise<void> {
  usersLoading.value = true
  try {
    const res = await fetch('/api/v1/cinema-users', { headers: { 'Accept': 'application/vnd.api+json' } })
    if (res.ok) {
      const data = await res.json()
      cinemaUsers.value = data.data ?? []
    }
  } finally {
    usersLoading.value = false
  }
}

onMounted(() => Promise.all([fetchItems(currentPage.value, perPage), fetchGenres(), fetchMediaFiles(), fetchCinemaUsers()]))

function openCreateDialog(): void {
  editingMovie.value = null
  selectedGenreIds.value = []
  Object.assign(form, emptyForm())
  dialogOpen.value = true
}

function openEditDialog(movie: CinemaMovieItem): void {
  editingMovie.value = movie
  selectedGenreIds.value = movie.genres.map((genre) => genre.id)
  const english = movie.translations.find((translation) => translation.locale === 'en')
  const french = movie.translations.find((translation) => translation.locale === 'fr')
  Object.assign(form, {
    ...emptyForm(),
    originalTitle: movie.originalTitle ?? english?.title ?? '',
    releaseDate: movie.releaseDate ?? '',
    runtimeMinutes: movie.runtimeMinutes,
    ageRating: movie.ageRating ?? '',
    productionStatus: movie.productionStatus,
    publicationStatus: movie.publicationStatus,
    englishTitle: english?.title ?? '',
    englishOverview: english?.overview ?? '',
    frenchTitle: french?.title ?? '',
    frenchOverview: french?.overview ?? '',
    posterId: movie.posterId,
    backdropId: movie.backdropId,
  })
  dialogOpen.value = true
}

async function save(): Promise<void> {
  const attributes = {
    originalTitle: form.originalTitle.trim(),
    releaseDate: form.releaseDate || null,
    runtimeMinutes: form.runtimeMinutes,
    ageRating: form.ageRating || null,
    productionStatus: form.productionStatus,
    publicationStatus: form.publicationStatus,
  }
  const translations = [
    { locale: 'en', title: form.englishTitle.trim(), overview: form.englishOverview || null, tagline: null },
    { locale: 'fr', title: form.frenchTitle.trim(), overview: form.frenchOverview || null, tagline: null },
  ]
  const result = await submitSave(
    editingMovie.value?.id ?? null,
    attributes,
    translations,
    selectedGenreIds.value,
    form.posterId,
    form.backdropId,
  )
  if (!result) return

  notify.success(t('cinema-movie.cinema-movie.msg.movie_saved', 'Movie saved.'))
  dialogOpen.value = false
  await fetchItems(currentPage.value, perPage)
}

async function remove(movie: CinemaMovieItem): Promise<void> {
  const title = displayTitle(movie)
  if (!await confirm({
    title: t('cinema-movie.cinema-movie.title.delete_movie', 'Delete movie'),
    message: t('cinema-movie.cinema-movie.msg.confirm_delete_movie', 'Delete “:title”? This cannot be undone.', { title }),
    confirmText: t('core.common.action.delete', 'Delete'),
  })) return

  await submitDelete(movie.id)
  if (deleteError.value) return
  notify.success(t('cinema-movie.cinema-movie.msg.movie_deleted', 'Movie deleted.'))
  await fetchItems(currentPage.value, perPage)
}

function displayTitle(movie: CinemaMovieItem): string {
  return movie.translations.find((translation) => translation.locale === 'en')?.title
    || movie.originalTitle
    || movie.slug
}

async function changePage(page: number): Promise<void> {
  currentPage.value = page
  await fetchItems(page, perPage)
}

function displayGenre(genre: (typeof store.genres)[number]): string {
  return genre.translations.find((translation) => translation.locale === 'en')?.name
    || genre.translations.find((translation) => translation.locale === 'fr')?.name
    || genre.slug
}

function openCreateGenreDialog(): void {
  editingGenre.value = null
  englishGenreName.value = ''
  frenchGenreName.value = ''
  genreDialogOpen.value = true
}

function openEditGenreDialog(genre: (typeof store.genres)[number]): void {
  editingGenre.value = genre.id
  englishGenreName.value = genre.translations.find((translation) => translation.locale === 'en')?.name ?? ''
  frenchGenreName.value = genre.translations.find((translation) => translation.locale === 'fr')?.name ?? ''
  genreDialogOpen.value = true
}

async function saveGenre(): Promise<void> {
  const result = await submitGenreSave(editingGenre.value, [
    { locale: 'en', name: englishGenreName.value.trim() },
    { locale: 'fr', name: frenchGenreName.value.trim() },
  ])
  if (!result) return

  notify.success(t('cinema-movie.cinema-movie.msg.genre_saved', 'Genre saved.'))
  genreDialogOpen.value = false
  await Promise.all([fetchGenres(), fetchItems(currentPage.value, perPage)])
}

async function removeGenre(genre: (typeof store.genres)[number]): Promise<void> {
  if (!await confirm({
    title: t('cinema-movie.cinema-movie.title.delete_genre', 'Delete genre'),
    message: t('cinema-movie.cinema-movie.msg.confirm_delete_genre', 'Delete “:name”? Movies will lose this genre.', { name: displayGenre(genre) }),
    confirmText: t('core.common.action.delete', 'Delete'),
  })) return

  await submitGenreDelete(genre.id)
  if (genreDeleteError.value) return
  notify.success(t('cinema-movie.cinema-movie.msg.genre_deleted', 'Genre deleted.'))
  await Promise.all([fetchGenres(), fetchItems(currentPage.value, perPage)])
}

function openCreateUserDialog(): void {
  editingUser.value = null
  userForm.name = ''
  userForm.email = ''
  userForm.role = 'viewer'
  userForm.status = 'active'
  userDialogOpen.value = true
}

function openEditUserDialog(user: any): void {
  editingUser.value = user
  userForm.name = user.attributes?.name || ''
  userForm.email = user.attributes?.email || ''
  userForm.role = user.attributes?.role || 'viewer'
  userForm.status = user.attributes?.status || 'active'
  userDialogOpen.value = true
}

async function saveCinemaUser(): Promise<void> {
  const payload = {
    data: {
      type: 'cinema-users',
      ...(editingUser.value ? { id: editingUser.value.id } : {}),
      attributes: {
        name: userForm.name,
        email: userForm.email,
        role: userForm.role,
        status: userForm.status,
      },
    },
  }
  const url = editingUser.value ? `/api/v1/cinema-users/${editingUser.value.id}` : '/api/v1/cinema-users'
  const method = editingUser.value ? 'PATCH' : 'POST'
  const res = await fetch(url, {
    method,
    headers: { 'Content-Type': 'application/vnd.api+json', 'Accept': 'application/vnd.api+json' },
    body: JSON.stringify(payload),
  })
  if (res.ok) {
    notify.success(translate('cinema-movie.ui.msg.cinema_user_saved', 'Utilisateur Cinema enregistré.'))
    userDialogOpen.value = false
    await fetchCinemaUsers()
  } else {
    notify.error(translate('cinema-movie.ui.msg.error_while_saving_the_cinema_user', 'Erreur lors de l\'enregistrement de l\'utilisateur Cinema.'))
  }
}

async function deleteCinemaUser(user: any): Promise<void> {
  if (!await confirm({ title: translate('cinema-movie.ui.title.delete', 'Supprimer'), message: translate('cinema-movie.ui.msg.delete_name', 'Supprimer :name ?', { name: user.attributes?.name }), confirmText: translate('cinema-movie.ui.action.delete', 'Supprimer') })) return
  const res = await fetch(`/api/v1/cinema-users/${user.id}`, { method: 'DELETE', headers: { 'Accept': 'application/vnd.api+json' } })
  if (res.ok) {
    notify.success(translate('cinema-movie.ui.msg.user_deleted', 'Utilisateur supprimé.'))
    await fetchCinemaUsers()
  }
}
</script>

<template>
  <section>
    <PixelyPageHeader
      :title="t('cinema-movie.cinema-movie.title.admin', 'Cinema movies')"
      description="Manage movie catalogue, genres and cinema users."
    >
      <template #actions>
        <v-btn
          v-if="authStore.can('cinema-movie.movies.manage') && activeTab === 'movies'"
          color="primary"
          prepend-icon="mdi-plus"
          variant="flat"
          @click="openCreateDialog"
        >
          {{ t('cinema-movie.cinema-movie.action.add_movie', 'Add movie') }}
        </v-btn>
      </template>
    </PixelyPageHeader>

    <v-tabs
      v-model="activeTab"
      color="primary"
      class="mb-4"
    >
      <v-tab value="movies">
        {{ $t('cinema-movie.ui.tab.movies_count', 'Films (:count)', { count: store.items.length }) }}
      </v-tab>
      <v-tab value="genres">
        {{ $t('cinema-movie.ui.tab.genres_count', 'Genres (:count)', { count: store.genres.length }) }}
      </v-tab>
      <v-tab value="users">
        {{ $t('cinema-movie.ui.tab.cinema_users_count', 'Utilisateurs Cinema (:count)', { count: cinemaUsers.length }) }}
      </v-tab>
    </v-tabs>

    <!-- Movies Tab -->
    <div v-if="activeTab === 'movies'">
      <PixelyCard accent="extension" extension="movies">
        <div class="d-flex align-center justify-space-between mb-3">
          <span class="text-subtitle-1 font-weight-bold">{{ t('cinema-movie.cinema-movie.title.movie_catalogue', 'Movie catalogue') }}</span>
          <v-btn
            size="small"
            variant="tonal"
            :loading="loading"
            @click="fetchItems(currentPage, perPage)"
          >
            {{ t('core.common.action.refresh', 'Refresh') }}
          </v-btn>
        </div>

        <v-alert
          v-if="error"
          type="error"
          density="compact"
          class="mb-4"
        >
          {{ error.message }}
        </v-alert>

        <v-data-table
          :headers="headers"
          :items="store.items"
          :loading="loading"
          item-value="id"
          :items-per-page="perPage"
          hide-default-footer
        >
          <template #no-data>
            <PixelyEmptyState
              icon="mdi-movie-outline"
              :title="loading ? t('cinema-movie.cinema-movie.state.loading', 'Loading movies…') : t('cinema-movie.cinema-movie.state.empty', 'No movies yet.')"
            />
          </template>
          <template #item.title="{ item }">
            {{ displayTitle(item) }}
          </template>
          <template #item.releaseDate="{ item }">
            {{ item.releaseDate || '—' }}
          </template>
          <template #item.productionStatus="{ item }">
            {{ t(`cinema-movie.object.movie.production_status.${item.productionStatus}`, item.productionStatus.replaceAll('_', ' ')) }}
          </template>
          <template #item.publicationStatus="{ item }">
            <v-chip
              size="small"
              :color="item.publicationStatus === 'published' ? 'success' : undefined"
            >
              {{ t(`cinema-movie.object.movie.publication_status.${item.publicationStatus}`, item.publicationStatus) }}
            </v-chip>
          </template>
          <template #item.actions="{ item }">
            <v-btn
              v-if="authStore.can('cinema-movie.movies.manage')"
              icon="mdi-pencil"
              size="small"
              variant="text"
              :aria-label="t('cinema-movie.cinema-movie.action.edit_movie', 'Edit movie')"
              @click="openEditDialog(item)"
            />
            <v-btn
              v-if="authStore.can('cinema-movie.movies.delete')"
              icon="mdi-delete"
              size="small"
              variant="text"
              color="error"
              :loading="deleting"
              :aria-label="t('cinema-movie.cinema-movie.action.delete_movie', 'Delete movie')"
              @click="remove(item)"
            />
          </template>
        </v-data-table>

        <v-card-actions
          v-if="store.meta && store.meta.last_page && store.meta.last_page > 1"
          class="justify-center mt-4"
        >
          <v-pagination
            :model-value="store.meta.current_page ?? currentPage"
            :length="store.meta.last_page"
            :disabled="loading"
            @update:model-value="changePage"
          />
        </v-card-actions>
      </PixelyCard>
    </div>

    <!-- Genres Tab -->
    <div v-if="activeTab === 'genres'">
      <PixelyCard accent="extension" extension="movies">
        <div
          data-testid="cinema-movie-genres-heading"
          class="d-flex align-center justify-space-between flex-wrap ga-3 mb-3"
        >
          <span class="text-subtitle-1 font-weight-bold">{{ t('cinema-movie.cinema-movie.title.genres', 'Genres') }}</span>
          <v-btn
            v-if="authStore.can('cinema-movie.movies.manage')"
            size="small"
            color="primary"
            prepend-icon="mdi-plus"
            variant="flat"
            @click="openCreateGenreDialog"
          >
            {{ t('cinema-movie.cinema-movie.action.add_genre', 'Add genre') }}
          </v-btn>
        </div>
        <v-data-table
          :headers="genreHeaders"
          :items="store.genres"
          :loading="genresLoading"
          item-value="id"
          :items-per-page="100"
          hide-default-footer
        >
          <template #no-data>
            <PixelyEmptyState
              icon="mdi-tag-multiple-outline"
              :title="genresLoading ? t('cinema-movie.cinema-movie.state.loading_genres', 'Loading genres…') : t('cinema-movie.cinema-movie.state.empty_genres', 'No genres yet.')"
            />
          </template>
          <template #item.name="{ item }">
            {{ displayGenre(item) }}
          </template>
          <template #item.actions="{ item }">
            <v-btn
              v-if="authStore.can('cinema-movie.movies.manage')"
              icon="mdi-pencil"
              size="small"
              variant="text"
              :aria-label="t('cinema-movie.cinema-movie.action.edit_genre', 'Edit genre')"
              @click="openEditGenreDialog(item)"
            />
            <v-btn
              v-if="authStore.can('cinema-movie.movies.delete')"
              icon="mdi-delete"
              size="small"
              variant="text"
              color="error"
              :aria-label="t('cinema-movie.cinema-movie.action.delete_genre', 'Delete genre')"
              @click="removeGenre(item)"
            />
          </template>
        </v-data-table>
      </PixelyCard>
    </div>

    <!-- Users Tab (Cinema Users) -->
    <div v-if="activeTab === 'users'">
      <PixelyCard accent="extension" extension="movies">
        <div class="d-flex align-center justify-space-between mb-3">
          <span class="text-subtitle-1 font-weight-bold">{{ $t('cinema-movie.ui.msg.cinema_user_management', 'Gestion des Utilisateurs Cinema') }}</span>
          <v-btn
            color="primary"
            size="small"
            prepend-icon="mdi-plus"
            @click="openCreateUserDialog"
          >
            {{ $t('cinema-movie.ui.action.add_a_user', 'Ajouter un utilisateur') }}
          </v-btn>
        </div>
        <v-data-table
          :headers="userHeaders"
          :items="cinemaUsers.map(u => ({ id: u.id, name: u.attributes?.name, email: u.attributes?.email, role: u.attributes?.role, status: u.attributes?.status }))"
          :loading="usersLoading"
        >
          <template #no-data>
            <PixelyEmptyState
              icon="mdi-account-group"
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
              @click="openEditUserDialog(cinemaUsers.find(u => u.id === item.id))"
            />
            <v-btn
              icon="mdi-delete"
              size="small"
              variant="text"
              color="error"
              @click="deleteCinemaUser(item)"
            />
          </template>
        </v-data-table>
      </PixelyCard>
    </div>

    <!-- Movie Dialog -->
    <v-dialog
      v-model="dialogOpen"
      max-width="760"
      persistent
      scrollable
    >
      <v-card :title="isEditing ? t('cinema-movie.cinema-movie.title.edit_movie', 'Edit movie') : t('cinema-movie.cinema-movie.title.add_movie', 'Add movie')">
        <v-card-text>
          <v-form @submit.prevent="save">
            <div class="text-subtitle-1 mb-2">
              {{ t('cinema-movie.cinema-movie.title.movie_details', 'Movie details') }}
            </div>
            <v-text-field
              v-model="form.originalTitle"
              :label="t('cinema-movie.cinema-movie.object.movie.original_title', 'Original title')"
              required
              maxlength="255"
            />
            <div class="d-sm-flex ga-3">
              <v-text-field
                v-model="form.releaseDate"
                type="date"
                :label="t('cinema-movie.cinema-movie.object.movie.release_date', 'Release date')"
              />
              <v-text-field
                v-model.number="form.runtimeMinutes"
                type="number"
                min="1"
                max="1000"
                :label="t('cinema-movie.cinema-movie.object.movie.runtime_minutes', 'Runtime (minutes)')"
              />
              <v-text-field
                v-model="form.ageRating"
                :label="t('cinema-movie.cinema-movie.object.movie.age_rating', 'Age rating')"
                maxlength="10"
              />
            </div>
            <div class="d-sm-flex ga-3">
              <v-select
                v-model="form.productionStatus"
                :items="productionStatusItems"
                :label="t('cinema-movie.cinema-movie.object.movie.production_status.label', 'Production status')"
              />
              <v-select
                v-model="form.publicationStatus"
                :items="publicationStatusItems"
                :label="t('cinema-movie.cinema-movie.object.movie.publication_status.label', 'Publication status')"
              />
            </div>
            <v-select
              v-model="selectedGenreIds"
              :items="store.genres"
              :item-title="displayGenre"
              item-value="id"
              :label="t('cinema-movie.cinema-movie.object.movie.genres', 'Genres')"
              multiple
              chips
              closable-chips
              :loading="genresLoading"
            />
            <v-divider class="my-4" />
            <div class="text-subtitle-1 mb-2">
              {{ t('cinema-movie.cinema-movie.title.translations', 'Titles and descriptions') }}
            </div>
            <v-text-field
              v-model="form.englishTitle"
              :label="t('cinema-movie.cinema-movie.object.movie.english_title', 'English title')"
            />
            <v-textarea
              v-model="form.englishOverview"
              :label="t('cinema-movie.cinema-movie.object.movie.english_overview', 'English overview')"
              rows="2"
              auto-grow
            />
            <v-text-field
              v-model="form.frenchTitle"
              :label="t('cinema-movie.cinema-movie.object.movie.french_title', 'French title')"
            />
            <v-textarea
              v-model="form.frenchOverview"
              :label="t('cinema-movie.cinema-movie.object.movie.french_overview', 'French overview')"
              rows="2"
              auto-grow
            />
          </v-form>
        </v-card-text>
        <v-card-actions>
          <v-spacer />
          <v-btn
            variant="text"
            :disabled="saving"
            @click="dialogOpen = false"
          >
            {{ t('core.common.action.cancel', 'Cancel') }}
          </v-btn>
          <v-btn
            color="primary"
            :loading="saving"
            @click="save"
          >
            {{ t('core.common.action.save', 'Save') }}
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- Genre Dialog -->
    <v-dialog
      v-model="genreDialogOpen"
      max-width="560"
      persistent
    >
      <v-card :title="editingGenre ? t('cinema-movie.cinema-movie.title.edit_genre', 'Edit genre') : t('cinema-movie.cinema-movie.title.add_genre', 'Add genre')">
        <v-card-text>
          <v-text-field
            v-model="englishGenreName"
            :label="t('cinema-movie.cinema-movie.object.genre.english_name', 'English name')"
            required
            class="mb-3"
          />
          <v-text-field
            v-model="frenchGenreName"
            :label="t('cinema-movie.cinema-movie.object.genre.french_name', 'French name')"
          />
        </v-card-text>
        <v-card-actions>
          <v-spacer />
          <v-btn
            variant="text"
            @click="genreDialogOpen = false"
          >
            {{ t('core.common.action.cancel', 'Cancel') }}
          </v-btn>
          <v-btn
            color="primary"
            :disabled="!englishGenreName.trim()"
            @click="saveGenre"
          >
            {{ t('core.common.action.save', 'Save') }}
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- User Dialog -->
    <v-dialog
      v-model="userDialogOpen"
      max-width="500"
    >
      <v-card :title="editingUser ? 'Modifier l\'utilisateur Cinema' : 'Ajouter un utilisateur Cinema'">
        <v-card-text>
          <v-text-field
            v-model="userForm.name"
            :label="$t('cinema-movie.ui.object.form.name', 'Nom')"
            class="mb-3"
          />
          <v-text-field
            v-model="userForm.email"
            :label="$t('cinema-movie.ui.object.form.email', 'Email')"
            type="email"
            class="mb-3"
          />
          <v-select
            v-model="userForm.role"
            :items="['viewer', 'critic', 'admin']"
            :label="$t('cinema-movie.ui.object.form.role', 'Rôle')"
            class="mb-3"
          />
          <v-select
            v-model="userForm.status"
            :items="['active', 'suspended']"
            :label="$t('cinema-movie.ui.object.form.status', 'Statut')"
          />
        </v-card-text>
        <v-card-actions>
          <v-spacer />
          <v-btn
            variant="text"
            @click="userDialogOpen = false"
          >
            {{ $t('cinema-movie.ui.action.cancel', 'Annuler') }}
          </v-btn>
          <v-btn
            color="primary"
            @click="saveCinemaUser"
          >
            {{ $t('cinema-movie.ui.action.save', 'Enregistrer') }}
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </section>
</template>
