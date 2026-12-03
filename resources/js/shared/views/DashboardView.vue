<script setup lang="ts">
import { onMounted } from 'vue'
import { useApi } from '../composables/useApi'
import { useSettingsStore } from '@core/settings/store/settings.store'
import { useAuthStore } from '@core/auth/store/auth.store'
import { PixelyPageHeader, PixelyStatCard } from '@design-system'

const settingsStore = useSettingsStore()
const authStore = useAuthStore()
const { execute: fetchPlatform } = useApi(settingsStore.fetchPlatformSettings)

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

    <!-- Stat Cards Row -->
    <v-row class="mb-6">
      <v-col cols="12" sm="6" md="3">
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
      <v-col cols="12" sm="6" md="3">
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
      <v-col cols="12" sm="6" md="3">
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
      <v-col cols="12" sm="6" md="3">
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
              Pixely Platform provides a modular architecture combining a robust Laravel backend with a modern Vue 3 / Vuetify administration interface. Use the sidebar navigation or command palette (<kbd>Ctrl+K</kbd>) to access administration modules.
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
              <span class="font-weight-medium">RBAC + Surface Guards</span>
            </div>
          </v-card-text>
        </v-card>
      </v-col>
    </v-row>
  </div>
</template>
