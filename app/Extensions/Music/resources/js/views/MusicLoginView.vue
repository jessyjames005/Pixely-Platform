<script setup lang="ts">
/**
 * Music Extension Login View with OAuth and Two-Factor Authentication (2FA) support.
 */
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@core/auth/store/auth.store'
import AuthCard from '@core/auth/components/AuthCard.vue'
import { extensionAccents } from '@design-system/tokens/design-tokens'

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
        router.push({ name: 'admin.music' })
      } else {
        router.push('/pixely-music')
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
        router.push({ name: 'admin.music' })
      } else {
        router.push('/pixely-music')
      }
    }
  } catch (err: any) {
    errorMessage.value = err?.message || 'Identifiants invalides ou erreur de connexion.'
  } finally {
    loading.value = false
  }
}

function handleOAuth(provider: 'google' | 'github'): void {
  // Redirect to platform OAuth provider endpoint
  window.location.href = `/api/v1/auth/oauth/${provider}`
}
</script>

<template>
  <AuthCard
    :title="$t('music.ui.title.sign_in_to_pixely_music', 'Connexion à Pixely Music')"
    :subtitle="$t('music.ui.msg.sign_in_to_access_your_music', 'Connectez-vous pour retrouver votre espace musique.')"
    brand-logo="/brand/extensions/music/logo-dark.svg"
    mobile-logo="/brand/extensions/music/logo-light.svg"
    logo-alt="Pixely Music"
    brand-eyebrow="PIXELY MUSIC"
    brand-heading="Écoutez. Découvrez. Vibrez."
    brand-description="Explorez des vidéos, retrouvez vos artistes et laissez-vous guider vers votre prochain morceau favori."
    brand-footer="La musique, à votre rythme."
    form-eyebrow="VOTRE ESPACE MUSICAL"
    home-href="/pixely-music"
    :home-label="$t('music.ui.msg.back_to_pixely_music', 'Retour à Pixely Music')"
    :accent-color="extensionAccents.light.music.primary"
    :accent-glow-color="extensionAccents.dark.music.accent"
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
          :label="$t('music.ui.object.form.email_address', 'Adresse email')"
          type="email"
          autocomplete="email"
          variant="outlined"
          prepend-inner-icon="mdi-email-outline"
          required
          class="mb-3"
        />
        <v-text-field
          v-model="password"
          :label="$t('music.ui.object.form.password', 'Mot de passe')"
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
            :label="$t('music.ui.object.form.remember_me', 'Se souvenir de moi')"
            hide-details
            density="compact"
          />
          <router-link
            to="/forgot-password"
            class="text-body-2 text-decoration-none"
            :style="{ color: extensionAccents.light.music.primary }"
          >
            {{ $t('music.ui.action.forgot_password', 'Mot de passe oublié ?') }}
          </router-link>
        </div>
      </template>

      <template v-else>
        <v-alert
          type="info"
          density="compact"
          class="mb-4"
        >
          {{ $t('music.ui.msg.please_enter_your_two_factor_verification', 'Veuillez entrer votre code de vérification à double facteur (2FA / TOTP).') }}
        </v-alert>
        <v-text-field
          v-model="twoFactorCode"
          :label="$t('music.ui.object.form.2fa_code_6_digits', 'Code 2FA (6 chiffres)')"
          prepend-inner-icon="mdi-shield-check-outline"
          variant="outlined"
          maxlength="6"
          required
          class="mb-4"
        />
      </template>

      <v-btn
        variant="flat"
        :style="{ backgroundColor: extensionAccents.light.music.primary }"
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
        {{ $t('music.ui.msg.or_continue_with', 'Ou continuer avec') }}
      </div>
      <div class="auth-oauth-icons">
        <v-btn
          variant="outlined"
          icon
          class="auth-oauth-icon"
          :aria-label="$t('music.ui.msg.continue_with_google', 'Continuer avec Google')"
          title="Google"
          @click="handleOAuth('google')"
        >
          <v-icon icon="mdi-google" />
        </v-btn>
        <v-btn
          variant="outlined"
          icon
          class="auth-oauth-icon"
          :aria-label="$t('music.ui.msg.continue_with_github', 'Continuer avec GitHub')"
          title="GitHub"
          @click="handleOAuth('github')"
        >
          <v-icon icon="mdi-github" />
        </v-btn>
      </div>
    </div>

    <div class="text-center mt-6">
      <span class="text-body-2 text-medium-emphasis">{{ $t('music.ui.msg.no_account_yet', 'Pas encore de compte ?') }} </span>
      <router-link
        to="/pixely-music/register"
        class="font-weight-bold text-decoration-none"
        :style="{ color: extensionAccents.light.music.primary }"
      >
        {{ $t('music.ui.action.sign_up', 'S\'inscrire') }}
      </router-link>
    </div>
  </AuthCard>
</template>
