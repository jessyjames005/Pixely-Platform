<script setup lang="ts">
// Users administration screen: list, create, edit and delete Core users.
// Follows the shared UX conventions: create/edit in a v-dialog,
// deletion via the shared confirm dialog, feedback via toast.
import { computed, onMounted, ref } from "vue";
import { useApi } from "@shared/composables/useApi";
import { useConfirmDialog } from "@shared/composables/useConfirmDialog";
import { useNotify } from "@shared/composables/useNotify";
import { useUsersStore } from "../store/users.store";
import { useRolesStore } from "@core/roles/store/roles.store";
import type { User } from "../models/User";
import { useAuthStore } from "@core/auth/store/auth.store";
import { translate as t } from "@shared/plugins/i18n";
import { PixelyPageHeader, PixelyCard } from "@design-system";
import { fieldErrorsFrom, hasGlobalError } from "@shared/utils/apiFieldErrors";

const headers = computed(() => [
  { title: t("core.users.msg.id_column", "ID"), key: "id", align: "center" as const, sortable: false },
  { title: t("core.entities.object.user.name.label", "Name"), key: "name", sortable: false },
  { title: t("core.entities.object.user.email.label", "Email"), key: "email", sortable: false },
  { title: t("core.users.msg.role_column", "Role"), key: "role", sortable: false },
  { title: "", key: "actions", align: "end" as const, sortable: false },
]);

const perPage = 20;
const currentPage = ref(1);

const usersStore = useUsersStore();
const rolesStore = useRolesStore();
const authStore = useAuthStore();
const { confirm } = useConfirmDialog();
const notify = useNotify();

const { loading, error, execute: fetchUsers } = useApi(usersStore.fetchUsers);

// Dialog state for the create/edit form
const dialogOpen = ref(false);
const editingUser = ref<User | null>(null);
const formName = ref("");
const formEmail = ref("");
const formPassword = ref("");
const isEditing = computed(() => editingUser.value !== null);

const {
  loading: saving,
  error: saveError,
  execute: submitCreate,
} = useApi(usersStore.createUser);
const {
  loading: updating,
  error: updateError,
  execute: submitUpdate,
} = useApi(usersStore.updateUser);
const {
  loading: deleting,
  error: deleteError,
  execute: removeUser,
} = useApi(usersStore.deleteUser);
const {
  loading: assigning,
  error: assignError,
  execute: submitAssign,
} = useApi(rolesStore.assignRole);

// Form state: the template ref lets us run the Vuetify validation rules
// before sending anything, and server-side validation errors are shown
// on the matching field.
const formRef = ref<{ validate: () => Promise<{ valid: boolean }> } | null>(null);
const activeError = computed(() => (isEditing.value ? updateError.value : saveError.value));
const fieldErrors = computed(() => fieldErrorsFrom(activeError.value));
const showGlobalFormError = computed(() => hasGlobalError(activeError.value));
const emailRules = [
  (v: string) => !!v || t("core.users.msg.email_required", "Email is required"),
  (v: string) =>
    !v || /^\S+@\S+\.\S+$/.test(v) || t("core.users.msg.email_invalid", "Enter a valid email address"),
];

onMounted(() => {
  fetchUsers(currentPage.value, perPage);
  rolesStore.fetchRoles();
});

async function handlePageChange(page: number): Promise<void> {
  currentPage.value = page;
  await fetchUsers(page, perPage);
}

function resetForm(): void {
  editingUser.value = null;
  formName.value = "";
  formEmail.value = "";
  formPassword.value = "";
  saveError.value = null;
  updateError.value = null;
}

function openCreateDialog(): void {
  resetForm();
  dialogOpen.value = true;
}

function openEditDialog(user: User): void {
  editingUser.value = user;
  formName.value = user.name;
  formEmail.value = user.email;
  formPassword.value = "";
  saveError.value = null;
  updateError.value = null;
  dialogOpen.value = true;
}

function closeDialog(): void {
  dialogOpen.value = false;
  resetForm();
}

async function handleSubmit(): Promise<void> {
  const validation = await formRef.value?.validate();
  if (validation && !validation.valid) {
    return;
  }

  if (isEditing.value && editingUser.value) {
    const payload: Record<string, string> = {
      name: formName.value,
      email: formEmail.value,
    };
    if (formPassword.value) {
      payload.password = formPassword.value;
    }

    const result = await submitUpdate(editingUser.value.id, payload);
    if (result) {
      notify.success(t("core.users.msg.user_updated", "User updated."));
      closeDialog();
      await fetchUsers(currentPage.value, perPage);
    }
    return;
  }

  const result = await submitCreate({
    name: formName.value,
    email: formEmail.value,
    password: formPassword.value,
  });

  if (result) {
    notify.success(t("core.users.msg.user_created", "User created."));
    closeDialog();
    currentPage.value = 1;
    await fetchUsers(1, perPage);
  }
}

async function handleDelete(user: User): Promise<void> {
  const confirmed = await confirm({
    title: t("core.users.title.confirm_delete_user", "Delete user"),
    message: t("core.users.msg.confirm_delete_user", 'Delete user ":name"? This cannot be undone.', { name: user.name }),
    confirmText: t("core.common.action.delete", "Delete"),
  });

  if (!confirmed) {
    return;
  }

  await removeUser(user.id);
  if (deleteError.value) {
    notify.error(deleteError.value.message);
    return;
  }

  notify.success(t("core.users.msg.user_deleted", "User deleted."));
  await fetchUsers(currentPage.value, perPage);
}

