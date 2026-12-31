<script setup lang="ts">
// Gallery administration screen. Follows shared UX conventions:
// upload in a v-dialog, deletion via the shared confirm dialog,
// feedback via toast.
import { onMounted, ref } from "vue";
import { useApi } from "@shared/composables/useApi";
import { useConfirmDialog } from "@shared/composables/useConfirmDialog";
import { useNotify } from "@shared/composables/useNotify";
import { useGalleryStore } from "../store/gallery.store";
import type { Photo } from "../models/Photo";
import { useAuthStore } from '@core/auth/store/auth.store'
import { PixelyPageHeader, PixelyCard, PixelyEmptyState } from '@design-system'
import { translate } from '@shared/plugins/i18n'

const headers = [
  { title: "ID", key: "id", align: "center" as const, sortable: false },
  { title: translate('gallery.ui.object.form.title', 'Title'), key: "title", sortable: false },
  { title: translate('gallery.ui.object.form.file', 'File'), key: "filename", sortable: false },
  { title: "", key: "actions", align: "end" as const, sortable: false },
];

const perPage = 20;
const currentPage = ref(1);

const authStore = useAuthStore();
const galleryStore = useGalleryStore();
const { confirm } = useConfirmDialog();
const notify = useNotify();

const {
  loading,
  error,
  execute: fetchPhotos,
} = useApi(galleryStore.fetchPhotos);
const { loading: deleting, execute: removePhoto } = useApi(
  galleryStore.deletePhoto,
);
const {
  loading: uploading,
  error: uploadError,
  execute: submitUpload,
} = useApi(galleryStore.uploadPhoto);

const dialogOpen = ref(false);
const uploadTitle = ref("");
const uploadFile = ref<File | File[] | null>(null);

onMounted(() => {
  fetchPhotos(currentPage.value, perPage);
});

function getSelectedFile(): File | undefined {
  const value = uploadFile.value;
  return Array.isArray(value) ? value[0] : (value ?? undefined);
}

function openUploadDialog(): void {
  uploadTitle.value = "";
  uploadFile.value = null;
  dialogOpen.value = true;
}

function closeDialog(): void {
  dialogOpen.value = false;
}

async function handlePageChange(page: number): Promise<void> {
  currentPage.value = page;
  await fetchPhotos(page, perPage);
}

async function handleDelete(photo: Photo): Promise<void> {
  const confirmed = await confirm({
    title: translate('gallery.ui.title.delete_photo', 'Delete photo'),
    message: translate('gallery.ui.msg.delete_filename_this_cannot_be_undone', 'Delete ":filename"? This cannot be undone.', { filename: photo.title ?? photo.filename }),
    confirmText: translate('gallery.ui.action.delete', 'Delete'),
  });

  if (!confirmed) {
    return;
  }

  await removePhoto(photo.id);
  notify.success(translate('gallery.ui.msg.photo_deleted', 'Photo deleted.'));
  await fetchPhotos(currentPage.value, perPage);
}

async function handleUpload(): Promise<void> {
  const file = getSelectedFile();
  if (!file) {
    return;
  }

  const result = await submitUpload(uploadTitle.value, file);

  if (result) {
    notify.success(translate('gallery.ui.msg.photo_uploaded', 'Photo uploaded.'));
    closeDialog();
    currentPage.value = 1;
    await fetchPhotos(1, perPage);
  }
}

function displayTitle(photo: Photo): string {
  return photo.title ?? "(untitled)";
}
</script>

<template>
  <div class="gallery-view">
    <PixelyPageHeader
      :title="$t('gallery.ui.title.gallery_manager', 'Gallery Manager')"
      :description="$t('gallery.ui.msg.manage_uploaded_photos_albums_exif_metadata', 'Manage uploaded photos, albums, EXIF metadata and media assets.')"
    >
      <template #actions>
        <v-btn
          v-if="authStore.can('gallery.photos.manage')"
          color="primary"
          prepend-icon="mdi-plus"
          variant="flat"
          @click="openUploadDialog"
        >
          {{ $t('gallery.ui.action.upload_photo', 'Upload photo') }}
        </v-btn>
      </template>
    </PixelyPageHeader>

    <PixelyCard
      accent="extension"
      extension="gallery"
    >
      <div class="d-flex align-center justify-space-between py-3">
        <span class="text-subtitle-1 font-weight-bold">{{ $t('gallery.ui.msg.photo_library', 'Photo Library') }}</span>
        <v-btn
          size="small"
          variant="tonal"
          :loading="loading"
          @click="handlePageChange(currentPage)"
        >
          {{ $t('gallery.ui.action.refresh', 'Refresh') }}
        </v-btn>
      </div>

      <v-alert
        v-if="error"
        type="error"
        density="compact"
        class="mx-4 mb-4"
      >
        {{
          error.message
        }}
      </v-alert>

      <v-data-table
        :headers="headers"
        :items="galleryStore.photos"
        :loading="loading"
        item-value="id"
        :items-per-page="perPage"
        hide-default-footer
      >
        <template #no-data>
          <PixelyEmptyState
            icon="mdi-image-outline"
            :title="$t('gallery.ui.msg.no_photos_yet_upload_one_to', 'No photos yet. Upload one to get started.')"
          />
        </template>

        <template #item.title="{ item }">
          {{ displayTitle(item) }}
        </template>

        <template #item.actions="{ item }">
          <v-btn
            v-if="authStore.can('gallery.photos.delete')"
            icon="mdi-delete"
            size="small"
            variant="text"
            color="error"
            :loading="deleting"
            @click="handleDelete(item)"
          />
        </template>
      </v-data-table>

      <v-card-actions
        v-if="galleryStore.meta"
        class="justify-center mt-4"
      >
        <v-pagination
          :model-value="galleryStore.meta.current_page"
          :length="galleryStore.meta.last_page"
          :disabled="loading"
          @update:model-value="handlePageChange"
        />
      </v-card-actions>
    </PixelyCard>

    <!-- Upload dialog -->
    <v-dialog
      v-model="dialogOpen"
      max-width="480"
      persistent
    >
      <v-card :title="$t('gallery.ui.title.upload_a_photo', 'Upload a photo')">
        <v-card-text>
          <v-form @submit.prevent="handleUpload">
            <v-text-field
              v-model="uploadTitle"
              :label="$t('gallery.ui.object.form.title_optional', 'Title (optional)')"
            />
            <v-file-input
              v-model="uploadFile"
              :label="$t('gallery.ui.object.form.image', 'Image')"
              accept="image/*"
              :disabled="uploading"
            />

            <v-alert
              v-if="uploadError"
              type="error"
              density="compact"
              class="mt-2"
            >
              {{ uploadError.message }}
            </v-alert>
          </v-form>
        </v-card-text>
        <v-card-actions>
          <v-spacer />
          <v-btn
            variant="text"
            @click="closeDialog"
          >
            {{ $t('gallery.ui.action.cancel', 'Cancel') }}
          </v-btn>
          <v-btn
            color="primary"
            :loading="uploading"
            :disabled="!getSelectedFile()"
            @click="handleUpload"
          >
            {{ $t('gallery.ui.action.upload', 'Upload') }}
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </div>
</template>
