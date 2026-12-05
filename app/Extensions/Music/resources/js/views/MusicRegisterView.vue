<script setup lang="ts">
/**
 * Music Extension Registration View.
 */
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useApi } from '@shared/composables/useApi'
import PixelySymbol from '@design-system/components/PixelySymbol.vue'

const router = useRouter()
const name = ref('')
const email = ref('')
const password = ref('')
const passwordConfirmation = ref('')
const loading = ref(false)
const errorMessage = ref('')

async function handleRegister(): Promise<void> {
  if (password.value !== passwordConfirmation.value) {
    errorMessage.value = 'Les mots de passe ne correspondent pas.'
    return
  }
  loading.value = true
  errorMessage.value = ''
  try {
    const res = await fetch('/api/v1/public/music/auth/register', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({ name: name.value, email: email.value, password: password.value }),
    })
    if (!res.ok) {
      const data = await res.json()
      throw new Error(data.message || 'Erreur lors de l\'inscription.')
    }
    router.push({ name: 'music.login' })
  } catch (err: any) {
    errorMessage.value = err?.message || 'Erreur lors de l\'inscription.'
  } finally {
    loading.value = false
  }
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
          Pixely Music - Inscription
        </h1>
        <p class="text-body-2 text-medium-emphasis">
          Créez votre compte dédié à l'extension Musique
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

      <v-form @submit.prevent="handleRegister">
        <v-text-field
          v-model="name"
          label="Nom complet / Artiste"
          prepend-inner-icon="mdi-account-outline"
          required
          class="mb-3"
        />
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
        <v-text-field
          v-model="passwordConfirmation"
          label="Confirmer le mot de passe"
          type="password"
          prepend-inner-icon="mdi-lock-check-outline"
          required
          class="mb-6"
        />

        <v-btn
          color="#7029E8"
          block
          size="large"
          type="submit"
          :loading="loading"
          class="font-weight-bold mb-4 text-white"
        >
          S'inscrire
        </v-btn>
      </v-form>

      <div class="text-center mt-6">
        <span class="text-body-2 text-medium-emphasis">Déjà un compte ? </span>
        <router-link
          to="/music/login"
          class="font-weight-bold text-decoration-none"
          style="color: #7029E8;"
        >
          Se connecter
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
