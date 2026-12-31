<script setup lang="ts">
// Extension Marketplace: lists the packages published by the Pixely Registry
// and shows, for each one, whether it is already installed or has an update.
// Installation itself goes through the Extension Manager (package .zip upload).
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { PixelyPageHeader } from '@design-system'
import { useApi } from '@shared/composables/useApi'
import { useAuthStore } from '@core/auth/store/auth.store'
import { useExtensionsStore } from '../store/extensions.store'
import { useRegistryStore } from '../store/registry.store'
import { buildMarketplaceEntries } from '../utils/marketplace'
import type { RegistryPackageType } from '../models/RegistryPackage'

const authStore = useAuthStore()
const extensionsStore = useExtensionsStore()
const registryStore = useRegistryStore()

const searchQuery = ref('')
const selectedType = ref<RegistryPackageType | null>(null)
const typeOptions: Array<{ value: RegistryPackageType | null; key: string; fallback: string }> = [
  { value: null, key: 'type_all', fallback: 'All' },
  { value: 'extension', key: 'type_extension', fallback: 'Extension' },
  { value: 'theme', key: 'type_theme', fallback: 'Theme' },
  { value: 'plugin', key: 'type_plugin', fallback: 'Plugin' },
  { value: 'platform', key: 'type_platform', fallback: 'Platform' },
]

const { loading, error, execute: fetchPackages } = useApi(registryStore.fetchPackages)
const { loading: loadingMore, error: loadMoreError, execute: loadMore } = useApi(registryStore.loadMore)

const canManageExtensions = computed(() => authStore.can('system.extensions.install'))
const entries = computed(() => buildMarketplaceEntries(registryStore.packages, extensionsStore.extensions))

function reload(): void {
  void fetchPackages({ query: searchQuery.value, type: selectedType.value })
}

// Debounce the search box so we do not query the Registry on every keystroke.
let searchTimer: ReturnType<typeof setTimeout> | undefined
watch(searchQuery, () => {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(reload, 300)
})
watch(selectedType, reload)
onBeforeUnmount(() => clearTimeout(searchTimer))

onMounted(() => {
  reload()
  // Installed extensions are needed to compute installed / update status.
  if (authStore.can('system.extensions.view')) {
    void extensionsStore.fetchExtensions()
  }
})

function formatDate(value: string): string {
  const date = new Date(value)
  return Number.isNaN(date.getTime()) ? '' : date.toLocaleDateString()
}
</script>

