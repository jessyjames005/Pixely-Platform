<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useWebsiteStore } from '../store/website.store'
import type { PageStatus, WebsitePage } from '../models/website'
import { ApiClientError } from '@shared/services/apiClient'
import { PixelyPageHeader } from '@design-system'
import { useNotify } from '@shared/composables/useNotify'
import { useConfirmDialog } from '@shared/composables/useConfirmDialog'

const store = useWebsiteStore()
const notify = useNotify()
const { confirm } = useConfirmDialog()

const search = ref('')
const dialog = ref(false)
const editing = ref<WebsitePage | null>(null)
const saving = ref(false)
const error = ref('')
const form = ref({ title: '', slug: '', status: 'draft' as PageStatus, template: 'default' })

const headers = [
  { title: 'Title', key: 'title' },
  { title: 'Slug', key: 'slug' },
  { title: 'Status', key: 'status' },
  { title: 'Template', key: 'template' },
  { title: '', key: 'actions', sortable: false, align: 'end' as const },
]

const isEditing = computed(() => editing.value !== null)

function openCreate(): void {
  editing.value = null
  form.value = { title: '', slug: '', status: 'draft', template: 'default' }
  error.value = ''
  dialog.value = true
}

function openEdit(page: WebsitePage): void {
  editing.value = page
  form.value = { title: page.title, slug: page.slug, status: page.status, template: page.template }
  error.value = ''
  dialog.value = true
}

async function save(): Promise<void> {
  saving.value = true
  error.value = ''
  try {
    if (editing.value) {
      await store.updatePage(editing.value.id, form.value)
      notify.success('Page updated successfully.')
    } else {
      await store.createPage(form.value)
      notify.success('Page created successfully.')
    }
    dialog.value = false
  } catch (cause) {
    error.value = cause instanceof ApiClientError ? cause.message : 'Unable to save the page.'
  } finally {
    saving.value = false
  }
}

async function remove(page: WebsitePage): Promise<void> {
  const confirmed = await confirm({
    title: 'Delete page',
    message: `Delete “${page.title}”? This action cannot be undone.`,
    confirmText: 'Delete',
  })
  if (!confirmed) return

  try {
    await store.deletePage(page.id)
    notify.success('Page deleted.')
  } catch (cause) {
    error.value = cause instanceof ApiClientError ? cause.message : 'Unable to delete the page.'
  }
}

async function reload(): Promise<void> {
  await store.fetchPages(search.value)
}

onMounted(reload)
</script>

<template>
  <section class="website-pages-view">
    <PixelyPageHeader
      title="Website pages"
      description="Manage the pages exposed by the Website Engine (single-site installation context)."
    >
      <template #actions>
        <v-btn
          color="primary"
          prepend-icon="mdi-plus"
          variant="flat"
          @click="openCreate"
        >
          New page
        </v-btn>
      </template>
    </PixelyPageHeader>

    <v-alert
      v-if="error"
      type="error"
      variant="tonal"
      class="mb-4"
    >
      {{ error }}
    </v-alert>

    <v-card
      elevation="0"
      border
    >
      <v-card-text class="pb-2">
        <v-text-field
          v-model="search"
          label="Search pages"
          prepend-inner-icon="mdi-magnify"
          clearable
          density="compact"
          variant="outlined"
          hide-details
          @keyup.enter="reload"
        />
      </v-card-text>
      <v-data-table
        :headers="headers"
        :items="store.pages"
        :loading="store.loadingPages"
        item-value="id"
      >
        <template #no-data>
          <div class="py-6 text-center text-medium-emphasis">
            No pages found in this site installation.
          </div>
        </template>
        <template #item.status="{ item }">
          <v-chip
            size="small"
            :color="item.status === 'published' ? 'success' : undefined"
            variant="tonal"
          >
            {{ item.status }}
          </v-chip>
        </template>
        <template #item.actions="{ item }">
          <v-btn
            icon="mdi-pencil"
            variant="text"
            size="small"
            aria-label="Edit page"
            @click="openEdit(item)"
          />
          <v-btn
            icon="mdi-delete"
            variant="text"
            size="small"
            color="error"
            aria-label="Delete page"
            @click="remove(item)"
          />
        </template>
      </v-data-table>
    </v-card>

    <v-dialog
      v-model="dialog"
      max-width="620"
      persistent
    >
      <v-card :title="isEditing ? 'Edit page' : 'New page'">
        <v-card-text class="d-flex flex-column ga-3 pt-3">
          <v-text-field
            v-model="form.title"
            label="Title"
            autofocus
            density="compact"
            variant="outlined"
          />
          <v-text-field
            v-model="form.slug"
            label="Slug"
            hint="Leave empty to generate it from the title."
            persistent-hint
            density="compact"
            variant="outlined"
          />
          <v-select
            v-model="form.status"
            label="Status"
            :items="['draft', 'published', 'archived']"
            density="compact"
            variant="outlined"
          />
          <v-text-field
            v-model="form.template"
            label="Template"
            density="compact"
            variant="outlined"
          />
        </v-card-text>
        <v-card-actions>
          <v-spacer />
          <v-btn
            variant="text"
            :disabled="saving"
            @click="dialog = false"
          >
            Cancel
          </v-btn>
          <v-btn
            color="primary"
            :loading="saving"
            @click="save"
          >
            Save
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </section>
</template>
