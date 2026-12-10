<script setup lang="ts">
/**
 * Media Converter Extension Login View with OAuth and Two-Factor Authentication (2FA) support.
 */
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@core/auth/store/auth.store'
import AuthCard from '@core/auth/components/AuthCard.vue'

const router = useRouter()
const authStore = useAuthStore()

const email = ref('')
const password = ref('')
const remember = ref(false)
const loading = ref(false)
const errorMessage = ref('')

const twoFactorRequired = ref(false)
const twoFactorCode = ref('')

async function handleLogin(): Promise<void> {
  loading.value = true
  errorMessage.value = ''
  try {
    if (twoFactorRequired.value) {
      await authStore.completeTwoFactorChallenge({ code: twoFactorCode.value })
      if (authStore.can('system.admin.access')) {
        router.push({ name: 'admin.media-converter' })
      } else {
        router.push('/pixely-converter')
      }
      return
    }

    const res = await authStore.login(
      email.value,
      password.value,
      remember.value,
    )

    if (res.twoFactorRequired) {
      twoFactorRequired.value = true
    } else {
      if (authStore.can('system.admin.access')) {
        router.push({ name: 'admin.media-converter' })
      } else {
        router.push('/pixely-converter')
      }
    }
  } catch (err: any) {
    errorMessage.value = err?.message || 'Identifiants invalides ou erreur de connexion.'
  } finally {
    loading.value = false
  }
}

function handleOAuth(provider: 'google' | 'github'): void {
  window.location.href = `/api/v1/auth/oauth/${provider}`
}
</script>

<template>
  <AuthCard
    title="Connexion à Pixely Converter"
    subtitle="Connectez-vous pour retrouver votre espace de conversion."
    logo-alt="Pixely Converter"
    brand-eyebrow="PIXELY MEDIA CONVERTER"
    brand-heading="Rapide, sécurisé et sans publicité."
    brand-description="Convertissez et téléchargez vos vidéos et musiques préférées en MP3 ou MP4 instantanément."
    brand-footer="La conversion multimédia, à portée de clic."
    form-eyebrow="VOTRE ESPACE CONVERSION"
    home-href="/pixely-converter"
    home-label="Retour à Pixely Converter"
    :accent-color="'#e11d48'"
    :accent-glow-color="'#fb7185'"
  >
    <v-alert
      v-if="errorMessage"
      type="error"
      density="compact"
      class="mb-4"
    >
      {{ errorMessage }}
    </v-alert>

    <v-form @submit.prevent="handleLogin">
      <template v-if="!twoFactorRequired">
        <v-text-field
          v-model="email"
          label="Adresse email"
          type="email"
          autocomplete="email"
          variant="outlined"
          prepend-inner-icon="mdi-email-outline"
          required
          class="mb-3"
        />
        <v-text-field
          v-model="password"
          label="Mot de passe"
          type="password"
          autocomplete="current-password"
          variant="outlined"
          prepend-inner-icon="mdi-lock-outline"
          required
          class="mb-3"
        />
        <div class="d-flex align-center justify-space-between mb-4 flex-wrap">
          <v-checkbox
            v-model="remember"
            label="Se souvenir de moi"
            hide-details
            density="compact"
          />
          <router-link
            to="/forgot-password"
            class="text-body-2 text-decoration-none"
            :style="{ color: '#e11d48' }"
          >
            Mot de passe oublié ?
          </router-link>
        </div>
      </template>

      <template v-else>
        <v-alert
          type="info"
          density="compact"
          class="mb-4"
        >
          Veuillez entrer votre code de vérification à double facteur (2FA / TOTP).
        </v-alert>
        <v-text-field
          v-model="twoFactorCode"
          label="Code 2FA (6 chiffres)"
          prepend-inner-icon="mdi-shield-check-outline"
          variant="outlined"
          maxlength="6"
          required
          class="mb-4"
        />
      </template>

      <v-btn
        variant="flat"
        :style="{ backgroundColor: '#e11d48' }"
        block
        size="large"
        type="submit"
        :loading="loading"
        class="font-weight-bold mb-4 text-white"
      >
        <span class="text-white font-weight-bold">{{ twoFactorRequired ? 'Vérifier le code 2FA' : 'Se connecter' }}</span>
      </v-btn>
    </v-form>

    <div
      v-if="!twoFactorRequired"
      class="auth-oauth-section mt-4"
    >
      <div class="auth-oauth-divider text-center text-caption text-medium-emphasis mb-3">
        Ou continuer avec
      </div>
      <div class="auth-oauth-icons">
        <v-btn
          variant="outlined"
          icon
          class="auth-oauth-icon"
          aria-label="Continuer avec Google"
          title="Google"
          @click="handleOAuth('google')"
        >
          <v-icon icon="mdi-google" />
        </v-btn>
        <v-btn
          variant="outlined"
          icon
          class="auth-oauth-icon"
          aria-label="Continuer avec GitHub"
          title="GitHub"
          @click="handleOAuth('github')"
        >
          <v-icon icon="mdi-github" />
        </v-btn>
      </div>
    </div>
  </AuthCard>
</template>
