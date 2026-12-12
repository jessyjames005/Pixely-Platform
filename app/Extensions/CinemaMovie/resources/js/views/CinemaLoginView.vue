<script setup lang="ts">
/**
 * CinemaMovie Extension Login View with OAuth and Two-Factor Authentication (2FA) support.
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
        router.push({ name: 'admin.cinema-movie' })
      } else {
        router.push('/pixely-movies')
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
        router.push({ name: 'admin.cinema-movie' })
      } else {
        router.push('/pixely-movies')
      }
    }
  } catch (err: any) {
    errorMessage.value = err?.message || 'Identifiants invalides.'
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
    :title="$t('cinema-movie.ui.title.sign_in_to_pixely_movies', 'Connexion à Pixely Movies')"
    :subtitle="$t('cinema-movie.ui.msg.sign_in_to_access_your_cinema', 'Connectez-vous pour retrouver votre espace cinéma.')"
    brand-logo="/brand/extensions/movies/logo-dark.svg"
    mobile-logo="/brand/extensions/movies/logo-light.svg"
    logo-alt="Pixely Movies"
    brand-eyebrow="PIXELY MOVIES"
    brand-heading="Le prochain grand film est ici."
    brand-description="Explorez les films, découvrez de nouveaux univers et trouvez votre prochaine séance."
    brand-footer="Le cinéma, à portée de découverte."
    form-eyebrow="VOTRE ESPACE CINÉMA"
    home-href="/pixely-movies"
    :home-label="$t('cinema-movie.ui.msg.back_to_pixely_movies', 'Retour à Pixely Movies')"
    :accent-color="extensionAccents.light.movies.accent"
    :accent-glow-color="extensionAccents.dark.movies.accent"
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
          :label="$t('cinema-movie.ui.object.form.email_address', 'Adresse email')"
          type="email"
          autocomplete="email"
          variant="outlined"
          prepend-inner-icon="mdi-email-outline"
          required
          class="mb-3"
        />
        <v-text-field
          v-model="password"
          :label="$t('cinema-movie.ui.object.form.password', 'Mot de passe')"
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
            :label="$t('cinema-movie.ui.object.form.remember_me', 'Se souvenir de moi')"
            hide-details
            density="compact"
          />
          <router-link
            to="/forgot-password"
            class="text-body-2 text-decoration-none"
            :style="{ color: extensionAccents.light.movies.primary }"
          >
            {{ $t('cinema-movie.ui.action.forgot_password', 'Mot de passe oublié ?') }}
          </router-link>
        </div>
      </template>

      <template v-else>
        <v-alert
          type="info"
          density="compact"
          class="mb-4"
        >
          {{ $t('cinema-movie.ui.msg.please_enter_your_2fa_totp_code', 'Veuillez entrer votre code 2FA / TOTP.') }}
        </v-alert>
        <v-text-field
          v-model="twoFactorCode"
          :label="$t('cinema-movie.ui.object.form.2fa_code_6_digits', 'Code 2FA (6 chiffres)')"
          prepend-inner-icon="mdi-shield-check-outline"
          variant="outlined"
          maxlength="6"
          required
          class="mb-4"
        />
      </template>

      <v-btn
        variant="flat"
        :style="{ backgroundColor: extensionAccents.light.movies.primary }"
        block
        size="large"
        type="submit"
        :loading="loading"
        class="font-weight-bold mb-4 text-white"
      >
        <span class="text-white font-weight-bold">{{ twoFactorRequired ? 'Vérifier 2FA' : 'Se connecter' }}</span>
      </v-btn>
    </v-form>

    <div
      v-if="!twoFactorRequired"
      class="mt-4"
    >
      <div class="auth-oauth-divider text-center text-caption text-medium-emphasis mb-3">
        {{ $t('cinema-movie.ui.msg.or_continue_with', 'Ou continuer avec') }}
      </div>
      <div class="auth-oauth-icons">
        <v-btn
          variant="outlined"
          icon
          class="auth-oauth-icon"
          :aria-label="$t('cinema-movie.ui.msg.continue_with_google', 'Continuer avec Google')"
          title="Google"
          @click="handleOAuth('google')"
        >
          <v-icon icon="mdi-google" />
        </v-btn>
        <v-btn
          variant="outlined"
          icon
          class="auth-oauth-icon"
          :aria-label="$t('cinema-movie.ui.msg.continue_with_github', 'Continuer avec GitHub')"
          title="GitHub"
          @click="handleOAuth('github')"
        >
          <v-icon icon="mdi-github" />
        </v-btn>
      </div>
    </div>

    <div class="text-center mt-6">
      <span class="text-body-2 text-medium-emphasis">{{ $t('cinema-movie.ui.msg.no_account', 'Pas de compte ?') }} </span>
      <router-link
        to="/pixely-movies/register"
        class="font-weight-bold text-decoration-none"
        :style="{ color: extensionAccents.light.movies.primary }"
      >
        {{ $t('cinema-movie.ui.action.sign_up', 'S\'inscrire') }}
      </router-link>
    </div>
  </AuthCard>
</template>
