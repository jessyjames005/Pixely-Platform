<script setup lang="ts">
// Presents persisted account identity and forwards avatar actions to the view.
import type { Profile } from '../models/User'

defineProps<{
  profile: Profile | null
  initials: string
  selectedAvatar: File | File[] | null
  uploading: boolean
  uploadError?: string
}>()

const emit = defineEmits<{
  'update:selectedAvatar': [value: File | File[] | null]
  upload: []
  reset: []
}>()
</script>

<template>
  <v-card
    class="profile-identity-card"
    variant="flat"
    role="region"
    :aria-label="$t('core.profile.title.account_overview', 'Account overview')"
  >
    <div
      class="profile-identity-card__accent"
      aria-hidden="true"
    />

    <v-card-text class="profile-identity-card__body">
      <div class="profile-identity-card__identity">
        <v-avatar
          class="profile-identity-card__avatar"
          size="84"
          :aria-label="profile?.name || $t('core.profile.title.profile', 'My profile')"
        >
          <v-img
            v-if="profile?.avatar_url"
            :src="profile.avatar_url"
            :alt="profile.name"
            cover
          />
          <span
            v-else
            class="profile-identity-card__initials"
          >
            {{ initials }}
          </span>
        </v-avatar>

        <div class="profile-identity-card__copy">
          <span class="profile-identity-card__eyebrow">
            {{ $t('core.profile.title.account_overview', 'Account overview') }}
          </span>
          <h2 class="profile-identity-card__name">
            {{ profile?.name || $t('core.profile.title.profile', 'My profile') }}
          </h2>
          <p class="profile-identity-card__email">
            {{ profile?.email || '—' }}
          </p>
        </div>
      </div>

      <div class="profile-identity-card__metadata">
        <div class="profile-identity-card__meta-item">
          <v-icon
            icon="mdi-clock-time-four-outline"
            size="18"
            aria-hidden="true"
          />
          <span>{{ profile?.timezone || 'UTC' }}</span>
        </div>
        <v-chip
          class="profile-identity-card__badge"
          size="small"
          variant="tonal"
          color="primary"
        >
          <v-icon
            start
            icon="mdi-account-circle-outline"
            size="16"
            aria-hidden="true"
          />
          {{ $t('core.profile.title.profile', 'My profile') }}
        </v-chip>
      </div>

      <v-divider class="my-5" />

      <div class="profile-identity-card__upload">
        <v-file-input
          :model-value="selectedAvatar"
          :label="$t('core.profile.action.choose_photo', 'Choose a photo')"
          :title="$t('core.profile.action.choose_photo_hint', 'Select an image file to use as your avatar.')"
          accept="image/*"
          prepend-icon="mdi-image-plus-outline"
          density="comfortable"
          variant="outlined"
          hide-details
          :disabled="uploading"
          @update:model-value="emit('update:selectedAvatar', $event)"
        />

        <div class="profile-identity-card__upload-actions">
          <v-btn
            color="primary"
            variant="flat"
            :loading="uploading"
            :disabled="!selectedAvatar"
            @click="emit('upload')"
          >
            <v-icon
              start
              icon="mdi-cloud-upload-outline"
            />
            {{ $t('core.profile.action.upload_photo', 'Upload new photo') }}
          </v-btn>
          <v-btn
            variant="text"
            :disabled="!selectedAvatar || uploading"
            @click="emit('reset')"
          >
            {{ $t('core.profile.action.reset', 'Reset') }}
          </v-btn>
        </div>

        <p class="profile-identity-card__hint">
          {{ $t('core.profile.msg.allowed_types_hint', 'Allowed image types, per Files extension settings.') }}
        </p>

        <v-alert
          v-if="uploadError"
          class="mt-3"
          type="error"
          density="compact"
          variant="tonal"
        >
          {{ uploadError }}
        </v-alert>
      </div>
    </v-card-text>
  </v-card>
</template>
