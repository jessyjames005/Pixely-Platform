<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useWebsiteStore } from '../store/website.store'
import type { WebsiteMenu, WebsiteMenuItem } from '../models/website'
import { ApiClientError } from '@shared/services/apiClient'
import { PixelyPageHeader } from '@design-system'
import { useNotify } from '@shared/composables/useNotify'
import { useConfirmDialog } from '@shared/composables/useConfirmDialog'

const store = useWebsiteStore()
const notify = useNotify()
const { confirm } = useConfirmDialog()

const dialog = ref(false)
const editing = ref<WebsiteMenu | null>(null)
const saving = ref(false)
const error = ref('')
const form = ref({ name: '', code: '', items: [] as WebsiteMenuItem[] })

function blankItem(): WebsiteMenuItem {
  return { id: '', type: 'page', title: '', targetUrl: null, pageId: null, extensionId: null, slug: null, sortOrder: form.value.items.length, active: true }
}

function openCreate(): void {
  editing.value = null
  form.value = { name: '', code: '', items: [] }
  error.value = ''
  dialog.value = true
}

function openEdit(menu: WebsiteMenu): void {
  editing.value = menu
  form.value = { name: menu.name, code: menu.code, items: menu.items.map((item) => ({ ...item })) }
  error.value = ''
  dialog.value = true
}

function addItem(): void {
  form.value.items.push(blankItem())
}

function removeItem(index: number): void {
  form.value.items.splice(index, 1)
  form.value.items.forEach((item, itemIndex) => { item.sortOrder = itemIndex })
}

async function save(): Promise<void> {
  saving.value = true
  error.value = ''
  try {
    if (editing.value) {
      await store.updateMenu(editing.value.id, form.value)
      notify.success('Menu updated successfully.')
    } else {
      await store.createMenu(form.value)
      notify.success('Menu created successfully.')
    }
    dialog.value = false
  } catch (cause) {
    error.value = cause instanceof ApiClientError ? cause.message : 'Unable to save the menu.'
  } finally {
    saving.value = false
  }
}

async function remove(menu: WebsiteMenu): Promise<void> {
  const confirmed = await confirm({
    title: 'Delete menu',
    message: `Delete “${menu.name}”? This cannot be undone.`,
    confirmText: 'Delete',
  })
  if (!confirmed) return

  try {
    await store.deleteMenu(menu.id)
    notify.success('Menu deleted.')
  } catch (cause) {
    error.value = cause instanceof ApiClientError ? cause.message : 'Unable to delete the menu.'
  }
}

onMounted(() => store.fetchMenus())
</script>

<template>
  <section class="website-menus-view">
    <PixelyPageHeader
      title="Website menus"
      description="Manage public navigation menus, hierarchy and structured menu items."
    >
      <template #actions>
        <v-btn
          color="primary"
          prepend-icon="mdi-plus"
          variant="flat"
          @click="openCreate"
        >
          New menu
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

    <v-row>
      <v-col
        v-for="menu in store.menus"
        :key="menu.id"
        cols="12"
        md="6"
        lg="4"
      >
        <v-card
          height="100%"
          elevation="0"
          border
        >
          <v-card-title class="font-weight-bold">
            {{ menu.name }}
          </v-card-title>
          <v-card-subtitle class="text-caption">
            Code: {{ menu.code }}
          </v-card-subtitle>
          <v-card-text>
            <v-list density="compact">
              <v-list-item
                v-for="item in menu.items"
                :key="item.id"
                :title="item.title"
              >
                <template #prepend>
                  <v-icon
                    :icon="item.active ? 'mdi-link' : 'mdi-link-off'"
                    size="small"
                  />
                </template>
              </v-list-item>
              <v-list-item
                v-if="menu.items.length === 0"
                title="No items configured"
                class="text-medium-emphasis"
              />
            </v-list>
          </v-card-text>
          <v-card-actions>
            <v-btn
              variant="text"
              color="primary"
              size="small"
              @click="openEdit(menu)"
            >
              Edit
            </v-btn>
            <v-spacer />
            <v-btn
              icon="mdi-delete"
              variant="text"
              size="small"
              color="error"
              @click="remove(menu)"
            />
          </v-card-actions>
        </v-card>
      </v-col>
    </v-row>

    <v-dialog
      v-model="dialog"
      max-width="900"
      persistent
    >
      <v-card :title="editing ? 'Edit menu' : 'New menu'">
        <v-card-text>
          <v-row>
            <v-col
              cols="12"
              md="6"
            >
              <v-text-field
                v-model="form.name"
                label="Name"
                density="compact"
                variant="outlined"
              />
            </v-col>
            <v-col
              cols="12"
              md="6"
            >
              <v-text-field
                v-model="form.code"
                label="Code"
                density="compact"
                variant="outlined"
              />
            </v-col>
          </v-row>
          <div class="d-flex align-center mb-2 mt-4">
            <span class="text-subtitle-1 font-weight-medium">Menu Items</span>
            <v-spacer />
            <v-btn
              size="small"
              variant="tonal"
              prepend-icon="mdi-plus"
              color="primary"
              @click="addItem"
            >
              Add item
            </v-btn>
          </div>
          <v-card
            v-for="(item, index) in form.items"
            :key="index"
            variant="outlined"
            class="mb-3 pa-3"
          >
            <v-row align="center">
              <v-col
                cols="12"
                md="3"
              >
                <v-text-field
                  v-model="item.title"
                  label="Title"
                  density="compact"
                  variant="outlined"
                  hide-details
                />
              </v-col>
              <v-col
                cols="12"
                md="2"
              >
                <v-select
                  v-model="item.type"
                  label="Type"
                  :items="['page', 'extension', 'external']"
                  density="compact"
                  variant="outlined"
                  hide-details
                />
              </v-col>
              <v-col
                cols="12"
                md="5"
              >
                <v-text-field
                  v-model="item.targetUrl"
                  label="Target URL"
                  density="compact"
                  variant="outlined"
                  hide-details
                />
              </v-col>
              <v-col
                cols="12"
                md="2"
                class="d-flex justify-end align-center ga-2"
              >
                <v-switch
                  v-model="item.active"
                  label="Active"
                  density="compact"
                  hide-details
                />
                <v-btn
                  icon="mdi-delete"
                  variant="text"
                  size="small"
                  color="error"
                  @click="removeItem(index)"
                />
              </v-col>
            </v-row>
          </v-card>
        </v-card-text>
        <v-card-actions>
          <v-spacer />
          <v-btn
            variant="text"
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
