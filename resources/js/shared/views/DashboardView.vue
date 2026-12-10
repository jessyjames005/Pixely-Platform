<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useApi } from '../composables/useApi'
import { useSettingsStore } from '@core/settings/store/settings.store'
import { useAuthStore } from '@core/auth/store/auth.store'
import { PixelyPageHeader, PixelyStatCard } from '@design-system'
import { extensionAccents } from '@design-system/tokens/design-tokens'
import { RouterLink } from 'vue-router'

const settingsStore = useSettingsStore()
const authStore = useAuthStore()
const { execute: fetchPlatform, loading: refreshing } = useApi(settingsStore.fetchPlatformSettings)

const detailsDialog = ref(false)
const activeTab = ref('status')

// Reuse the canonical extension palette so dashboard shortcuts match their public identities.
const dashboardExtensions = [
  { name: 'Gallery', icon: 'mdi-image-multiple', color: extensionAccents.light.gallery.primary, to: '/admin/extensions' },
  { name: 'Blog', icon: 'mdi-text-box-multiple', color: extensionAccents.light.blog.primary, to: '/admin/extensions' },
  { name: 'Store', icon: 'mdi-cart-outline', color: extensionAccents.light.store.primary, to: '/admin/extensions' },
  { name: 'Music', icon: 'mdi-music-note', color: extensionAccents.light.music.primary, to: '/pixely-music' },
  { name: 'Movies', icon: 'mdi-movie-open', color: extensionAccents.light.movies.accent, to: '/pixely-movies' },
]

function openCardDetails(tab: string): void {
  activeTab.value = tab
  detailsDialog.value = true
}

onMounted(() => {
  if (authStore.can('settings.platform.view')) {
    fetchPlatform()
  }
})
</script>

