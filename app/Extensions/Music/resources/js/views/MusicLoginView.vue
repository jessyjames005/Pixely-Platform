<script setup lang="ts">
/**
 * Music Extension Login View with OAuth and Two-Factor Authentication (2FA) support.
 */
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@core/auth/store/auth.store'
import { translate as t } from '@shared/plugins/i18n'
import PixelySymbol from '@design-system/components/PixelySymbol.vue'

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
      // Complete 2FA challenge via core auth store / endpoint
      await authStore.submitTwoFactorChallenge(twoFactorCode.value)
      router.push({ name: 'admin.music' })
      return
    }

    const res = await authStore.login({
      email: email.value,
      password: password.value,
      remember: remember.value,
    })

    if ((res as any)?.two_factor_required) {
      twoFactorRequired.value = true
    } else {
      router.push({ name: 'admin.music' })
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
  <div class="music-auth-container d-flex align-center justify-center min-vh-100 bg-grey-lighten-4">
    <v-card
      class="w-100 pa-8"
      max-width="480"
      elevation="2"
      rounded="xl"
    >
      <div class="text-center mb-6">
        <div
          class="zm-brand-mark mx-auto mb-3 d-flex align-center justify-center"
          style="width: 48px; height: 48px; background: #7029E8; border-radius: 12px;"
        >
          <PixelySymbol
            variant="white"
            size="26"
            alt="Pixely P"
          />
        </div>
        <h1 class="text-h5 font-weight-bold">
          Pixely Music - Connexion
        </h1>
        <p class="text-body-2 text-medium-emphasis">
          Connectez-vous à votre espace musique
        </p>
      </div>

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
            prepend-inner-icon="mdi-email-outline"
            required
            class="mb-3"
          />
          <v-text-field
            v-model="password"
            label="Mot de passe"
            type="password"
            prepend-inner-icon="mdi-lock-outline"
            required
            class="mb-3"
          />
          <div class="d-flex align-center justify-space-between mb-4">
            <v-checkbox
              v-model="remember"
              label="Se souvenir de moi"
              hide-details
              density="compact"
            />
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
            maxlength="6"
            required
            class="mb-4"
          />
        </template>

        <v-btn
          color="#7029E8"
          block
          size="large"
          type="submit"
          :loading="loading"
          class="font-weight-bold mb-4 text-white"
        >
          {{ twoFactorRequired ? 'Vérifier le code 2FA' : 'Se connecter' }}
        </v-btn>
      </v-form>

      <div
        v-if="!twoFactorRequired"
        class="auth-oauth-section mt-4"
      >
        <div class="text-center text-caption text-medium-emphasis mb-3">
          Ou se connecter avec OAuth
        </div>
        <div class="d-flex ga-3">
          <v-btn
            variant="outlined"
            block
            prepend-icon="mdi-google"
            @click="handleOAuth('google')"
          >
            Google
          </v-btn>
          <v-btn
            variant="outlined"
            block
            prepend-icon="mdi-github"
            @click="handleOAuth('github')"
          >
            GitHub
          </v-btn>
        </div>
      </div>

      <div class="text-center mt-6">
        <span class="text-body-2 text-medium-emphasis">Pas encore de compte ? </span>
        <router-link
          to="/music/register"
          class="font-weight-bold text-decoration-none"
          style="color: #7029E8;"
        >
          S'inscrire
        </router-link>
      </div>
    </v-card>
  </div>
</template>

<style scoped>
.music-auth-container {
  min-height: 100dvh;
  background: #f9fafb;
}
.zm-brand-mark {
  border-radius: 12px;
  background: #7029E8;
  color: #ffffff;
  display: grid;
  place-items: center;
  font-weight: 900;
}
</style>