<template>
  <section class="marketplace-view">
    <PixelyPageHeader
      :title="$t('core.ui_extensions.title.extension_marketplace', 'Extension Marketplace')"
      :description="$t('core.ui_extensions.msg.discover_browse_and_install_official_and', 'Discover, browse and install official and community extensions from the Pixely Registry.')"
    >
      <template #actions>
        <v-btn
          color="primary"
          prepend-icon="mdi-puzzle"
          variant="flat"
          to="/admin/extensions"
        >
          {{ $t('core.ui_extensions.action.manage_installed', 'Manage Installed') }}
        </v-btn>
      </template>
    </PixelyPageHeader>

    <v-alert
      type="info"
      variant="tonal"
      density="compact"
      class="mb-4"
    >
      {{ $t('core.ui_extensions.msg.install_via_zip_hint', 'Packages are installed by uploading their .zip file. Use Install to open the upload dialog.') }}
    </v-alert>

    <v-card
      class="pa-4 mb-6"
      elevation="0"
      border
    >
      <v-row align="center">
        <v-col
          cols="12"
          md="6"
        >
          <v-text-field
            v-model="searchQuery"
            :label="$t('core.ui_extensions.object.form.search_marketplace_extensions', 'Search marketplace extensions')"
            prepend-inner-icon="mdi-magnify"
            density="compact"
            variant="outlined"
            clearable
            hide-details
          />
        </v-col>
        <v-col
          cols="12"
          md="6"
        >
          <div class="d-flex flex-wrap ga-2 justify-md-end">
            <v-chip
              v-for="option in typeOptions"
              :key="option.key"
              :color="selectedType === option.value ? 'primary' : 'default'"
              :variant="selectedType === option.value ? 'flat' : 'outlined'"
              @click="selectedType = option.value"
            >
              {{ $t(`core.ui_extensions.msg.${option.key}`, option.fallback) }}
            </v-chip>
          </div>
        </v-col>
      </v-row>
    </v-card>

    <v-progress-linear
      v-if="loading"
      indeterminate
      class="mb-4"
    />

    <v-alert
      v-if="error"
      type="error"
      variant="tonal"
      class="mb-4"
    >
      {{ $t('core.ui_extensions.msg.registry_unavailable', 'The Registry could not be reached.') }}
      <template #append>
        <v-btn
          variant="text"
          @click="reload"
        >
          {{ $t('core.ui_extensions.action.retry', 'Retry') }}
        </v-btn>
      </template>
    </v-alert>

    <p
      v-else-if="!loading && entries.length === 0"
      class="text-medium-emphasis text-center py-8"
    >
      {{ $t('core.ui_extensions.msg.no_packages', 'No package matches your search.') }}
    </p>

    <v-row>
      <v-col
        v-for="entry in entries"
        :key="`${entry.pkg.type}:${entry.pkg.package_id}`"
        cols="12"
        md="6"
        lg="4"
      >
        <v-card
          height="100%"
          class="d-flex flex-column pa-4"
          elevation="0"
          border
        >
          <div class="d-flex align-start justify-space-between mb-2">
            <div>
              <span class="text-subtitle-1 font-weight-bold">{{ entry.pkg.name }}</span>
              <div class="text-caption text-medium-emphasis">
                {{ entry.pkg.package_id }}
              </div>
            </div>
            <v-chip
              v-if="entry.status !== 'available'"
              size="small"
              :color="entry.status === 'installed' ? 'success' : 'warning'"
              variant="tonal"
            >
              {{ entry.status === 'installed'
                ? $t('core.ui_extensions.msg.status_installed', 'Installed')
                : $t('core.ui_extensions.msg.status_update_available', 'Update available') }}
            </v-chip>
          </div>

          <div class="d-flex flex-wrap ga-2 mb-3">
            <v-chip
              size="x-small"
              variant="outlined"
            >
              {{ entry.pkg.type }}
            </v-chip>
            <v-chip
              size="x-small"
              variant="outlined"
            >
              {{ entry.pkg.latest_release.channel }}
            </v-chip>
          </div>

          <div class="text-body-2 text-medium-emphasis flex-grow-1">
            <div>
              {{ $t('core.ui_extensions.msg.latest_version', 'Latest: v:version', { version: entry.pkg.latest_release.version }) }}
            </div>
            <div v-if="entry.installed">
              {{ $t('core.ui_extensions.msg.installed_version', 'Installed: v:version', { version: entry.installed.version }) }}
            </div>
            <div class="text-caption">
              {{ $t('core.ui_extensions.msg.published_on', 'Published on :date', { date: formatDate(entry.pkg.latest_release.published_at) }) }}
            </div>
          </div>

          <div
            v-if="canManageExtensions && entry.pkg.type === 'extension' && entry.status !== 'installed'"
            class="d-flex justify-end mt-auto pt-3 border-top"
          >
            <v-btn
              v-if="entry.status === 'update_available' && entry.installed"
              size="small"
              color="warning"
              variant="flat"
              prepend-icon="mdi-upload"
              :to="{ path: '/admin/extensions', query: { update: entry.installed.id } }"
            >
              {{ $t('core.ui_extensions.action.update', 'Update') }}
            </v-btn>
            <v-btn
              v-else
              size="small"
              color="primary"
              variant="flat"
              prepend-icon="mdi-download"
              :to="{ path: '/admin/extensions', query: { install: '1' } }"
            >
              {{ $t('core.ui_extensions.action.install', 'Install') }}
            </v-btn>
          </div>
        </v-card>
      </v-col>
    </v-row>

    <div
      v-if="registryStore.hasMore"
      class="d-flex flex-column align-center mt-6 ga-2"
    >
      <v-btn
        variant="tonal"
        :loading="loadingMore"
        @click="loadMore()"
      >
        {{ $t('core.ui_extensions.action.load_more', 'Load more') }}
      </v-btn>
      <span
        v-if="loadMoreError"
        class="text-caption text-error"
      >
        {{ $t('core.ui_extensions.msg.registry_unavailable', 'The Registry could not be reached.') }}
      </span>
    </div>
  </section>
</template>