async function handleAssignRole(
  userId: string,
  roleName: string | null,
): Promise<void> {
  await submitAssign(userId, roleName);
  if (assignError.value) {
    notify.error(assignError.value.message);
  } else {
    notify.success(t("core.users.msg.role_assigned", roleName ? "Role assigned." : "Role removed."));
  }

  // Always reload so the select reflects what the server actually stored.
  await fetchUsers(currentPage.value, perPage);
}
</script>

<template>
  <div class="users-view">
    <PixelyPageHeader
      :title="$t('core.ui_users.title.users', 'Users')"
      :description="$t('core.ui_users.msg.manage_platform_user_accounts_assign_roles', 'Manage platform user accounts, assign roles and configure access permissions.')"
    >
      <template #actions>
        <v-btn
          v-if="authStore.can('users.manage')"
          color="primary"
          prepend-icon="mdi-plus"
          variant="flat"
          @click="openCreateDialog"
        >
          {{ $t('core.users.action.new_user', 'New user') }}
        </v-btn>
      </template>
    </PixelyPageHeader>

    <PixelyCard accent="core">
      <div class="d-flex align-center justify-space-between py-3 mb-2">
        <span class="text-subtitle-1 font-weight-bold">{{ $t('core.ui_users.msg.user_directory', 'User Directory') }}</span>
        <v-btn
          size="small"
          variant="tonal"
          :loading="loading"
          @click="handlePageChange(currentPage)"
        >
          {{ $t('core.common.action.refresh', 'Refresh') }}
        </v-btn>
      </div>

      <v-alert
        v-if="error"
        type="error"
        density="compact"
        class="mb-4"
      >
        {{
          error.message
        }}
      </v-alert>

      <v-data-table
        :headers="headers"
        :items="usersStore.users"
        :loading="loading"
        item-value="id"
        :items-per-page="perPage"
        hide-default-footer
      >
        <template #no-data>
          <p class="text-medium-emphasis py-6 text-center">
            {{ $t('core.users.msg.no_users_yet', 'No users yet. Create one to get started.') }}
          </p>
        </template>

        <template #item.role="{ item }">
          <v-select
            :model-value="item.role"
            :items="rolesStore.roles.map((role) => role.name)"
            density="compact"
            variant="underlined"
            hide-details
            clearable
            :disabled="assigning"
            @update:model-value="
              (value: string | null) => handleAssignRole(item.id, value)
            "
          />
        </template>

        <template #item.actions="{ item }">
          <div class="d-flex justify-end ga-1">
            <v-btn
              v-if="authStore.can('users.manage')"
              icon="mdi-pencil"
              :aria-label="$t('core.common.action.edit', 'Edit')"
              size="small"
              variant="text"
              @click="openEditDialog(item)"
            />
            <v-btn
              v-if="authStore.can('users.delete')"
              icon="mdi-delete"
              :aria-label="$t('core.common.action.delete', 'Delete')"
              size="small"
              variant="text"
              color="error"
              :disabled="deleting"
              @click="handleDelete(item)"
            />
          </div>
        </template>
      </v-data-table>

      <div
        v-if="usersStore.meta && usersStore.meta.last_page > 1"
        class="d-flex justify-center mt-4"
      >
        <v-pagination
          :model-value="usersStore.meta.current_page"
          :length="usersStore.meta.last_page"
          :disabled="loading"
          @update:model-value="handlePageChange"
        />
      </div>
    </PixelyCard>

    <!-- Create / edit dialog -->
    <v-dialog
      v-model="dialogOpen"
      max-width="480"
      persistent
    >
      <v-card :title="isEditing ? $t('core.users.title.edit_user', 'Edit user') : $t('core.users.title.create_user', 'Create a user')">
        <v-card-text>
          <v-form
            ref="formRef"
            @submit.prevent="handleSubmit"
          >
            <v-text-field
              v-model="formName"
              :label="$t('core.entities.object.user.name.label', 'Name')"
              :rules="[(v) => !!v || $t('core.users.msg.name_required', 'Name is required')]"
              :error-messages="fieldErrors.name"
              required
            />
            <v-text-field
              v-model="formEmail"
              :label="$t('core.entities.object.user.email.label', 'Email')"
              type="email"
              :rules="emailRules"
              :error-messages="fieldErrors.email"
              required
            />
            <v-text-field
              v-model="formPassword"
              :label="isEditing ? $t('core.users.msg.new_password_label', 'New password (optional)') : $t('core.entities.object.user.password.label', 'Password')"
              type="password"
              :rules="isEditing ? [] : [(v) => !!v || $t('core.users.msg.password_required', 'Password is required')]"
              :error-messages="fieldErrors.password"
              :required="!isEditing"
            />

            <v-alert
              v-if="activeError && showGlobalFormError"
              type="error"
              density="compact"
              class="mt-2"
            >
              {{ activeError.message }}
            </v-alert>
          </v-form>
        </v-card-text>
        <v-card-actions>
          <v-spacer />
          <v-btn
            variant="text"
            @click="closeDialog"
          >
            {{ $t('core.common.action.cancel', 'Cancel') }}
          </v-btn>
          <v-btn
            color="primary"
            :loading="saving || updating"
            @click="handleSubmit"
          >
            {{ isEditing ? $t('core.users.action.save_changes', 'Save changes') : $t('core.users.action.create_user', 'Create user') }}
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </div>
</template>
