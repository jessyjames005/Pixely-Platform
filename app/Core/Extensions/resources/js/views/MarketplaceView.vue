<script setup lang="ts">
import { computed, ref } from 'vue'
import { PixelyPageHeader } from '@design-system'
import { useNotify } from '@shared/composables/useNotify'

interface MarketplaceExtension {
  id: string
  name: string
  version: string
  category: string
  description: string
  author: string
  downloads: string
  installed: boolean
  compatible: boolean
}

const notify = useNotify()
const searchQuery = ref('')
const selectedCategory = ref('All')

const categories = ['All', 'Media', 'Governance', 'Content', 'Developer']

const extensions = ref<MarketplaceExtension[]>([
  {
    id: 'gallery',
    name: 'Gallery',
    version: '1.0.0',
    category: 'Media',
    description: 'Shared media management, photo uploads, albums, and EXIF metadata handling.',
    author: 'Pixely Core Team',
    downloads: '1.2k',
    installed: true,
    compatible: true,
  },
  {
    id: 'cinema-movie',
    name: 'CinemaMovie',
    version: '1.2.0',
    category: 'Content',
    description: 'Reference extension showcasing movie catalogues, TMDB API proxying, screenings, and actors.',
    author: 'Pixely Core Team',
    downloads: '980',
    installed: true,
    compatible: true,
  },
  {
    id: 'tuleap',
    name: 'Tuleap',
    version: '1.0.1',
    category: 'Governance',
    description: 'Sprint management dashboard, burndown charts, CAF capacity, and milestone analytics.',
    author: 'Pixely Contributors',
    downloads: '740',
    installed: true,
    compatible: true,
  },
  {
    id: 'files',
    name: 'Files Storage',
    version: '1.0.0',
    category: 'Media',
    description: 'Centralized filesystem abstraction, disk adapters, and secure asset downloads.',
    author: 'Pixely Core Team',
    downloads: '2.1k',
    installed: true,
    compatible: true,
  },
  {
    id: 'translations',
    name: 'Translations',
    version: '1.0.0',
    category: 'Content',
    description: 'Multilingual interface and content translation manager across Core and Extensions.',
    author: 'Pixely Core Team',
    downloads: '1.5k',
    installed: true,
    compatible: true,
  },
  {
    id: 'blog',
    name: 'Blog Engine',
    version: '1.1.0',
    category: 'Content',
    description: 'Editorial workflows, authors, categories, tags, scheduling, and SEO metadata.',
    author: 'Pixely Community',
    downloads: '450',
    installed: false,
    compatible: true,
  },
  {
    id: 'form-builder',
    name: 'Form Builder',
    version: '1.0.0',
    category: 'Developer',
    description: 'Typed dynamic forms, validation rules, submission exports, and spam protection.',
    author: 'Pixely Community',
    downloads: '320',
    installed: false,
    compatible: true,
  },
])

const filteredExtensions = computed(() => {
  return extensions.value.filter((ext) => {
    const matchesCategory = selectedCategory.value === 'All' || ext.category === selectedCategory.value
    const matchesSearch = ext.name.toLowerCase().includes(searchQuery.value.toLowerCase())
      || ext.description.toLowerCase().includes(searchQuery.value.toLowerCase())
    return matchesCategory && matchesSearch
  })
})

function installExtension(ext: MarketplaceExtension): void {
  notify.success(`Installing extension "${ext.name}" v${ext.version}...`)
  setTimeout(() => {
    ext.installed = true
    notify.success(`Extension "${ext.name}" successfully installed and registered.`)
  }, 1000)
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
          prepend-icon="mdi-refresh"
          variant="flat"
          to="/admin/extensions"
        >
          {{ $t('core.ui_extensions.action.manage_installed', 'Manage Installed') }}
        </v-btn>
      </template>
    </PixelyPageHeader>

    <!-- Search and Filters -->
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
              v-for="cat in categories"
              :key="cat"
              :color="selectedCategory === cat ? 'primary' : 'default'"
              :variant="selectedCategory === cat ? 'flat' : 'outlined'"
              @click="selectedCategory = cat"
            >
              {{ cat }}
            </v-chip>
          </div>
        </v-col>
      </v-row>
    </v-card>

    <!-- Extensions Grid -->
    <v-row>
      <v-col
        v-for="ext in filteredExtensions"
        :key="ext.id"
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
              <span class="text-subtitle-1 font-weight-bold">{{ ext.name }}</span>
              <div class="text-caption text-medium-emphasis">
                {{ $t('core.ui_extensions.msg.v_version_by_author', 'v:version • By :author', { version: ext.version, author: ext.author }) }}
              </div>
            </div>
            <v-chip
              size="small"
              :color="ext.installed ? 'success' : 'primary'"
              variant="tonal"
            >
              {{ ext.installed ? 'Installed' : 'Available' }}
            </v-chip>
          </div>

          <p class="text-body-2 text-medium-emphasis mb-4 flex-grow-1">
            {{ ext.description }}
          </p>

          <div class="d-flex align-center justify-space-between mt-auto pt-3 border-top">
            <div class="text-caption text-medium-emphasis">
              <v-icon
                icon="mdi-download"
                size="small"
                start
              />
              {{ $t('core.ui_extensions.msg.downloads_downloads', ':downloads downloads', { downloads: ext.downloads }) }}
            </div>
            <v-btn
              v-if="!ext.installed"
              size="small"
              color="primary"
              variant="flat"
              prepend-icon="mdi-download"
              @click="installExtension(ext)"
            >
              {{ $t('core.ui_extensions.action.install', 'Install') }}
            </v-btn>
            <v-btn
              v-else
              size="small"
              variant="tonal"
              disabled
            >
              {{ $t('core.ui_extensions.action.installed', 'Installed') }}
            </v-btn>
          </div>
        </v-card>
      </v-col>
    </v-row>
  </section>
</template>
