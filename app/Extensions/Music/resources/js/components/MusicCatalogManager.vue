<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { apiClient } from '@shared/services/apiClient'
import { useConfirmDialog } from '@shared/composables/useConfirmDialog'
import { useNotify } from '@shared/composables/useNotify'
import { translate as t } from '@shared/plugins/i18n'
import { PixelyCard, PixelyEmptyState } from '@design-system'

type Kind = 'tracks' | 'albums' | 'artists' | 'genres'
interface Field { key: string; label: string; type?: 'number' | 'select'; options?: string[]; relation?: 'artists' | 'albums' }
interface Row { id: string; [key: string]: any }

const props = defineProps<{ resource: Kind }>()
const notify = useNotify()
const { confirm } = useConfirmDialog()

const text = (key: string, fallback: string) => t(`music.ui.object.form.${key}`, fallback)
const artist: Field = { key: 'artist', label: text('artist', 'Artiste'), relation: 'artists' }
const fields: Record<Kind, Field[]> = {
  tracks: [
    { key: 'title', label: text('title', 'Titre') }, artist,
    { key: 'album', label: text('album', 'Album'), relation: 'albums' },
    { key: 'trackNumber', label: text('track_number', 'Numéro de piste'), type: 'number' },
    { key: 'youtubeVideoId', label: text('youtube_id', 'Identifiant YouTube') },
    { key: 'visibility', label: text('visibility', 'Visibilité'), type: 'select' },
    { key: 'status', label: text('status_2', 'Statut'), type: 'select' },
    { key: 'rightsStatus', label: text('rights', 'Droits'), type: 'select' },
  ],
  albums: [
    { key: 'title', label: text('title', 'Titre') }, artist,
    { key: 'releaseYear', label: text('release_year', 'Année'), type: 'number' },
    { key: 'type', label: text('type', 'Type'), type: 'select', options: ['album', 'single', 'ep', 'compilation'] },
  ],
  artists: [
    { key: 'name', label: text('name_2', 'Nom') },
    { key: 'sortName', label: text('sort_name', 'Nom de tri') },
    { key: 'bio', label: text('bio', 'Biographie') },
  ],
  genres: [{ key: 'name', label: text('name_2', 'Nom') }],
}
const current = computed(() => fields[props.resource])
const nameKey = computed(() => current.value[0]!.key)
const type = computed(() => `music-${props.resource}`)
const url = computed(() => `/${type.value}`)
const relations = computed(() => current.value.filter((f) => f.relation))
const headers = computed(() => [
  ...current.value.filter((f) => f.key !== 'bio').map((f) => ({
    title: f.label, key: f.key, sortable: !f.relation && !['sortName', 'youtubeVideoId'].includes(f.key),
  })),
  { title: text('actions', 'Actions'), key: 'actions', sortable: false, align: 'end' as const },
])

const rows = ref<Row[]>([])
const total = ref(0)
const loading = ref(false)
const failed = ref(false)
const search = ref('')
const table = reactive({ page: 1, itemsPerPage: 20, sortBy: [] as { key: string; order?: boolean | 'asc' | 'desc' }[] })
const options = reactive<Record<string, { value: string; title: string }[]>>({})
const choices = reactive<Record<string, string[]>>({
  visibility: [], status: [], rightsStatus: [],
})
let request = 0

async function load(): Promise<void> {
  const id = ++request
  loading.value = true
  failed.value = false
  const query = new URLSearchParams({ 'page[number]': String(table.page), 'page[size]': String(table.itemsPerPage) })
  const sort = table.sortBy[0]
  if (sort) query.set('sort', `${sort.order === 'desc' ? '-' : ''}${sort.key}`)
  if (search.value.trim()) query.set('filter[search]', search.value.trim())
  if (relations.value.length) query.set('include', relations.value.map((f) => f.key).join(','))
  try {
    const doc: any = await apiClient.get(`${url.value}?${query}`)
    if (id !== request) return
    const included: any[] = doc.included ?? []
    rows.value = (doc.data ?? []).map((item: any) => {
      const row: Row = { id: item.id, ...item.attributes }
      for (const field of relations.value) {
        const linked = item.relationships?.[field.key]?.data
        const found = included.find((x) => x.type === linked?.type && x.id === linked?.id)
        row[field.key] = found ? (found.attributes.name ?? found.attributes.title) : ''
        row[`${field.key}Id`] = linked?.id ?? null
      }
      return row
    })
    total.value = doc.meta?.page?.total ?? rows.value.length
    // Allowed values are defined server-side: offer the ones already in use.
    for (const key of Object.keys(choices)) {
      choices[key] = [...new Set([...choices[key]!, ...rows.value.map((r) => r[key]).filter(Boolean)])]
    }
  } catch {
    if (id === request) failed.value = true
  } finally {
    if (id === request) loading.value = false
  }
}

let timer = 0
function onSearch(): void {
  window.clearTimeout(timer)
  timer = window.setTimeout(() => {
    table.page = 1
    void load()
  }, 300)
}

const dialog = ref(false)
const saving = ref(false)
const editing = ref<Row | null>(null)
const form = reactive<Record<string, any>>({})
const formError = ref('')

async function open(row: Row | null): Promise<void> {
  editing.value = row
  formError.value = ''
  for (const field of current.value) {
    form[field.key] = row ? (field.relation ? row[`${field.key}Id`] : row[field.key]) : null
  }
  dialog.value = true
  for (const field of relations.value) {
    const doc: any = await apiClient.get(`/music-${field.relation}?page[size]=100`).catch(() => ({ data: [] }))
    options[field.key] = (doc.data ?? []).map((x: any) => ({ value: x.id, title: x.attributes.name ?? x.attributes.title }))
  }
}

