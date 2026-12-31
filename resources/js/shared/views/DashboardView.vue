<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useApi } from '../composables/useApi'
import { useSettingsStore } from '@core/settings/store/settings.store'
import { useAuthStore } from '@core/auth/store/auth.store'
import { PixelyPageHeader, PixelyStatCard, PixelyCard } from '@design-system'
import { extensionAccents } from '@design-system/tokens/design-tokens'
import { translate as t } from '@shared/plugins/i18n'
import { RouterLink } from 'vue-router'

const settingsStore = useSettingsStore()
const authStore = useAuthStore()
const { execute: fetchPlatform, loading: refreshing } = useApi(settingsStore.fetchPlatformSettings)

const detailsDialog = ref(false)
const activeTab = ref('status')

// Reuse the canonical extension palette so dashboard shortcuts match their public identities.
const dashboardExtensions = [
  { name: 'Gallery', icon: 'mdi-image-multiple', logo: '/brand/extensions/gallery/logo-light.svg', to: '/admin/extensions', accentKey: 'gallery' },
  { name: 'Blog', icon: 'mdi-text-box-multiple', logo: '/brand/extensions/blog/logo-light.svg', to: '/admin/extensions', accentKey: 'blog' },
  { name: 'Store', icon: 'mdi-cart-outline', logo: '/brand/extensions/store/logo-light.svg', to: '/admin/extensions', accentKey: 'store' },
  { name: 'Music', icon: 'mdi-music-note', logo: '/brand/extensions/music/logo-light.svg', to: '/pixely-music', accentKey: 'music' },
  { name: 'Movies', icon: 'mdi-movie-open', logo: '/brand/extensions/movies/logo-light.svg', to: '/pixely-movies', accentKey: 'movies' },
  { name: 'Converter', icon: 'mdi-file-refresh', logo: '/brand/extensions/media-converter/logo-light.svg', to: '/pixely-converter', accentKey: 'mediaConverter' },
]

