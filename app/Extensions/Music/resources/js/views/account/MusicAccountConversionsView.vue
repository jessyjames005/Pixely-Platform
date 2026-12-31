<script setup lang="ts">
/**
 * The listener's recent MP3/MP4 conversions (Media Converter extension):
 * status, expiry and a download link while the file is still available.
 */
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { useConvertRightsPreference } from '@core/settings/composables/useConvertRightsPreference'
import { apiClient, ApiClientError } from '@shared/services/apiClient'
import { useI18nStore } from '@shared/store/i18n.store'
import { formatDateTime } from '../../utils/accountTracks'
import AccountPageHeader from '../../components/AccountPageHeader.vue'
import TrackListStates from '../../components/TrackListStates.vue'

interface UserConversion {
  id: string
  status: 'queued' | 'processing' | 'completed' | 'failed' | 'expired'
  format: 'mp3' | 'mp4'
  title: string | null
  artist: string | null
  thumbnail_url: string | null
  error_code: string | null
  created_at: string | null
  expires_at: string
  download_url: string | null
}

const POLL_MS = 4000

const convertRights = useConvertRightsPreference()
const alwaysConfirm = ref(false)
const savingPreference = ref(false)
const preferenceFailed = ref(false)

async function savePreference(value: boolean | null): Promise<void> {
  savingPreference.value = true
  preferenceFailed.value = false
  try {
    await convertRights.save(value === true)
    alwaysConfirm.value = value === true
  } catch {
    preferenceFailed.value = true
  } finally {
    savingPreference.value = false
  }
}

onMounted(async () => {
  alwaysConfirm.value = await convertRights.load()
})

const i18n = useI18nStore()
const conversions = ref<UserConversion[]>([])
const loading = ref(false)
const failed = ref(false)
// 404 = the Media Converter extension is not enabled on this platform.
const unavailable = ref(false)
let timer: ReturnType<typeof setTimeout> | undefined

const isRunning = (item: UserConversion): boolean => item.status === 'queued' || item.status === 'processing'
const statusFallback: Record<UserConversion['status'], string> = {
  queued: 'En attente',
  processing: 'En cours',
  completed: 'Prête',
  failed: 'Échec',
  expired: 'Expirée',
}
const statusColor: Record<UserConversion['status'], string> = {
  queued: 'default',
  processing: 'info',
  completed: 'success',
  failed: 'error',
  expired: 'default',
}

const rows = computed(() =>
  conversions.value.map((item) => ({
    ...item,
    cover: item.thumbnail_url && /^https?:\/\//.test(item.thumbnail_url) ? item.thumbnail_url : null,
    created: formatDateTime(item.created_at, i18n.locale),
    expires: formatDateTime(item.expires_at, i18n.locale),
  })),
)

async function load(showSpinner = true): Promise<void> {
  if (showSpinner) loading.value = true
  failed.value = false
  try {
    const response = await apiClient.get<{ data: UserConversion[] }>('/me/media-converter/conversions')
    conversions.value = response.data
    unavailable.value = false
  } catch (error) {
    if (error instanceof ApiClientError && error.status === 404) unavailable.value = true
    else failed.value = true
  } finally {
    loading.value = false
  }

  // Follow running conversions until they are over.
  clearTimeout(timer)
  if (conversions.value.some(isRunning)) timer = setTimeout(() => void load(false), POLL_MS)
}

onMounted(() => void load())
onBeforeUnmount(() => clearTimeout(timer))
</script>