async function save(): Promise<void> {
  if (!String(form[nameKey.value] ?? '').trim()) {
    formError.value = t('music.ui.msg.name_required', 'Le titre ou le nom est obligatoire.')
    return
  }
  saving.value = true
  formError.value = ''
  const attributes: Record<string, unknown> = {}
  const relationships: Record<string, unknown> = {}
  for (const field of current.value) {
    const value = form[field.key] === '' ? null : form[field.key]
    if (field.relation) {
      // Only send a link that changed, so an unlisted one is never dropped.
      if (value !== (editing.value?.[`${field.key}Id`] ?? null)) {
        relationships[field.key] = { data: value ? { type: `music-${field.relation}`, id: value } : null }
      }
    } else if (!(value === null && field.type === 'select')) {
      attributes[field.key] = field.type === 'number' && value !== null ? Number(value) : value
    }
  }
  const data = { type: type.value, ...(editing.value ? { id: editing.value.id } : {}), attributes, relationships }
  try {
    if (editing.value) await apiClient.patch(`${url.value}/${editing.value.id}`, { data })
    else await apiClient.post(url.value, { data })
    dialog.value = false
    notify.success(t('music.ui.msg.saved', 'Enregistré.'))
    await load()
  } catch (error: any) {
    formError.value = error?.message ?? t('music.ui.msg.save_failed', 'Enregistrement impossible.')
  } finally {
    saving.value = false
  }
}

async function remove(row: Row): Promise<void> {
  const ok = await confirm({
    title: t('music.ui.action.delete', 'Supprimer'),
    message: t('music.ui.msg.delete_name', 'Supprimer :name ?', { name: row[nameKey.value] }),
    confirmText: t('music.ui.action.delete', 'Supprimer'),
  })
  if (!ok) return
  try {
    await apiClient.delete(`${url.value}/${row.id}`)
    notify.success(t('music.ui.msg.deleted', 'Supprimé.'))
    if (rows.value.length === 1 && table.page > 1) table.page -= 1
    await load()
  } catch (error: any) {
    notify.error(error?.message ?? t('music.ui.msg.delete_failed', 'Suppression impossible.'))
  }
}

function onOptions(next: { page: number; itemsPerPage: number; sortBy: typeof table.sortBy }): void {
  Object.assign(table, next)
  void load()
}

onMounted(load)
</script>

<template>
  <PixelyCard accent="extension" extension="music">
    <div class="d-flex flex-wrap align-center ga-3 mb-4">
      <v-text-field
        v-model="search"
        :label="$t('music.ui.action.search', 'Rechercher')"
        prepend-inner-icon="mdi-magnify"
        variant="outlined"
        density="compact"
        hide-details
        clearable
        max-width="360"
        @update:model-value="onSearch"
      />
      <v-spacer />
      <v-btn color="primary" prepend-icon="mdi-plus" @click="open(null)">
        {{ $t('music.ui.action.add', 'Ajouter') }}
      </v-btn>
    </div>

    <v-alert v-if="failed" type="error" variant="tonal" class="mb-4">
      {{ $t('music.ui.msg.load_failed', 'Chargement impossible.') }}
      <v-btn variant="text" @click="load">{{ $t('music.ui.action.chart_retry', 'Réessayer') }}</v-btn>
    </v-alert>

    <!-- The table emits its options on mount and on each page or sort change. -->
    <v-data-table-server
      :headers="headers"
      :items="rows"
      :items-length="total"
      :loading="loading"
      :page="table.page"
      :items-per-page="table.itemsPerPage"
      :items-per-page-options="[10, 20, 50]"
      @update:options="onOptions"
    >
      <template #item.actions="{ item }">
        <v-btn icon="mdi-pencil" variant="text" size="small" :aria-label="$t('music.ui.action.edit', 'Modifier')" @click="open(item)" />
        <v-btn icon="mdi-delete" variant="text" size="small" color="error" :aria-label="$t('music.ui.action.delete', 'Supprimer')" @click="remove(item)" />
      </template>
      <template #no-data>
        <PixelyEmptyState icon="mdi-music-box-multiple-outline" :title="$t('music.ui.msg.no_items', 'Aucun élément')" />
      </template>
    </v-data-table-server>

    <v-dialog v-model="dialog" max-width="560">
      <v-card :title="editing ? $t('music.ui.action.edit', 'Modifier') : $t('music.ui.action.add', 'Ajouter')">
        <v-card-text class="d-flex flex-column ga-3">
          <v-alert v-if="formError" type="error" variant="tonal" density="compact">{{ formError }}</v-alert>
          <template v-for="field in current" :key="field.key">
            <v-autocomplete
              v-if="field.relation"
              v-model="form[field.key]"
              :items="options[field.key] ?? []"
              :label="field.label"
              variant="outlined"
              density="compact"
              hide-details
              clearable
            />
            <v-combobox
              v-else-if="field.type === 'select'"
              v-model="form[field.key]"
              :items="field.options ?? choices[field.key]"
              :label="field.label"
              variant="outlined"
              density="compact"
              hide-details
            />
            <v-textarea
              v-else-if="field.key === 'bio'"
              v-model="form[field.key]"
              :label="field.label"
              variant="outlined"
              hide-details
            />
            <v-text-field
              v-else
              v-model="form[field.key]"
              :label="field.label"
              :type="field.type ?? 'text'"
              variant="outlined"
              density="compact"
              hide-details
            />
          </template>
        </v-card-text>
        <v-card-actions>
          <v-spacer />
          <v-btn variant="text" @click="dialog = false">{{ $t('music.ui.action.cancel', 'Annuler') }}</v-btn>
          <v-btn color="primary" :loading="saving" @click="save">{{ $t('music.ui.action.save', 'Enregistrer') }}</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </PixelyCard>
</template>
