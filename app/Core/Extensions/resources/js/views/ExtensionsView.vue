<script setup lang="ts">
// Extension Manager administration screen: list, enable/disable,
// configure, install/update/uninstall extensions.
//
// Extensions are discovered from the application and grouped by their
// operational state: enabled or disabled.
import { computed, onMounted, reactive, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import { useApi } from "@shared/composables/useApi";
import { useConfirmDialog } from "@shared/composables/useConfirmDialog";
import { useNotify } from "@shared/composables/useNotify";
import { useExtensionsStore } from "../store/extensions.store";
import type { ExtensionSummary, ExtensionDetail } from "../models/Extension";
import ExtensionDependencyGraph from "../components/ExtensionDependencyGraph.vue";
import { useAuthStore } from '@core/auth/store/auth.store'
import { translate as t } from '@shared/plugins/i18n'
import { PixelyPageHeader } from '@design-system'

const headers = computed(() => [
  { title: t("core.extensions.msg.name_column", "Name"), key: "name" },
  { title: t("core.extensions.msg.version_column", "Version"), key: "version" },
  { title: t("core.extensions.msg.dependencies_column", "Dependencies"), key: "dependencies" },
  { title: t("core.extensions.msg.enabled_column", "Enabled"), key: "enabled", align: "center" as const },
  { title: "", key: "actions", align: "end" as const, sortable: false },
]);

const extensionsStore = useExtensionsStore();
const authStore = useAuthStore()
const { confirm } = useConfirmDialog();
const notify = useNotify();
const graphDialogOpen = ref(false);
const activeTab = ref<"enabled" | "disabled">("enabled");

const enabledExtensions = computed(() => extensionsStore.extensions.filter((e) => e.enabled));
const disabledExtensions = computed(() => extensionsStore.extensions.filter((e) => !e.enabled));
const visibleExtensions = computed(() => (activeTab.value === "enabled" ? enabledExtensions.value : disabledExtensions.value));

const {
  loading,
  error,
  execute: fetchExtensions,
} = useApi(extensionsStore.fetchExtensions);
const { loading: toggling, execute: toggleEnable } = useApi(
  extensionsStore.enable,
);
const { execute: toggleDisable } = useApi(extensionsStore.disable);

// Safety toggle: uninstall/update actions are disabled until this is
// explicitly switched on, per session — a second layer beyond the
// confirm dialog for a genuinely destructive action.
const deletionUnlocked = ref(false);

// Install dialog
const installDialogOpen = ref(false);
const installFile = ref<File | File[] | null>(null);
const {
  loading: installing,
  error: installError,
  execute: submitInstall,
} = useApi(extensionsStore.install);

// Update dialog
const updateDialogOpen = ref(false);
const updateTargetId = ref<string | null>(null);
const updateFile = ref<File | File[] | null>(null);
const {
  loading: updating,
  error: updateError,
  execute: submitUpdate,
} = useApi(extensionsStore.update);

// Config dialog — renders a form generated from the extension's
// declared defaults (field type inferred from the default value's own
// JS type) instead of a raw JSON textarea. A nested object/array of
// non-strings has no simple widget, so it falls back to a per-field
// JSON textarea rather than forcing every extension's config into a
// flat shape.
type ConfigFieldKind = "boolean" | "number" | "string" | "string-array" | "json";

interface ConfigField {
  key: string;
  kind: ConfigFieldKind;
}

const configDialogOpen = ref(false);
const configTargetId = ref<string | null>(null);
const formValues = reactive<Record<string, unknown>>({});
const jsonDrafts = reactive<Record<string, string>>({});

const { loading: loadingConfig, execute: fetchConfig } = useApi(
  extensionsStore.fetchConfig,
);
const {
  loading: savingConfig,
  error: configError,
  execute: submitConfig,
} = useApi(extensionsStore.updateConfig);

function fieldKindFor(value: unknown): ConfigFieldKind {
  if (typeof value === "boolean") return "boolean";
  if (typeof value === "number") return "number";
  if (typeof value === "string") return "string";
  if (Array.isArray(value) && value.every((v) => typeof v === "string")) return "string-array";
  return "json";
}

function labelFor(key: string): string {
  return key.replace(/_/g, " ").replace(/\b\w/g, (c) => c.toUpperCase());
}

function stringArrayValue(key: string): string[] {
  const value = formValues[key];
  return Array.isArray(value) ? value.filter((item): item is string => typeof item === "string") : [];
}

function setStringArrayValue(key: string, value: unknown): void {
  formValues[key] = Array.isArray(value)
    ? value.filter((item): item is string => typeof item === "string")
    : [];
}

const configFields = computed<ConfigField[]>(() =>
  Object.entries(extensionsStore.configDefaults ?? {}).map(([key, value]) => ({
    key,
    kind: fieldKindFor(value),
  })),
);

function syncFormValues(): void {
  for (const key of Object.keys(formValues)) delete formValues[key];
  for (const key of Object.keys(jsonDrafts)) delete jsonDrafts[key];

  const values = extensionsStore.configValues ?? {};
  for (const field of configFields.value) {
    if (field.kind === "json") {
      jsonDrafts[field.key] = JSON.stringify(values[field.key] ?? null, null, 2);
    } else {
      formValues[field.key] = values[field.key];
    }
  }
}

// Details dialog
const detailsDialogOpen = ref(false);
const detailsData = ref<ExtensionDetail | null>(null);
const { loading: loadingDetails, execute: fetchDetail } = useApi(
  extensionsStore.fetchDetail,
);

const { execute: submitUninstall } = useApi(extensionsStore.uninstall);

const route = useRoute();
const router = useRouter();

// The Marketplace links here with ?install=1 or ?update=<extensionId> so the
// matching upload dialog opens directly. The query is cleared once handled.
function applyRouteIntent(): void {
  const { install, update } = route.query;
  if (install === undefined && update === undefined) return;

  if (authStore.can('system.extensions.install')) {
    const target = typeof update === 'string'
      ? extensionsStore.extensions.find((extension) => extension.id === update)
      : undefined;

    if (target) {
      openUpdateDialog(target);
    } else if (install !== undefined) {
      openInstallDialog();
    }
  }

  void router.replace({ query: {} });
}

onMounted(async () => {
  if (authStore.can('system.extensions.view')) {
    const loaded = fetchExtensions();
    extensionsStore.fetchNavigation(true);
    await loaded;
  }
  applyRouteIntent();
});

function getSelectedFile(fileRef: File | File[] | null): File | undefined {
  return Array.isArray(fileRef) ? fileRef[0] : (fileRef ?? undefined);
}

async function handleToggle(extension: ExtensionSummary): Promise<void> {
  if (extension.enabled) {
    await toggleDisable(extension.id);
    notify.success(t("core.extensions.msg.extension_disabled", ":name disabled.", { name: extension.name }));
  } else {
    const result = await toggleEnable(extension.id);
    if (result === null) {
      notify.error(t("core.extensions.msg.enable_failed", "Could not enable extension — check its dependencies."));
      return;
    }
    notify.success(t("core.extensions.msg.extension_enabled", ":name enabled.", { name: extension.name }));
  }
  await fetchExtensions();
}

function openInstallDialog(): void {
  installFile.value = null;
  installDialogOpen.value = true;
}

async function handleInstall(): Promise<void> {
  const file = getSelectedFile(installFile.value);
  if (!file) return;

  const result = await submitInstall(file);
  if (result) {
    notify.success(t("core.extensions.msg.extension_installed", 'Extension ":name" installed.', { name: result.name }));
    installDialogOpen.value = false;
    await fetchExtensions();
  }
}

function openUpdateDialog(extension: ExtensionSummary): void {
  updateTargetId.value = extension.id;
  updateFile.value = null;
  updateDialogOpen.value = true;
}

async function handleUpdate(): Promise<void> {
  const file = getSelectedFile(updateFile.value);
  if (!file || !updateTargetId.value) return;

  const result = await submitUpdate(updateTargetId.value, file);
  if (result) {
    notify.success(t("core.extensions.msg.extension_updated", 'Extension ":name" updated to v:version.', { name: result.name, version: result.version }));
    updateDialogOpen.value = false;
    await fetchExtensions();
  }
}

async function handleUninstall(extension: ExtensionSummary): Promise<void> {
  const confirmed = await confirm({
    title: t("core.extensions.title.uninstall_extension", "Uninstall extension"),
    message: t(
      "core.extensions.msg.confirm_uninstall",
      'Uninstall ":name"? This removes its files only — database tables and data are NOT deleted automatically.',
      { name: extension.name },
    ),
    confirmText: t("core.extensions.action.uninstall", "Uninstall"),
  });

  if (!confirmed) return;

  const result = await submitUninstall(extension.id);
  if (result === null) {
    notify.error(t("core.extensions.msg.uninstall_failed", "Could not uninstall extension."));
    return;
  }
  notify.success(t("core.extensions.msg.extension_uninstalled", ":name uninstalled.", { name: extension.name }));
  await fetchExtensions();
}

async function openConfigDialog(extension: ExtensionSummary): Promise<void> {
  configTargetId.value = extension.id;
  await fetchConfig(extension.id);
  syncFormValues();
  configDialogOpen.value = true;
}

async function handleSaveConfig(): Promise<void> {
  if (!configTargetId.value) return;

  const payload: Record<string, unknown> = { ...formValues };

  for (const field of configFields.value) {
    if (field.kind !== "json") continue;
    try {
      payload[field.key] = JSON.parse(jsonDrafts[field.key] ?? "null");
    } catch {
      notify.error(t("core.extensions.msg.invalid_json", 'Invalid JSON for ":field".', { field: labelFor(field.key) }));
      return;
    }
  }

  await submitConfig(configTargetId.value, payload);
  if (!configError.value) {
    notify.success(t("core.extensions.msg.config_saved", "Configuration saved."));
    configDialogOpen.value = false;
  }
}

async function openDetailsDialog(extension: ExtensionSummary): Promise<void> {
  detailsData.value = await fetchDetail(extension.id);
  detailsDialogOpen.value = true;
}
</script>

<template>
  <div class="extensions-view">
    <PixelyPageHeader
      :title="$t('core.ui_extensions.title.extension_manager', 'Extension Manager')"
      :description="$t('core.ui_extensions.msg.manage_installed_extensions_toggle_states_ins', 'Manage installed extensions, toggle states, inspect dependencies and apply updates.')"
    >
      <template #actions>
        <v-btn
          v-if="authStore.can('system.extensions.install')"
          color="primary"
          prepend-icon="mdi-plus"
          variant="flat"
          @click="openInstallDialog"
        >
          {{ $t('core.extensions.action.install', 'Install extension') }}
        </v-btn>
      </template>
    </PixelyPageHeader>

    <v-card
      elevation="0"
      border
    >
      <v-card-title class="d-flex align-center justify-space-between py-3">
        <span class="text-subtitle-1 font-weight-bold">{{ $t('core.ui_extensions.msg.installed_extensions', 'Installed Extensions') }}</span>
        <div class="d-flex align-center ga-4">
          <v-switch
            v-if="authStore.can('system.extensions.install')"
            v-model="deletionUnlocked"
            :label="$t('core.extensions.action.enable_uninstall', 'Enable uninstall')"
            density="compact"
            color="error"
            hide-details
          />
          <v-btn
            size="small"
            variant="tonal"
            :loading="loading"
            @click="fetchExtensions"
          >
            {{ $t('core.common.action.refresh', 'Refresh') }}
          </v-btn>
          <v-btn
            size="small"
            variant="tonal"
            prepend-icon="mdi-graph"
            @click="graphDialogOpen = true"
          >
            {{ $t('core.extensions.action.dependency_graph', 'Dependency graph') }}
          </v-btn>
        </div>
      </v-card-title>

      <v-tabs
        v-model="activeTab"
        class="px-4"
      >
        <v-tab value="enabled">
          {{ $t('core.extensions.msg.enabled_tab', 'Enabled') }} ({{ enabledExtensions.length }})
        </v-tab>
        <v-tab value="disabled">
          {{ $t('core.extensions.msg.disabled_tab', 'Disabled') }} ({{ disabledExtensions.length }})
        </v-tab>
      </v-tabs>
      <v-divider />

      <v-alert
        v-if="error"
        type="error"
        density="compact"
        class="mx-4 mt-4"
      >
        {{
          error.message
        }}
      </v-alert>

      <v-data-table
        :headers="headers"
        :items="visibleExtensions"
        :loading="loading"
        item-value="id"
      >
        <template #no-data>
          <p class="text-medium-emphasis py-6">
            {{ activeTab === "enabled" ? $t('core.extensions.msg.no_enabled', 'No enabled extensions.') : $t('core.extensions.msg.no_disabled', 'No disabled extensions.') }}
          </p>
        </template>

        <template #item.dependencies="{ item }">
          <v-chip
            v-for="dep in item.dependencies"
            :key="dep"
            size="small"
            class="mr-1"
          >
            {{ dep }}
          </v-chip>
          <span
            v-if="item.dependencies.length === 0"
            class="text-medium-emphasis"
          >—</span>
        </template>

        <template #item.enabled="{ item }">
          <v-switch
            :model-value="item.enabled"
            :disabled="!authStore.can('system.extensions.manage')"
            :loading="toggling"
            color="success"
            density="compact"
            hide-details
            @update:model-value="handleToggle(item)"
          />
        </template>

        <template #item.actions="{ item }">
          <v-btn
            icon="mdi-eye"
            size="small"
            variant="text"
            @click="openDetailsDialog(item)"
          />
          <v-btn
            v-if="authStore.can('system.extensions.manage')"
            icon="mdi-cog"
            size="small"
            variant="text"
            @click="openConfigDialog(item)"
          />
          <v-btn
            v-if="authStore.can('system.extensions.install')"
            icon="mdi-upload"
            size="small"
            variant="text"
            @click="openUpdateDialog(item)"
          />
          <v-btn
            v-if="authStore.can('system.extensions.install')"
            icon="mdi-delete"
            size="small"
            variant="text"
            color="error"
            :disabled="!deletionUnlocked"
            @click="handleUninstall(item)"
          />
        </template>
      </v-data-table>
    </v-card>

    <!-- Install dialog -->
    <v-dialog
      v-model="installDialogOpen"
      max-width="480"
      persistent
    >
      <v-card :title="$t('core.extensions.title.install_extension', 'Install a new extension')">
        <v-card-text>
          <v-file-input
            v-model="installFile"
            :label="$t('core.extensions.msg.package_label', 'Extension package (.zip)')"
            accept=".zip"
            :disabled="installing"
          />
          <v-alert
            v-if="installError"
            type="error"
            density="compact"
            class="mt-2"
          >
            {{ installError.message }}
          </v-alert>
        </v-card-text>
        <v-card-actions>
          <v-spacer />
          <v-btn
            variant="text"
            @click="installDialogOpen = false"
          >
            {{ $t('core.common.action.cancel', 'Cancel') }}
          </v-btn>
          <v-btn
            color="primary"
            :loading="installing"
            :disabled="!getSelectedFile(installFile)"
            @click="handleInstall"
          >
            {{ $t('core.extensions.action.install_confirm', 'Install') }}
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- Update dialog -->
    <v-dialog
      v-model="updateDialogOpen"
      max-width="480"
      persistent
    >
      <v-card :title="$t('core.extensions.title.update_extension', 'Update :name', { name: updateTargetId ?? '' })">
        <v-card-text>
          <v-file-input
            v-model="updateFile"
            :label="$t('core.extensions.msg.new_package_label', 'New package (.zip)')"
            accept=".zip"
            :disabled="updating"
          />
          <v-alert
            v-if="updateError"
            type="error"
            density="compact"
            class="mt-2"
          >
            {{ updateError.message }}
          </v-alert>
        </v-card-text>
        <v-card-actions>
          <v-spacer />
          <v-btn
            variant="text"
            @click="updateDialogOpen = false"
          >
            {{ $t('core.common.action.cancel', 'Cancel') }}
          </v-btn>
          <v-btn
            color="primary"
            :loading="updating"
            :disabled="!getSelectedFile(updateFile)"
            @click="handleUpdate"
          >
            {{ $t('core.extensions.action.update_confirm', 'Update') }}
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- Config dialog -->
    <v-dialog
      v-model="configDialogOpen"
      max-width="600"
      persistent
    >
      <v-card :title="$t('core.extensions.title.config_extension', 'Configuration — :name', { name: configTargetId ?? '' })">
        <v-card-text>
          <p v-if="loadingConfig">
            {{ $t('core.common.msg.loading', 'Loading…') }}
          </p>

          <p
            v-else-if="!configFields.length"
            class="text-medium-emphasis"
          >
            {{ $t('core.extensions.msg.no_config', 'This extension has no configurable settings.') }}
          </p>

          <template v-else>
            <div
              v-for="field in configFields"
              :key="field.key"
              class="mb-4"
            >
              <v-switch
                v-if="field.kind === 'boolean'"
                v-model="formValues[field.key]"
                :label="labelFor(field.key)"
                density="compact"
                hide-details
              />
              <v-text-field
                v-else-if="field.kind === 'number'"
                v-model.number="formValues[field.key]"
                :label="labelFor(field.key)"
                type="number"
                density="compact"
              />
              <v-text-field
                v-else-if="field.kind === 'string'"
                v-model="formValues[field.key]"
                :label="labelFor(field.key)"
                density="compact"
              />
              <v-combobox
                v-else-if="field.kind === 'string-array'"
                :model-value="stringArrayValue(field.key)"
                :label="labelFor(field.key)"
                multiple
                chips
                closable-chips
                density="compact"
                :hint="$t('core.extensions.msg.press_enter_hint', 'Press enter after each value')"
                persistent-hint
                @update:model-value="(value) => setStringArrayValue(field.key, value)"
              />
              <v-textarea
                v-else
                v-model="jsonDrafts[field.key]"
                :label="`${labelFor(field.key)} (JSON)`"
                rows="4"
                font="monospace"
                :hint="$t('core.extensions.msg.json_fallback_hint', 'No simple form control for this shape — edit as JSON')"
                persistent-hint
              />
            </div>
          </template>

          <v-alert
            v-if="configError"
            type="error"
            density="compact"
            class="mt-2"
          >
            {{ configError.message }}
          </v-alert>
        </v-card-text>
        <v-card-actions>
          <v-spacer />
          <v-btn
            variant="text"
            @click="configDialogOpen = false"
          >
            {{ $t('core.common.action.cancel', 'Cancel') }}
          </v-btn>
          <v-btn
            color="primary"
            :loading="savingConfig"
            @click="handleSaveConfig"
          >
            {{ $t('core.common.action.save', 'Save') }}
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- Details dialog -->
    <v-dialog
      v-model="detailsDialogOpen"
      max-width="600"
    >
      <v-card :title="$t('core.extensions.title.details_extension', 'Details — :id', { id: detailsData?.id ?? '' })">
        <v-card-text>
          <p v-if="loadingDetails">
            {{ $t('core.common.msg.loading', 'Loading…') }}
          </p>
          <v-list
            v-else-if="detailsData"
            density="compact"
          >
            <v-list-item
              :title="$t('core.extensions.msg.detail_name', 'Name')"
              :subtitle="detailsData.name"
            />
            <v-list-item
              :title="$t('core.extensions.msg.detail_version', 'Version')"
              :subtitle="detailsData.version"
            />
            <v-list-item
              :title="$t('core.extensions.msg.detail_enabled', 'Enabled')"
              :subtitle="detailsData.enabled ? $t('core.extensions.msg.detail_yes', 'Yes') : $t('core.extensions.msg.detail_no', 'No')"
            />
            <v-list-item
              :title="$t('core.extensions.msg.detail_dependencies', 'Dependencies')"
              :subtitle="detailsData.dependencies.join(', ') || $t('core.extensions.msg.detail_none', 'None')"
            />
          </v-list>
        </v-card-text>
        <v-card-actions>
          <v-spacer />
          <v-btn
            variant="text"
            @click="detailsDialogOpen = false"
          >
            {{ $t('core.common.action.close', 'Close') }}
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- Dependency graph dialog -->
    <v-dialog
      v-model="graphDialogOpen"
      max-width="900"
    >
      <v-card :title="$t('core.extensions.title.dependency_graph', 'Extension dependency graph')">
        <v-card-text>
          <ExtensionDependencyGraph :extensions="extensionsStore.extensions" />
        </v-card-text>
        <v-card-actions>
          <v-spacer />
          <v-btn
            variant="text"
            @click="graphDialogOpen = false"
          >
            {{ $t('core.common.action.close', 'Close') }}
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </div>
</template>