<template>
  <section data-testid="account-conversions">
    <AccountPageHeader
      :title="$t('music.ui.account.conversions', 'Conversions')"
      :subtitle="$t('music.ui.account.conversions_subtitle', 'Vos derniers fichiers MP3 et MP4. Un fichier reste disponible quelques heures.')"
    />

    <v-switch
      :model-value="alwaysConfirm"
      :loading="savingPreference"
      :disabled="savingPreference"
      :label="$t('music.ui.account.always_confirm_rights', 'J’ai le droit de convertir : toujours cocher la case')"
      color="primary"
      hide-details
      @update:model-value="savePreference"
    />
    <p v-if="preferenceFailed" role="alert">
      {{ $t('music.ui.account.preference_failed', 'Impossible d’enregistrer la préférence.') }}
    </p>

    <p
      v-if="unavailable"
      class="conv-unavailable"
    >
      {{ $t('music.ui.account.conversions_unavailable', 'Le convertisseur n\'est pas activé sur cette plateforme.') }}
    </p>

    <TrackListStates
      v-else
      :loading="loading"
      :error="failed"
      :empty="rows.length === 0"
      :empty-text="$t('music.ui.account.empty_conversions', 'Aucune conversion pour le moment. Lancez-en une depuis le menu ⋮ d\'un titre ou depuis le lecteur.')"
      @retry="load()"
    />

    <ul
      v-if="rows.length > 0"
      class="conv-list"
    >
      <li
        v-for="item in rows"
        :key="item.id"
        class="conv-item"
        data-testid="conversion-item"
      >
        <div class="conv-item__cover">
          <img
            v-if="item.cover"
            :src="item.cover"
            alt=""
            loading="lazy"
          >
          <v-icon
            v-else
            icon="mdi-music-note"
            size="24"
          />
        </div>

        <div class="conv-item__text">
          <div class="conv-item__title">
            {{ item.title ?? $t('music.ui.account.untitled_conversion', 'Conversion') }}
            <span class="conv-item__format">{{ item.format.toUpperCase() }}</span>
          </div>
          <div class="conv-item__meta">
            <span v-if="item.artist">{{ item.artist }} · </span>{{ item.created }}
            <span v-if="item.status === 'completed' && item.expires">
              · {{ $t('music.ui.account.available_until', 'Disponible jusqu\'au :date', { date: item.expires }) }}
            </span>
          </div>
        </div>

        <v-chip
          size="small"
          :color="statusColor[item.status]"
          variant="tonal"
        >
          <v-progress-circular
            v-if="isRunning(item)"
            indeterminate
            size="12"
            width="2"
            class="mr-2"
          />
          {{ $t(`music.ui.account.conversion_status_${item.status}`, statusFallback[item.status]) }}
        </v-chip>

        <v-btn
          v-if="item.download_url"
          :href="item.download_url"
          download
          variant="flat"
          class="mac-accent-btn"
          size="small"
          prepend-icon="mdi-download"
        >
          {{ $t('music.ui.account.download', 'Télécharger') }}
        </v-btn>
      </li>
    </ul>
  </section>
</template>

<style scoped>
.conv-unavailable {
  margin: 40px 0;
  color: var(--mac-muted);
  text-align: center;
}

.conv-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
  margin: 0;
  padding: 0;
  list-style: none;
}

.conv-item {
  display: grid;
  grid-template-columns: 52px minmax(0, 1fr) auto auto;
  align-items: center;
  gap: 14px;
  padding: 10px 14px;
  border: 1px solid var(--mac-border);
  border-radius: 10px;
  background: var(--mac-surface);
}

.conv-item__cover {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 52px;
  height: 52px;
  overflow: hidden;
  border-radius: 6px;
  background: var(--mac-surface-strong);
  color: var(--mac-muted);
}

.conv-item__cover img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.conv-item__text {
  min-width: 0;
}

.conv-item__title {
  overflow: hidden;
  font-weight: 600;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.conv-item__format {
  margin-left: 6px;
  padding: 1px 6px;
  border-radius: 4px;
  background: var(--mac-surface-strong);
  font-size: 0.65rem;
  font-weight: 700;
  letter-spacing: 0.04em;
}

.conv-item__meta {
  color: var(--mac-muted);
  font-size: 0.82rem;
}

@media (max-width: 720px) {
  .conv-item {
    grid-template-columns: 52px minmax(0, 1fr);
  }
}
</style>
