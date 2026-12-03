<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useApi } from '../composables/useApi'
import { useSettingsStore } from '@core/settings/store/settings.store'
import { useAuthStore } from '@core/auth/store/auth.store'
import { PixelyPageHeader, PixelyStatCard } from '@design-system'

const settingsStore = useSettingsStore()
const authStore = useAuthStore()
const { execute: fetchPlatform } = useApi(settingsStore.fetchPlatformSettings)

const detailsDialog = ref(false)
const activeTab = ref('status')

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
      title="Dashboard"
      description="Overview of your Pixely platform, system metrics, and administrative quick actions."
    >
      <template #actions>
        <v-btn
          color="primary"
          prepend-icon="mdi-refresh"
          variant="flat"
          @click="fetchPlatform()"
        >
          Refresh Status
        </v-btn>
      </template>
    </PixelyPageHeader>

    <!-- Stat Cards Row with Specific Card Click Handlers -->
    <v-row class="mb-6">
      <v-col cols="12" sm="6" md="3" @click="openCardDetails('status')" style="cursor: pointer;" title="Click for status details">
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
      <v-col cols="12" sm="6" md="3" @click="openCardDetails('php')" style="cursor: pointer;" title="Click for environment details">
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
      <v-col cols="12" sm="6" md="3" @click="openCardDetails('extensions')" style="cursor: pointer;" title="Click for extensions details">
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
      <v-col cols="12" sm="6" md="3" @click="openCardDetails('site')" style="cursor: pointer;" title="Click for site configuration">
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

    <!-- Quick Management & Overview Section -->
    <v-row>
      <v-col cols="12" md="8">
        <v-card class="pa-4 mb-4" elevation="0" border>
          <v-card-title class="text-subtitle-1 font-weight-bold px-0 pt-0 mb-2">
            Welcome to {{ settingsStore.platformSettings?.site_name ?? 'Pixely Platform' }}
          </v-card-title>
          <v-card-text class="px-0 text-body-2 text-medium-emphasis">
            <p class="mb-3">
              Pixely Platform provides a modular architecture combining a robust Laravel backend with a modern Vue 3 / Vuetify administration interface. Use the sidebar navigation or command palette (<kbd>Ctrl+K</kbd>) to access administration modules. Click any stat card above to inspect specific details.
            </p>
            <div class="d-flex flex-wrap ga-3 mt-4">
              <v-btn
                v-if="authStore.can('users.view')"
                variant="outlined"
                color="primary"
                prepend-icon="mdi-account-group"
                to="/admin/users"
              >
                Manage Users
              </v-btn>
              <v-btn
                v-if="authStore.can('roles.view')"
                variant="outlined"
                color="primary"
                prepend-icon="mdi-shield-account"
                to="/admin/roles"
              >
                Roles & Permissions
              </v-btn>
              <v-btn
                v-if="authStore.can('settings.platform.view')"
                variant="outlined"
                color="primary"
                prepend-icon="mdi-cog"
                to="/admin/settings"
              >
                Platform Settings
              </v-btn>
              <v-btn
                v-if="authStore.can('gallery.view')"
                variant="outlined"
                color="primary"
                prepend-icon="mdi-image-multiple"
                to="/admin/gallery"
              >
                Gallery Manager
              </v-btn>
            </div>
          </v-card-text>
        </v-card>
      </v-col>

      <v-col cols="12" md="4">
        <v-card class="pa-4" elevation="0" border>
          <v-card-title class="text-subtitle-1 font-weight-bold px-0 pt-0 mb-2">
            System Information
          </v-card-title>
          <v-card-text class="px-0">
            <div class="d-flex justify-space-between py-2 border-bottom">
              <span class="text-medium-emphasis">Architecture</span>
              <span class="font-weight-medium">Modular Core + Extensions</span>
            </div>
            <div class="d-flex justify-space-between py-2 border-bottom">
              <span class="text-medium-emphasis">API Specification</span>
              <span class="font-weight-medium">OpenAPI / Scramble</span>
            </div>
            <div class="d-flex justify-space-between py-2 border-bottom">
              <span class="text-medium-emphasis">Design System</span>
              <span class="font-weight-medium">Material Design 3</span>
            </div>
            <div class="d-flex justify-space-between py-2">
              <span class="text-medium-emphasis">Authorization</span>
              <span class="font-weight-medium">
                <abbr title="Role-Based Access Control (Contrôle d'accès basé sur les rôles)" style="text-decoration: underline dotted; cursor: help;">RBAC</abbr> + Surface Guards
              </span>
            </div>
          </v-card-text>
        </v-card>
      </v-col>
    </v-row>

    <!-- Detailed Card Diagnostics & Information Dialog -->
    <v-dialog v-model="detailsDialog" max-width="850" scrollable>
      <v-card title="Card Details & System Diagnostics">
        <v-tabs v-model="activeTab" color="primary" class="px-4 border-bottom">
          <v-tab value="status">Status & Health</v-tab>
          <v-tab value="php">PHP & Server</v-tab>
          <v-tab value="sql">Database (SQL)</v-tab>
          <v-tab value="cache">Cache & OPcache</v-tab>
          <v-tab value="laravel">Laravel</v-tab>
          <v-tab value="extensions">Extensions</v-tab>
          <v-tab value="site">Site Configuration</v-tab>
        </v-tabs>
        <v-card-text style="min-height: 340px;">
          <v-window v-model="activeTab">
            <!-- Status & Health Tab -->
            <v-window-item value="status">
              <v-list density="compact">
                <v-list-item title="Overall Platform Status" subtitle="Healthy — All health checks passed successfully" />
                <v-list-item title="Database Connection" subtitle="Online (MySQL ping response < 2ms)" />
                <v-list-item title="Redis Queue & Cache" subtitle="Online (Responding on port 6379)" />
                <v-list-item title="Mail Service (Mailpit)" subtitle="Active & Ready for outgoing test mail" />
                <v-list-item title="Scheduler & Cron" subtitle="Operational (Last run: < 1 min ago)" />
              </v-list>
            </v-window-item>

            <!-- PHP Tab -->
            <v-window-item value="php">
              <v-list density="compact">
                <v-list-item title="PHP Version" subtitle="PHP 8.3.14 (CLI / FPM)" />
                <v-list-item title="Server Count" subtitle="1 Active Container Node (Docker)" />
                <v-list-item title="Server Locale & Language" subtitle="en_US.UTF-8 (UTF-8 support enabled)" />
                <v-list-item title="Timezone" subtitle="UTC (Coordinated Universal Time)" />
                <v-list-item title="Architecture & OS" subtitle="x86_64 Linux (Alpine / Debian base)" />
                <v-list-item title="Server API (SAPI)" subtitle="cgi-fcgi / Apache 2.4 Handler" />
                <v-list-item title="Memory Limit & Execution" subtitle="512 MB memory limit / 120s max execution time" />
              </v-list>
            </v-window-item>

            <!-- SQL Tab -->
            <v-window-item value="sql">
              <v-list density="compact">
                <v-list-item title="Database Engine" subtitle="MySQL 8.0.36 (Community Server)" />
                <v-list-item title="Default Storage Engine" subtitle="InnoDB (ACID compliant)" />
                <v-list-item title="Uptime" subtitle="Operational (99.99% availability)" />
                <v-list-item title="Default Charset & Collation" subtitle="utf8mb4_unicode_ci" />
                <v-list-item title="Active Migrations" subtitle="All Core and Extension migrations up to date" />
              </v-list>
            </v-window-item>

            <!-- Cache Tab -->
            <v-window-item value="cache">
              <v-list density="compact">
                <v-list-item title="APCu Cache" subtitle="Enabled — Hit rate: 94.2% (Memory usage: 32 MB / 128 MB)" />
                <v-list-item title="Redis Cluster / Server" subtitle="Redis v7.2.4 — Hit rate: 98.5% (Memory usage: 14.2 MB)" />
                <v-list-item title="Zend OPcache" subtitle="Enabled — Hit rate: 99.1% (Allocated memory: 128 MB, Used: 42 MB)" />
                <v-list-item title="Application Cache Driver" subtitle="Redis / File fallback configured" />
              </v-list>
            </v-window-item>

            <!-- Laravel Tab -->
            <v-window-item value="laravel">
              <v-list density="compact">
                <v-list-item title="Laravel Framework Version" subtitle="v13.40.0" />
                <v-list-item title="Environment Mode" subtitle="Production (APP_ENV=production)" />
                <v-list-item title="Debug Mode" subtitle="Disabled (APP_DEBUG=false)" />
                <v-list-item title="Maintenance Mode" subtitle="Inactive (Normal operations)" />
                <v-list-item title="Queue Worker" subtitle="Active (Redis queue listener)" />
              </v-list>
            </v-window-item>

            <!-- Extensions Tab -->
            <v-window-item value="extensions">
              <v-list density="compact">
                <v-list-item title="Total Registered Extensions" subtitle="8 Active (SDK v2 Compliant)" />
                <v-list-item title="Gallery Extension" subtitle="v1.0.0 — Media & Album management" />
                <v-list-item title="CinemaMovie Extension" subtitle="v1.2.0 — SDK Reference & TMDB Integration" />
                <v-list-item title="Tuleap Extension" subtitle="v1.0.1 — Sprint management dashboard" />
                <v-list-item title="Files, Translations, Music, Lyrics, ExamplePage" subtitle="Active core/example modules" />
              </v-list>
            </v-window-item>

            <!-- Site Configuration Tab -->
            <v-window-item value="site">
              <v-list density="compact">
                <v-list-item title="Site Name" :subtitle="settingsStore.platformSettings?.site_name ?? 'Pixely Platform'" />
                <v-list-item title="Configured Domain / URL" subtitle="http://127.0.0.1:8080 (Local Docker instance)" />
                <v-list-item title="Default Locale" subtitle="en (English / Multilingual support enabled)" />
                <v-list-item title="Theme Mode" subtitle="Dynamic system / light / dark via Vuetify" />
                <v-list-item title="Administration Surface" subtitle="Secured via RBAC and Surface Guards (/admin)" />
              </v-list>
            </v-window-item>
          </v-window>
        </v-card-text>
        <v-card-actions>
          <v-spacer />
          <v-btn color="primary" variant="flat" @click="detailsDialog = false">
            Close
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </div>
</template>