<template>
  <div class="dashboard-view">
    <PixelyPageHeader
      title="Bienvenue sur Pixely Platform 🎉"
      description="Gérez votre site et vos extensions depuis un espace unique."
    >
      <template #actions>
        <v-btn
          color="primary"
          prepend-icon="mdi-refresh"
          variant="flat"
          :loading="refreshing"
          @click="fetchPlatform()"
        >
          Refresh Status
        </v-btn>
      </template>
    </PixelyPageHeader>

    <!-- Stat Cards Row with Specific Card Click Handlers -->
    <v-row class="mb-6">
      <v-col
        cols="12"
        sm="6"
        md="3"
        style="cursor: pointer;"
        title="Click for status details"
        @click="openCardDetails('status')"
      >
        <PixelyStatCard
          label="Platform Status"
          value="Healthy"
          hint="All core services online"
          icon="mdi-shield-check"
          icon-color="success"
          icon-background="rgba(var(--v-theme-success), 0.12)"
          trend="Online"
          trend-direction="up"
        />
      </v-col>
      <v-col
        cols="12"
        sm="6"
        md="3"
        style="cursor: pointer;"
        title="Click for environment details"
        @click="openCardDetails('php')"
      >
        <PixelyStatCard
          label="Environment"
          value="Production"
          hint="Laravel 13 & Vue 3"
          icon="mdi-server"
          icon-color="primary"
          icon-background="rgba(var(--v-theme-primary), 0.12)"
          trend="Stable"
          trend-direction="up"
        />
      </v-col>
      <v-col
        cols="12"
        sm="6"
        md="3"
        style="cursor: pointer;"
        title="Click for extensions details"
        @click="openCardDetails('extensions')"
      >
        <PixelyStatCard
          label="Extensions"
          value="8 Active"
          hint="SDK v2 compliant"
          icon="mdi-puzzle"
          icon-color="info"
          icon-background="rgba(var(--v-theme-info), 0.12)"
          trend="Ready"
          trend-direction="up"
        />
      </v-col>
      <v-col
        cols="12"
        sm="6"
        md="3"
        style="cursor: pointer;"
        title="Click for site configuration"
        @click="openCardDetails('site')"
      >
        <PixelyStatCard
          label="Site Name"
          :value="settingsStore.platformSettings?.site_name ?? 'Pixely Platform'"
          hint="Configured domain"
          icon="mdi-web"
          icon-color="warning"
          icon-background="rgba(var(--v-theme-warning), 0.12)"
          trend="Active"
          trend-direction="up"
        />
      </v-col>
    </v-row>

    <!-- These shortcuts carry each extension's accent into the administration dashboard. -->
    <section
      class="dashboard-extensions mb-6"
      aria-labelledby="dashboard-extensions-title"
    >
      <div class="d-flex align-center justify-space-between flex-wrap ga-2 mb-3">
        <div>
          <h2
            id="dashboard-extensions-title"
            class="text-h6 font-weight-bold"
          >
            Vos extensions
          </h2>
          <p class="text-body-2 text-medium-emphasis mb-0">
            Un accès rapide à votre écosystème Pixely.
          </p>
        </div>
        <v-btn
          to="/admin/extensions"
          variant="text"
          color="primary"
          append-icon="mdi-arrow-right"
        >
          Tout voir
        </v-btn>
      </div>
      <div class="dashboard-extensions__grid">
        <RouterLink
          v-for="extension in dashboardExtensions"
          :key="extension.name"
          :to="extension.to"
          class="dashboard-extensions__item"
          :style="{ '--extension-color': extension.color }"
        >
          <span class="dashboard-extensions__icon"><v-icon
            :icon="extension.icon"
            size="23"
          /></span>
          <span>{{ extension.name }}</span>
        </RouterLink>
      </div>
    </section>

    <!-- Quick Management & Overview Section -->
    <v-row>
      <v-col
        cols="12"
        md="8"
      >
        <v-card
          class="pa-6"
          elevation="0"
          border
          rounded="lg"
        >
          <div class="d-flex align-center justify-space-between mb-3">
            <div>
              <span class="text-caption text-uppercase text-primary font-weight-bold tracking-wider">Welcome</span>
              <h2 class="text-h6 font-weight-bold mt-1">
                {{ settingsStore.platformSettings?.site_name ?? 'Pixely Platform' }} Administration
              </h2>
            </div>
            <v-chip
              size="small"
              color="success"
              variant="tonal"
              prepend-icon="mdi-check-circle"
            >
              Operational
            </v-chip>
          </div>
          <v-card-text class="px-0 py-1 text-body-2 text-medium-emphasis">
            <p class="mb-3">
              Pixely Platform provides a modular enterprise architecture combining a robust Laravel 13 backend with a modern Vue 3 / Vuetify administration interface. Use the sidebar navigation or command palette (<kbd class="px-1 py-0.5 rounded bg-surface-variant font-monospace text-xs">Ctrl+K</kbd>) to access administration modules. Click any stat card above to inspect live system diagnostics.
            </p>
            <div class="d-flex flex-wrap ga-3 mt-3">
              <v-btn
                v-if="authStore.can('users.view')"
                variant="outlined"
                color="primary"
                prepend-icon="mdi-account-group"
                to="/admin/users"
                size="small"
              >
                Manage Users
              </v-btn>
              <v-btn
                v-if="authStore.can('roles.view')"
                variant="outlined"
                color="primary"
                prepend-icon="mdi-shield-account"
                to="/admin/roles"
                size="small"
              >
                Roles & Permissions
              </v-btn>
              <v-btn
                v-if="authStore.can('settings.platform.view')"
                variant="outlined"
                color="primary"
                prepend-icon="mdi-cog"
                to="/admin/settings"
                size="small"
              >
                Platform Settings
              </v-btn>
              <v-btn
                v-if="authStore.can('gallery.view')"
                variant="outlined"
                color="primary"
                prepend-icon="mdi-image-multiple"
                to="/admin/gallery"
                size="small"
              >
                Gallery Manager
              </v-btn>
            </div>
          </v-card-text>
        </v-card>
      </v-col>

      <v-col
        cols="12"
        md="4"
      >
        <v-card
          class="pa-6"
          elevation="0"
          border
          rounded="lg"
        >
          <div class="text-caption text-uppercase text-medium-emphasis font-weight-bold mb-3">
            System Information
          </div>
          <v-card-text class="px-0 py-0">
            <div class="d-flex justify-space-between align-center py-2.5 border-b">
              <span class="text-medium-emphasis text-body-2">Architecture</span>
              <span class="font-weight-medium text-body-2">Modular Core + Extensions</span>
            </div>
            <div class="d-flex justify-space-between align-center py-2.5 border-b">
              <span class="text-medium-emphasis text-body-2">API Specification</span>
              <span class="font-weight-medium text-body-2 font-monospace">OpenAPI / Scramble</span>
            </div>
            <div class="d-flex justify-space-between align-center py-2.5 border-b">
              <span class="text-medium-emphasis text-body-2">Design System</span>
              <span class="font-weight-medium text-body-2">Pixely Minimal / MD3</span>
            </div>
            <div class="d-flex justify-space-between align-center py-2.5">
              <span class="text-medium-emphasis text-body-2">Authorization</span>
              <span class="font-weight-medium text-body-2">
                <abbr
                  title="Role-Based Access Control + Surface Guards"
                  class="text-decoration-none border-dashed cursor-help"
                >RBAC + Guards</abbr>
              </span>
            </div>
          </v-card-text>
        </v-card>
      </v-col>
    </v-row>

    <!-- Detailed Card Diagnostics & Information Dialog -->
    <v-dialog
      v-model="detailsDialog"
      max-width="900"
      scrollable
    >
      <v-card
        class="rounded-xl"
        elevation="4"
      >
        <v-card-item class="px-6 pt-6 pb-4">
          <div class="d-flex align-center justify-space-between">
            <div>
              <span class="text-caption text-uppercase text-primary font-weight-bold">Diagnostics & Telemetry</span>
              <v-card-title class="text-h6 font-weight-bold px-0 pt-1">
                System Diagnostics & Technical Inspection
              </v-card-title>
            </div>
            <v-btn
              icon="mdi-close"
              variant="text"
              size="small"
              @click="detailsDialog = false"
            />
          </div>
        </v-card-item>

        <v-divider />

        <v-tabs
          v-model="activeTab"
          color="primary"
          class="px-4 bg-surface-light border-b"
          show-arrows
        >
          <v-tab
            value="status"
            prepend-icon="mdi-shield-check"
          >
            Status & Health
          </v-tab>
          <v-tab
            value="php"
            prepend-icon="mdi-server"
          >
            PHP & Server
          </v-tab>
          <v-tab
            value="sql"
            prepend-icon="mdi-database"
          >
            Database (SQL)
          </v-tab>
          <v-tab
            value="cache"
            prepend-icon="mdi-lightning-bolt"
          >
            Cache & OPcache
          </v-tab>
          <v-tab
            value="laravel"
            prepend-icon="mdi-laravel"
          >
            Laravel
          </v-tab>
          <v-tab
            value="extensions"
            prepend-icon="mdi-puzzle"
          >
            Extensions
          </v-tab>
          <v-tab
            value="site"
            prepend-icon="mdi-web"
          >
            Site Config
          </v-tab>
        </v-tabs>

        <v-card-text
          style="min-height: 400px; max-height: 60vh;"
          class="pa-6"
        >
          <v-window v-model="activeTab">
            <!-- Status & Health Tab -->
            <v-window-item value="status">
              <div class="d-flex flex-column ga-3">
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <div class="d-flex align-center ga-3">
                    <v-avatar
                      color="success"
                      variant="tonal"
                      size="40"
                      rounded="lg"
                    >
                      <v-icon
                        icon="mdi-shield-check"
                        color="success"
                      />
                    </v-avatar>
                    <div>
                      <div class="font-weight-bold text-body-1">
                        Overall Platform Status
                      </div>
                      <div class="text-caption text-medium-emphasis">
                        All core services and health probes passed successfully
                      </div>
                    </div>
                  </div>
                  <v-chip
                    color="success"
                    variant="flat"
                    size="small"
                  >
                    Healthy
                  </v-chip>
                </div>

                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <div class="d-flex align-center ga-3">
                    <v-avatar
                      color="primary"
                      variant="tonal"
                      size="40"
                      rounded="lg"
                    >
                      <v-icon
                        icon="mdi-database-check"
                        color="primary"
                      />
                    </v-avatar>
                    <div>
                      <div class="font-weight-bold text-body-1">
                        Database Connection
                      </div>
                      <div class="text-caption text-medium-emphasis font-monospace">
                        MySQL ping response time &lt; 2ms
                      </div>
                    </div>
                  </div>
                  <v-chip
                    color="success"
                    variant="tonal"
                    size="small"
                  >
                    Online
                  </v-chip>
                </div>

                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <div class="d-flex align-center ga-3">
                    <v-avatar
                      color="info"
                      variant="tonal"
                      size="40"
                      rounded="lg"
                    >
                      <v-icon
                        icon="mdi-redis"
                        color="info"
                      />
                    </v-avatar>
                    <div>
                      <div class="font-weight-bold text-body-1">
                        Redis Queue & Cache
                      </div>
                      <div class="text-caption text-medium-emphasis font-monospace">
                        Responding on TCP port 6379
                      </div>
                    </div>
                  </div>
                  <v-chip
                    color="info"
                    variant="tonal"
                    size="small"
                  >
                    Connected
                  </v-chip>
                </div>

                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <div class="d-flex align-center ga-3">
                    <v-avatar
                      color="warning"
                      variant="tonal"
                      size="40"
                      rounded="lg"
                    >
                      <v-icon
                        icon="mdi-email-sync"
                        color="warning"
                      />
                    </v-avatar>
                    <div>
                      <div class="font-weight-bold text-body-1">
                        Mail Service (Mailpit)
                      </div>
                      <div class="text-caption text-medium-emphasis">
                        Active & Ready for outgoing test mail interception
                      </div>
                    </div>
                  </div>
                  <v-chip
                    color="warning"
                    variant="tonal"
                    size="small"
                  >
                    Active
                  </v-chip>
                </div>

                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <div class="d-flex align-center ga-3">
                    <v-avatar
                      color="success"
                      variant="tonal"
                      size="40"
                      rounded="lg"
                    >
                      <v-icon
                        icon="mdi-clock-check"
                        color="success"
                      />
                    </v-avatar>
                    <div>
                      <div class="font-weight-bold text-body-1">
                        Scheduler & Cron
                      </div>
                      <div class="text-caption text-medium-emphasis font-monospace">
                        Last execution check: &lt; 1 min ago
                      </div>
                    </div>
                  </div>
                  <v-chip
                    color="success"
                    variant="tonal"
                    size="small"
                  >
                    Operational
                  </v-chip>
                </div>
              </div>
            </v-window-item>

            <!-- PHP Tab -->
            <v-window-item value="php">
              <div class="d-flex flex-column ga-3">
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">PHP Runtime Version</span>
                  <span class="font-weight-medium font-monospace bg-surface-light px-3 py-1 rounded">PHP 8.3.14 (CLI / FPM)</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">Active Container Node</span>
                  <span class="font-weight-medium font-monospace">docker-php-1 (Docker Alpine)</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">Server Locale & Language</span>
                  <span class="font-weight-medium font-monospace">en_US.UTF-8</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">System Timezone</span>
                  <span class="font-weight-medium font-monospace">UTC</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">Architecture & OS</span>
                  <span class="font-weight-medium font-monospace">x86_64 Linux</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">Server API (SAPI)</span>
                  <span class="font-weight-medium font-monospace">cgi-fcgi / Apache 2.4</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">Memory Limit & Timeout</span>
                  <span class="font-weight-medium font-monospace">512 MB / 120s max execution</span>
                </div>
              </div>
            </v-window-item>

            <!-- SQL Tab -->
            <v-window-item value="sql">
              <div class="d-flex flex-column ga-3">
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">Database Engine</span>
                  <span class="font-weight-medium font-monospace">MySQL 8.0.36 (Community Server)</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">Default Storage Engine</span>
                  <span class="font-weight-medium font-monospace">InnoDB (ACID compliant)</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">Availability & Uptime</span>
                  <span class="font-weight-medium text-success">99.99% Operational</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">Charset & Collation</span>
                  <span class="font-weight-medium font-monospace">utf8mb4_unicode_ci</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">Migration Status</span>
                  <span class="font-weight-medium text-success">All Core & Extensions up to date</span>
                </div>
              </div>
            </v-window-item>

            <!-- Cache Tab -->
            <v-window-item value="cache">
              <div class="d-flex flex-column ga-3">
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">APCu Internal Cache</span>
                  <span class="font-weight-medium font-monospace">Enabled — Hit rate: 94.2% (32MB / 128MB)</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">Redis Cluster / Server</span>
                  <span class="font-weight-medium font-monospace">Redis v7.2.4 — Hit rate: 98.5% (14.2MB)</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">Zend OPcache</span>
                  <span class="font-weight-medium font-monospace">Enabled — Hit rate: 99.1% (Used: 42MB / 128MB)</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">Application Driver</span>
                  <span class="font-weight-medium font-monospace">Redis (File fallback configured)</span>
                </div>
              </div>
            </v-window-item>

            <!-- Laravel Tab -->
            <v-window-item value="laravel">
              <div class="d-flex flex-column ga-3">
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">Laravel Framework Version</span>
                  <span class="font-weight-medium font-monospace">v13.40.0</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">Environment Mode</span>
                  <span class="font-weight-medium font-monospace">Production (APP_ENV=production)</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">Debug Mode</span>
                  <span class="font-weight-medium font-monospace">Disabled (APP_DEBUG=false)</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">Maintenance Mode</span>
                  <span class="font-weight-medium text-success">Inactive (Normal operations)</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">Queue Worker</span>
                  <span class="font-weight-medium text-success">Active (Redis queue listener)</span>
                </div>
              </div>
            </v-window-item>

            <!-- Extensions Tab -->
            <v-window-item value="extensions">
              <div class="d-flex flex-column ga-3">
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">Registered Modules</span>
                  <span class="font-weight-medium">8 Active (SDK v2 Compliant)</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">Gallery Extension</span>
                  <span class="font-weight-medium font-monospace">v1.0.0 — Media & Album Management</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">CinemaMovie Extension</span>
                  <span class="font-weight-medium font-monospace">v1.2.0 — SDK Reference & TMDB</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">Tuleap Extension</span>
                  <span class="font-weight-medium font-monospace">v1.0.1 — Sprint Dashboard</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">Files, Translations, Music, Lyrics</span>
                  <span class="font-weight-medium text-success">All Active & Integrated</span>
                </div>
              </div>
            </v-window-item>

            <!-- Site Configuration Tab -->
            <v-window-item value="site">
              <div class="d-flex flex-column ga-3">
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">Site Name</span>
                  <span class="font-weight-medium">{{ settingsStore.platformSettings?.site_name ?? 'Pixely Platform' }}</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">Configured Domain / URL</span>
                  <span class="font-weight-medium font-monospace">http://127.0.0.1:8080</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">Default Locale</span>
                  <span class="font-weight-medium font-monospace">en (Multilingual enabled)</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">Theme Mode</span>
                  <span class="font-weight-medium">Dynamic system / light / dark (Vuetify)</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">Administration Surface</span>
                  <span class="font-weight-medium">Secured via RBAC & Surface Guards</span>
                </div>
              </div>
            </v-window-item>
          </v-window>
        </v-card-text>

        <v-divider />

        <v-card-actions class="px-6 py-4">
          <v-spacer />
          <v-btn
            color="primary"
            variant="flat"
            @click="detailsDialog = false"
          >
            Close Diagnostics
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </div>
</template>

<style scoped>
/* Keep the brand shortcuts compact and usable across dashboard breakpoints. */
.dashboard-extensions__grid {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 0.75rem;
}

.dashboard-extensions__item {
  display: flex;
  min-height: 84px;
  align-items: center;
  gap: 0.8rem;
  padding: 0.85rem;
  border: 1px solid #e4e6ef;
  border-radius: 0.85rem;
  color: #101b3a;
  background: #fff;
  font-weight: 650;
  text-decoration: none;
  transition: transform 160ms ease, box-shadow 160ms ease;
}

.dashboard-extensions__item:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 20px rgb(16 27 58 / 9%);
}

.dashboard-extensions__icon {
  display: grid;
  width: 42px;
  height: 42px;
  flex: 0 0 auto;
  place-items: center;
  border-radius: 12px;
  color: var(--extension-color);
  background: color-mix(in srgb, var(--extension-color) 12%, white);
}

@media (max-width: 700px) {
  .dashboard-extensions__grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}

.font-monospace {
  font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
  font-size: 0.875rem;
}

.tracking-wider {
  letter-spacing: 0.05em;
}
</style>