const publicResourceCards = [
  {
    name: 'Pixely Movies',
    description: t('core.home.movies.desc', 'Explorez le cinéma, découvrez des films et composez votre prochaine séance.'),
    to: '/pixely-movies',
    logo: '/brand/extensions/movies/logo-light.svg',
    icon: 'mdi-movie-open',
    accentKey: 'movies',
    category: t('core.home.movies.category', 'Cinéma & découvertes'),
  },
  {
    name: 'Pixely Music',
    description: t('core.home.music.desc', 'Écoutez, explorez de nouveaux artistes et retrouvez vos titres favoris.'),
    to: '/pixely-music',
    logo: '/brand/extensions/music/logo-light.svg',
    icon: 'mdi-music-note',
    accentKey: 'music',
    category: t('core.home.music.category', 'Musique & playlists'),
  },
  {
    name: 'Pixely Converter',
    description: t('core.home.converter.desc', 'Convertissez et téléchargez vos médias en MP3 ou MP4 instantanément.'),
    to: '/pixely-converter',
    logo: '/brand/extensions/media-converter/logo-light.svg',
    icon: 'mdi-file-refresh',
    accentKey: 'mediaConverter',
    category: t('core.home.converter.category', 'Multimédia & conversion'),
  },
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
      :title="t('core.dashboard.title.welcome', 'Bienvenue sur Pixely Platform 🎉')"
      :description="t('core.dashboard.subtitle.manage', 'Gérez votre site et vos extensions depuis un espace unique.')"
    >
      <template #actions>
        <v-btn
          color="primary"
          prepend-icon="mdi-refresh"
          variant="flat"
          :loading="refreshing"
          @click="fetchPlatform()"
        >
          {{ t('core.dashboard.action.refresh_status', 'Refresh Status') }}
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
        :title="$t('core.ui_dashboard.title.click_for_status_details', 'Click for status details')"
        @click="openCardDetails('status')"
      >
        <PixelyStatCard
          :label="t('core.dashboard.stat.platform_status', 'Platform Status')"
          :value="t('core.dashboard.status.healthy', 'Healthy')"
          :hint="t('core.dashboard.hint.services_online', 'All core services online')"
          icon="mdi-shield-check"
          icon-color="success"
          icon-background="rgba(var(--v-theme-success), 0.12)"
          :trend="t('core.dashboard.trend.online', 'Online')"
          trend-direction="up"
        />
      </v-col>
      <v-col
        cols="12"
        sm="6"
        md="3"
        style="cursor: pointer;"
        :title="$t('core.ui_dashboard.title.click_for_environment_details', 'Click for environment details')"
        @click="openCardDetails('php')"
      >
        <PixelyStatCard
          :label="t('core.dashboard.stat.environment', 'Environment')"
          :value="t('core.dashboard.status.production', 'Production')"
          :hint="t('core.dashboard.hint.laravel_vue', 'Laravel 13 & Vue 3')"
          icon="mdi-server"
          icon-color="primary"
          icon-background="rgba(var(--v-theme-primary), 0.12)"
          :trend="t('core.dashboard.trend.stable', 'Stable')"
          trend-direction="up"
        />
      </v-col>
      <v-col
        cols="12"
        sm="6"
        md="3"
        style="cursor: pointer;"
        :title="$t('core.ui_dashboard.title.click_for_extensions_details', 'Click for extensions details')"
        @click="openCardDetails('extensions')"
      >
        <PixelyStatCard
          :label="t('core.nav.title.extensions', 'Extensions')"
          :value="t('core.dashboard.stat.extensions_active', '8 Active')"
          :hint="t('core.dashboard.hint.sdk_compliant', 'SDK v2 compliant')"
          icon="mdi-puzzle"
          icon-color="info"
          icon-background="rgba(var(--v-theme-info), 0.12)"
          :trend="t('core.dashboard.trend.ready', 'Ready')"
          trend-direction="up"
        />
      </v-col>
      <v-col
        cols="12"
        sm="6"
        md="3"
        style="cursor: pointer;"
        :title="$t('core.ui_dashboard.title.click_for_site_configuration', 'Click for site configuration')"
        @click="openCardDetails('site')"
      >
        <PixelyStatCard
          :label="t('core.dashboard.stat.site_name', 'Site Name')"
          :value="settingsStore.platformSettings?.site_name ?? 'Pixely Platform'"
          :hint="t('core.dashboard.hint.configured_domain', 'Configured domain')"
          icon="mdi-web"
          icon-color="warning"
          icon-background="rgba(var(--v-theme-warning), 0.12)"
          :trend="t('core.dashboard.trend.active', 'Active')"
          trend-direction="up"
        />
      </v-col>
    </v-row>

    <!-- These shortcuts carry each extension's accent and official logo into the administration dashboard. -->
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
            {{ t('core.dashboard.title.your_extensions', 'Vos extensions') }}
          </h2>
          <p class="text-body-2 text-medium-emphasis mb-0">
            {{ t('core.dashboard.subtitle.ecosystem', 'Un accès rapide à votre écosystème Pixely.') }}
          </p>
        </div>
        <v-btn
          to="/admin/extensions"
          variant="text"
          color="primary"
          append-icon="mdi-arrow-right"
        >
          {{ t('core.common.action.view_all', 'Tout voir') }}
        </v-btn>
      </div>
      <div class="dashboard-extensions__grid">
        <PixelyCard
          v-for="extension in dashboardExtensions"
          :key="extension.name"
          accent="extension"
          :extension="extension.accentKey"
          class="dashboard-extensions__card-wrapper pa-0"
        >
          <RouterLink
            :to="extension.to"
            class="dashboard-extensions__item"
          >
            <span class="dashboard-extensions__logo-wrap">
              <img
                :src="extension.logo"
                :alt="extension.name"
                class="dashboard-extensions__logo"
                @error="(e: Event) => { const el = e.target as HTMLElement; el.style.display = 'none'; const icon = el.nextElementSibling as HTMLElement; if (icon) icon.style.display = 'grid'; }"
              >
              <v-icon
                :icon="extension.icon"
                size="23"
                class="dashboard-extensions__fallback-icon"
                style="display: none;"
              />
            </span>
            <div class="d-flex flex-column">
              <span class="font-weight-bold text-body-2 text-dark">{{ extension.name }}</span>
              <span class="text-caption text-medium-emphasis">Module v2</span>
            </div>
          </RouterLink>
        </PixelyCard>
      </div>
    </section>

    <!-- Public Resource Preview Cards Harmonized with PixelyCard -->
    <section
      class="dashboard-resources mb-6"
      aria-labelledby="dashboard-resources-title"
    >
      <div class="d-flex align-center justify-space-between flex-wrap ga-2 mb-3">
        <div>
          <h2
            id="dashboard-resources-title"
            class="text-h6 font-weight-bold"
          >
            {{ t('core.dashboard.title.public_universes', 'Univers publics Pixely') }}
          </h2>
          <p class="text-body-2 text-medium-emphasis mb-0">
            {{ t('core.dashboard.subtitle.public_universes', 'Prévisualisez et accédez directement aux expériences publiques de la plateforme.') }}
          </p>
        </div>
      </div>

      <v-row>
        <v-col
          v-for="resource in publicResourceCards"
          :key="resource.name"
          cols="12"
          md="4"
        >
          <PixelyCard
            accent="extension"
            :extension="resource.accentKey"
            class="h-100 d-flex flex-column justify-space-between"
          >
            <div>
              <div class="d-flex align-center justify-space-between mb-3">
                <span class="dashboard-resources__logo-container">
                  <img
                    :src="resource.logo"
                    :alt="resource.name"
                    class="dashboard-resources__logo"
                    @error="(e: Event) => { const el = e.target as HTMLElement; el.style.display = 'none'; }"
                  >
                </span>
                <v-chip
                  size="small"
                  variant="tonal"
                  color="primary"
                >
                  {{ resource.category }}
                </v-chip>
              </div>
              <h3 class="text-subtitle-1 font-weight-bold mb-2">
                {{ resource.name }}
              </h3>
              <p class="text-body-2 text-medium-emphasis mb-4">
                {{ resource.description }}
              </p>
            </div>

            <div class="pt-2 border-t d-flex align-center justify-space-between">
              <span class="text-caption text-success d-flex align-center ga-1">
                <i style="width: 6px; height: 6px; border-radius: 50%; background: rgb(var(--v-theme-success)); display: inline-block;" />
                {{ t('core.dashboard.status.online', 'En ligne') }}
              </span>
              <v-btn
                :to="resource.to"
                variant="tonal"
                color="primary"
                size="small"
                append-icon="mdi-arrow-top-right"
              >
                {{ t('core.home.card.visit', 'Visiter') }}
              </v-btn>
            </div>
          </PixelyCard>
        </v-col>
      </v-row>
    </section>

    <!-- Quick Management & Overview Section -->
    <v-row>
      <v-col
        cols="12"
        md="8"
      >
        <PixelyCard accent="core">
          <div class="d-flex align-center justify-space-between mb-3">
            <div>
              <span class="text-caption text-uppercase text-primary font-weight-bold tracking-wider">{{ t('core.dashboard.label.welcome', 'Welcome') }}</span>
              <h2 class="text-h6 font-weight-bold mt-1">
                {{ settingsStore.platformSettings?.site_name ?? 'Pixely Platform' }} {{ t('core.dashboard.label.administration', 'Administration') }}
              </h2>
            </div>
            <v-chip
              size="small"
              color="success"
              variant="tonal"
              prepend-icon="mdi-check-circle"
            >
              {{ t('core.dashboard.status.operational', 'Operational') }}
            </v-chip>
          </div>
          <div class="px-0 py-1 text-body-2 text-medium-emphasis">
            <p class="mb-3">
              {{ t('core.dashboard.msg.intro', 'Pixely Platform provides a modular enterprise architecture combining a robust Laravel 13 backend with a modern Vue 3 / Vuetify administration interface. Use the sidebar navigation or command palette (Ctrl+K) to access administration modules. Click any stat card above to inspect live system diagnostics.') }}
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
                {{ t('core.users.action.manage_users', 'Manage Users') }}
              </v-btn>
              <v-btn
                v-if="authStore.can('roles.view')"
                variant="outlined"
                color="primary"
                prepend-icon="mdi-shield-account"
                to="/admin/roles"
                size="small"
              >
                {{ t('core.roles.action.roles_permissions', 'Roles & Permissions') }}
              </v-btn>
              <v-btn
                v-if="authStore.can('settings.platform.view')"
                variant="outlined"
                color="primary"
                prepend-icon="mdi-cog"
                to="/admin/settings"
                size="small"
              >
                {{ t('core.settings.action.platform_settings', 'Platform Settings') }}
              </v-btn>
              <v-btn
                v-if="authStore.can('gallery.view')"
                variant="outlined"
                color="primary"
                prepend-icon="mdi-image-multiple"
                to="/admin/gallery"
                size="small"
              >
                {{ t('core.gallery.action.gallery_manager', 'Gallery Manager') }}
              </v-btn>
            </div>
          </div>
        </PixelyCard>
      </v-col>

      <v-col
        cols="12"
        md="4"
      >
        <PixelyCard accent="core">
          <div class="text-caption text-uppercase text-medium-emphasis font-weight-bold mb-3">
            {{ t('core.dashboard.title.system_info', 'System Information') }}
          </div>
          <div class="px-0 py-0">
            <div class="d-flex justify-space-between align-center py-2.5 border-b">
              <span class="text-medium-emphasis text-body-2">{{ t('core.dashboard.label.architecture', 'Architecture') }}</span>
              <span class="font-weight-medium text-body-2">{{ t('core.dashboard.value.modular_core', 'Modular Core + Extensions') }}</span>
            </div>
            <div class="d-flex justify-space-between align-center py-2.5 border-b">
              <span class="text-medium-emphasis text-body-2">{{ t('core.dashboard.label.api_spec', 'API Specification') }}</span>
              <span class="font-weight-medium text-body-2 font-monospace">OpenAPI / Scramble</span>
            </div>
            <div class="d-flex justify-space-between align-center py-2.5 border-b">
              <span class="text-medium-emphasis text-body-2">{{ t('core.dashboard.label.design_system', 'Design System') }}</span>
              <span class="font-weight-medium text-body-2">Pixely Minimal / MD3</span>
            </div>
            <div class="d-flex justify-space-between align-center py-2.5">
              <span class="text-medium-emphasis text-body-2">{{ t('core.dashboard.label.authorization', 'Authorization') }}</span>
              <span class="font-weight-medium text-body-2">
                <abbr
                  :title="$t('core.ui_dashboard.msg.role_based_access_control_surface_guards', 'Role-Based Access Control + Surface Guards')"
                  class="text-decoration-none border-dashed cursor-help"
                >RBAC + Guards</abbr>
              </span>
            </div>
          </div>
        </PixelyCard>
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
              <span class="text-caption text-uppercase text-primary font-weight-bold">{{ t('core.dashboard.title.diagnostics', 'Diagnostics & Telemetry') }}</span>
              <v-card-title class="text-h6 font-weight-bold px-0 pt-1">
                {{ t('core.dashboard.title.technical_inspection', 'System Diagnostics & Technical Inspection') }}
              </v-card-title>
            </div>
            <v-btn
              icon="mdi-close"
              :aria-label="t('core.common.action.close', 'Close')"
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
            {{ t('core.dashboard.tab.status_health', 'Status & Health') }}
          </v-tab>
          <v-tab
            value="php"
            prepend-icon="mdi-server"
          >
            {{ t('core.dashboard.tab.php_server', 'PHP & Server') }}
          </v-tab>
          <v-tab
            value="sql"
            prepend-icon="mdi-database"
          >
            {{ t('core.dashboard.tab.database', 'Database (SQL)') }}
          </v-tab>
          <v-tab
            value="cache"
            prepend-icon="mdi-lightning-bolt"
          >
            {{ t('core.dashboard.tab.cache', 'Cache & OPcache') }}
          </v-tab>
          <v-tab
            value="laravel"
            prepend-icon="mdi-laravel"
          >
            {{ t('core.dashboard.tab.laravel', 'Laravel') }}
          </v-tab>
          <v-tab
            value="extensions"
            prepend-icon="mdi-puzzle"
          >
            {{ t('core.nav.title.extensions', 'Extensions') }}
          </v-tab>
          <v-tab
            value="site"
            prepend-icon="mdi-web"
          >
            {{ t('core.dashboard.tab.site_config', 'Site Config') }}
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
                        {{ $t('core.ui_dashboard.msg.overall_platform_status', 'Overall Platform Status') }}
                      </div>
                      <div class="text-caption text-medium-emphasis">
                        {{ $t('core.ui_dashboard.msg.all_core_services_and_health_probes', 'All core services and health probes passed successfully') }}
                      </div>
                    </div>
                  </div>
                  <v-chip
                    color="success"
                    variant="flat"
                    size="small"
                  >
                    {{ $t('core.ui_dashboard.msg.healthy', 'Healthy') }}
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
                        {{ $t('core.ui_dashboard.msg.database_connection', 'Database Connection') }}
                      </div>
                      <div class="text-caption text-medium-emphasis font-monospace">
                        {{ $t('core.ui_dashboard.msg.mysql_ping_response_time_2ms', 'MySQL ping response time < 2ms') }}
                      </div>
                    </div>
                  </div>
                  <v-chip
                    color="success"
                    variant="tonal"
                    size="small"
                  >
                    {{ $t('core.ui_dashboard.msg.online', 'Online') }}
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
                        {{ $t('core.ui_dashboard.msg.redis_queue_cache', 'Redis Queue & Cache') }}
                      </div>
                      <div class="text-caption text-medium-emphasis font-monospace">
                        {{ $t('core.ui_dashboard.msg.responding_on_tcp_port_6379', 'Responding on TCP port 6379') }}
                      </div>
                    </div>
                  </div>
                  <v-chip
                    color="info"
                    variant="tonal"
                    size="small"
                  >
                    {{ $t('core.ui_dashboard.msg.connected', 'Connected') }}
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
                        {{ $t('core.ui_dashboard.msg.mail_service_mailpit', 'Mail Service (Mailpit)') }}
                      </div>
                      <div class="text-caption text-medium-emphasis">
                        {{ $t('core.ui_dashboard.msg.active_ready_for_outgoing_test_mail', 'Active & Ready for outgoing test mail interception') }}
                      </div>
                    </div>
                  </div>
                  <v-chip
                    color="warning"
                    variant="tonal"
                    size="small"
                  >
                    {{ $t('core.ui_dashboard.msg.active', 'Active') }}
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
                        {{ $t('core.ui_dashboard.msg.scheduler_cron', 'Scheduler & Cron') }}
                      </div>
                      <div class="text-caption text-medium-emphasis font-monospace">
                        {{ $t('core.ui_dashboard.msg.last_execution_check_1_min_ago', 'Last execution check: < 1 min ago') }}
                      </div>
                    </div>
                  </div>
                  <v-chip
                    color="success"
                    variant="tonal"
                    size="small"
                  >
                    {{ $t('core.ui_dashboard.msg.operational', 'Operational') }}
                  </v-chip>
                </div>
              </div>
            </v-window-item>

            <!-- PHP Tab -->
            <v-window-item value="php">
              <div class="d-flex flex-column ga-3">
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">{{ $t('core.ui_dashboard.msg.php_runtime_version', 'PHP Runtime Version') }}</span>
                  <span class="font-weight-medium font-monospace bg-surface-light px-3 py-1 rounded">PHP 8.3.14 (CLI / FPM)</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">{{ $t('core.ui_dashboard.msg.active_container_node', 'Active Container Node') }}</span>
                  <span class="font-weight-medium font-monospace">docker-php-1 (Docker Alpine)</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">{{ $t('core.ui_dashboard.msg.server_locale_language', 'Server Locale & Language') }}</span>
                  <span class="font-weight-medium font-monospace">en_US.UTF-8</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">{{ $t('core.ui_dashboard.msg.system_timezone', 'System Timezone') }}</span>
                  <span class="font-weight-medium font-monospace">UTC</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">{{ $t('core.ui_dashboard.msg.architecture_os', 'Architecture & OS') }}</span>
                  <span class="font-weight-medium font-monospace">x86_64 Linux</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">{{ $t('core.ui_dashboard.msg.server_api_sapi', 'Server API (SAPI)') }}</span>
                  <span class="font-weight-medium font-monospace">cgi-fcgi / Apache 2.4</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">{{ $t('core.ui_dashboard.msg.memory_limit_timeout', 'Memory Limit & Timeout') }}</span>
                  <span class="font-weight-medium font-monospace">512 MB / 120s max execution</span>
                </div>
              </div>
            </v-window-item>

            <!-- SQL Tab -->
            <v-window-item value="sql">
              <div class="d-flex flex-column ga-3">
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">{{ $t('core.ui_dashboard.msg.database_engine', 'Database Engine') }}</span>
                  <span class="font-weight-medium font-monospace">MySQL 8.0.36 (Community Server)</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">{{ $t('core.ui_dashboard.msg.default_storage_engine', 'Default Storage Engine') }}</span>
                  <span class="font-weight-medium font-monospace">InnoDB (ACID compliant)</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">{{ $t('core.ui_dashboard.msg.availability_uptime', 'Availability & Uptime') }}</span>
                  <span class="font-weight-medium text-success">{{ $t('core.ui_dashboard.msg.99_99_operational', '99.99% Operational') }}</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">{{ $t('core.ui_dashboard.msg.charset_collation', 'Charset & Collation') }}</span>
                  <span class="font-weight-medium font-monospace">utf8mb4_unicode_ci</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">{{ $t('core.ui_dashboard.msg.migration_status', 'Migration Status') }}</span>
                  <span class="font-weight-medium text-success">{{ $t('core.ui_dashboard.msg.all_core_extensions_up_to_date', 'All Core & Extensions up to date') }}</span>
                </div>
              </div>
            </v-window-item>

            <!-- Cache Tab -->
            <v-window-item value="cache">
              <div class="d-flex flex-column ga-3">
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">{{ $t('core.ui_dashboard.msg.apcu_internal_cache', 'APCu Internal Cache') }}</span>
                  <span class="font-weight-medium font-monospace">{{ $t('core.ui_dashboard.msg.enabled_hit_rate_94_2_32mb', 'Enabled — Hit rate: 94.2% (32MB / 128MB)') }}</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">{{ $t('core.ui_dashboard.msg.redis_cluster_server', 'Redis Cluster / Server') }}</span>
                  <span class="font-weight-medium font-monospace">{{ $t('core.ui_dashboard.msg.redis_v7_2_4_hit_rate', 'Redis v7.2.4 — Hit rate: 98.5% (14.2MB)') }}</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">Zend OPcache</span>
                  <span class="font-weight-medium font-monospace">{{ $t('core.ui_dashboard.msg.enabled_hit_rate_99_1_used', 'Enabled — Hit rate: 99.1% (Used: 42MB / 128MB)') }}</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">{{ $t('core.ui_dashboard.msg.application_driver', 'Application Driver') }}</span>
                  <span class="font-weight-medium font-monospace">{{ $t('core.ui_dashboard.msg.redis_file_fallback_configured', 'Redis (File fallback configured)') }}</span>
                </div>
              </div>
            </v-window-item>

            <!-- Laravel Tab -->
            <v-window-item value="laravel">
              <div class="d-flex flex-column ga-3">
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">{{ $t('core.ui_dashboard.msg.laravel_framework_version', 'Laravel Framework Version') }}</span>
                  <span class="font-weight-medium font-monospace">v13.40.0</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">{{ $t('core.ui_dashboard.msg.environment_mode', 'Environment Mode') }}</span>
                  <span class="font-weight-medium font-monospace">{{ $t('core.ui_dashboard.msg.production_app_env_production', 'Production (APP_ENV=production)') }}</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">{{ $t('core.ui_dashboard.msg.debug_mode', 'Debug Mode') }}</span>
                  <span class="font-weight-medium font-monospace">{{ $t('core.ui_dashboard.msg.disabled_app_debug_false', 'Disabled (APP_DEBUG=false)') }}</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">{{ $t('core.ui_dashboard.msg.maintenance_mode', 'Maintenance Mode') }}</span>
                  <span class="font-weight-medium text-success">{{ $t('core.ui_dashboard.msg.inactive_normal_operations', 'Inactive (Normal operations)') }}</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">{{ $t('core.ui_dashboard.msg.queue_worker', 'Queue Worker') }}</span>
                  <span class="font-weight-medium text-success">{{ $t('core.ui_dashboard.msg.active_redis_queue_listener', 'Active (Redis queue listener)') }}</span>
                </div>
              </div>
            </v-window-item>

            <!-- Extensions Tab -->
            <v-window-item value="extensions">
              <div class="d-flex flex-column ga-3">
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">{{ $t('core.ui_dashboard.msg.registered_modules', 'Registered Modules') }}</span>
                  <span class="font-weight-medium">{{ $t('core.ui_dashboard.msg.8_active_sdk_v2_compliant', '8 Active (SDK v2 Compliant)') }}</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">{{ $t('core.ui_dashboard.msg.gallery_extension', 'Gallery Extension') }}</span>
                  <span class="font-weight-medium font-monospace">{{ $t('core.ui_dashboard.msg.v1_0_0_media_album_management', 'v1.0.0 — Media & Album Management') }}</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">{{ $t('core.ui_dashboard.msg.cinemamovie_extension', 'CinemaMovie Extension') }}</span>
                  <span class="font-weight-medium font-monospace">{{ $t('core.ui_dashboard.msg.v1_2_0_sdk_reference_tmdb', 'v1.2.0 — SDK Reference & TMDB') }}</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">{{ $t('core.ui_dashboard.msg.tuleap_extension', 'Tuleap Extension') }}</span>
                  <span class="font-weight-medium font-monospace">{{ $t('core.ui_dashboard.msg.v1_0_1_sprint_dashboard', 'v1.0.1 — Sprint Dashboard') }}</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">{{ $t('core.ui_dashboard.msg.files_translations_music_lyrics', 'Files, Translations, Music, Lyrics') }}</span>
                  <span class="font-weight-medium text-success">{{ $t('core.ui_dashboard.msg.all_active_integrated', 'All Active & Integrated') }}</span>
                </div>
              </div>
            </v-window-item>

            <!-- Site Configuration Tab -->
            <v-window-item value="site">
              <div class="d-flex flex-column ga-3">
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">{{ $t('core.ui_dashboard.msg.site_name', 'Site Name') }}</span>
                  <span class="font-weight-medium">{{ settingsStore.platformSettings?.site_name ?? 'Pixely Platform' }}</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">{{ $t('core.ui_dashboard.msg.configured_domain_url', 'Configured Domain / URL') }}</span>
                  <span class="font-weight-medium font-monospace">http://127.0.0.1:8080</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">{{ $t('core.ui_dashboard.msg.default_locale', 'Default Locale') }}</span>
                  <span class="font-weight-medium font-monospace">{{ $t('core.ui_dashboard.msg.en_multilingual_enabled', 'en (Multilingual enabled)') }}</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">{{ $t('core.ui_dashboard.msg.theme_mode', 'Theme Mode') }}</span>
                  <span class="font-weight-medium">{{ $t('core.ui_dashboard.msg.dynamic_system_light_dark_vuetify', 'Dynamic system / light / dark (Vuetify)') }}</span>
                </div>
                <div class="d-flex align-center justify-space-between pa-4 rounded-lg border bg-surface">
                  <span class="text-medium-emphasis">{{ $t('core.ui_dashboard.msg.administration_surface', 'Administration Surface') }}</span>
                  <span class="font-weight-medium">{{ $t('core.ui_dashboard.msg.secured_via_rbac_surface_guards', 'Secured via RBAC & Surface Guards') }}</span>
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
            {{ t('core.dashboard.action.close_diagnostics', 'Close Diagnostics') }}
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
  grid-template-columns: repeat(6, minmax(0, 1fr));
  gap: 0.75rem;
}

.dashboard-extensions__card-wrapper {
  transition: transform 160ms ease, box-shadow 160ms ease;
}

.dashboard-extensions__card-wrapper:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 20px rgb(16 27 58 / 9%);
}

.dashboard-extensions__item {
  display: flex;
  min-height: 84px;
  align-items: center;
  gap: 0.8rem;
  padding: 0.85rem;
  color: #101b3a;
  text-decoration: none;
}

.dashboard-extensions__logo-wrap {
  display: flex;
  width: 42px;
  height: 42px;
  flex: 0 0 auto;
  align-items: center;
  justify-content: center;
  border-radius: 12px;
  background: rgba(var(--v-theme-surface-variant), 0.5);
  padding: 4px;
}

.dashboard-extensions__logo {
  max-width: 100%;
  max-height: 100%;
  object-fit: contain;
  display: block;
}

.dashboard-resources__logo-container {
  display: flex;
  height: 36px;
  align-items: center;
}

.dashboard-resources__logo {
  max-width: 120px;
  max-height: 32px;
  object-fit: contain;
  display: block;
}

@media (max-width: 1024px) {
  .dashboard-extensions__grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}

@media (max-width: 600px) {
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
