<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useWebsiteStore } from '../store/website.store'
import type { PageStatus, WebsitePage } from '../models/website'
import { ApiClientError } from '@shared/services/apiClient'
import { PixelyPageHeader, PixelyCard, PixelyEmptyState } from '@design-system'
import { useNotify } from '@shared/composables/useNotify'
import { useConfirmDialog } from '@shared/composables/useConfirmDialog'
import { translate } from '@shared/plugins/i18n'

const store = useWebsiteStore()
const notify = useNotify()
const { confirm } = useConfirmDialog()

const search = ref('')
const dialog = ref(false)
const editing = ref<WebsitePage | null>(null)
const saving = ref(false)
const error = ref('')
const form = ref({ title: '', slug: '', status: 'draft' as PageStatus, template: 'default' })

const headers = computed(() => [
  { title: translate('core.ui_website.object.form.title_2', 'Title'), key: 'title' },
  { title: translate('core.ui_website.object.form.slug_2', 'Slug'), key: 'slug' },
  { title: translate('core.ui_website.object.form.status_2', 'Status'), key: 'status' },
  { title: translate('core.ui_website.object.form.template_2', 'Template'), key: 'template' },
  { title: '', key: 'actions', sortable: false, align: 'end' as const },
])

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
      notify.success(translate('core.ui_website.msg.page_updated_successfully', 'Page updated successfully.'))
    } else {
      await store.createPage(form.value)
      notify.success(translate('core.ui_website.msg.page_created_successfully', 'Page created successfully.'))
    }
    dialog.value = false
  } catch (cause) {
    error.value = cause instanceof ApiClientError ? cause.message : translate('core.ui_website.msg.unable_to_save_the_page', 'Unable to save the page.')
  } finally {
    saving.value = false
  }
}

async function remove(page: WebsitePage): Promise<void> {
  const confirmed = await confirm({
    title: translate('core.ui_website.title.delete_page', 'Delete page'),
    message: translate('core.ui_website.msg.delete_title_this_action_cannot_be', 'Delete “:title”? This action cannot be undone.', { title: page.title }),
    confirmText: translate('core.ui_website.action.delete', 'Delete'),
  })
  if (!confirmed) return

  try {
    await store.deletePage(page.id)
    notify.success(translate('core.ui_website.msg.page_deleted', 'Page deleted.'))
  } catch (cause) {
    error.value = cause instanceof ApiClientError ? cause.message : translate('core.ui_website.msg.unable_to_delete_the_page', 'Unable to delete the page.')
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
      :title="$t('core.ui_website.title.website_pages', 'Website pages')"
      :description="$t('core.ui_website.msg.manage_the_pages_exposed_by_the', 'Manage the pages exposed by the Website Engine (single-site installation context).')"
    >
      <template #actions>
        <v-btn
          color="primary"
          prepend-icon="mdi-plus"
          variant="flat"
          @click="openCreate"
        >
          {{ $t('core.ui_website.action.new_page', 'New page') }}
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

    <PixelyCard accent="core">
      <v-card-text class="pb-2">
        <v-text-field
          v-model="search"
          :label="$t('core.ui_website.object.form.search_pages', 'Search pages')"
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
          <PixelyEmptyState
            icon="mdi-file-document-outline"
            :title="$t('core.ui_website.msg.no_pages_found_in_this_site', 'No pages found in this site installation.')"
          />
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
            :aria-label="$t('core.ui_website.msg.edit_page', 'Edit page')"
            @click="openEdit(item)"
          />
          <v-btn
            icon="mdi-delete"
            variant="text"
            size="small"
            color="error"
            :aria-label="$t('core.ui_website.msg.delete_page', 'Delete page')"
            @click="remove(item)"
          />
        </template>
      </v-data-table>
    </PixelyCard>

    <v-dialog
      v-model="dialog"
      max-width="620"
      persistent
    >
      <v-card :title="isEditing ? 'Edit page' : 'New page'">
        <v-card-text class="d-flex flex-column ga-3 pt-3">
          <v-text-field
            v-model="form.title"
            :label="$t('core.ui_website.object.form.title', 'Title')"
            autofocus
            density="compact"
            variant="outlined"
          />
          <v-text-field
            v-model="form.slug"
            :label="$t('core.ui_website.object.form.slug', 'Slug')"
            :hint="$t('core.ui_website.object.form.leave_empty_to_generate_it_from', 'Leave empty to generate it from the title.')"
            persistent-hint
            density="compact"
            variant="outlined"
          />
          <v-select
            v-model="form.status"
            :label="$t('core.ui_website.object.form.status', 'Status')"
            :items="['draft', 'published', 'archived']"
            density="compact"
            variant="outlined"
          />
          <v-text-field
            v-model="form.template"
            :label="$t('core.ui_website.object.form.template', 'Template')"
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
            {{ $t('core.ui_website.action.cancel', 'Cancel') }}
          </v-btn>
          <v-btn
            color="primary"
            :loading="saving"
            @click="save"
          >
            {{ $t('core.ui_website.action.save', 'Save') }}
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </section>
</template>
