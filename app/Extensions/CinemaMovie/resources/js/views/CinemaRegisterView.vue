<script setup lang="ts">
/**
 * CinemaMovie Extension Registration View.
 */
import { ref } from 'vue'
import { useRouter } from 'vue-router'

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
    const res = await fetch('/api/v1/public/cinema-movie/auth/register', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({ name: name.value, email: email.value, password: password.value }),
    })
    if (!res.ok) {
      const data = await res.json()
      throw new Error(data.message || 'Erreur lors de l\'inscription.')
    }
    router.push({ name: 'cinema.login' })
  } catch (err: any) {
    errorMessage.value = err?.message || 'Erreur lors de l\'inscription.'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="cinema-auth-container d-flex align-center justify-center min-vh-100 bg-grey-lighten-4">
    <v-card
      class="w-100 pa-8"
      max-width="480"
      elevation="2"
      rounded="xl"
    >
      <div class="text-center mb-6">
        <div
          class="cinema-brand-mark mx-auto mb-3"
          style="width: 48px; height: 48px; font-size: 1.25rem;"
        >
          🎬
        </div>
        <h1 class="text-h5 font-weight-bold">
          Pixely Cinema - Inscription
        </h1>
        <p class="text-body-2 text-medium-emphasis">
          Créez votre compte dédié au cinéma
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
          label="Nom complet"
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
          color="#5b5bf5"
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
          to="/cinema-movie/login"
          class="text-primary font-weight-bold text-decoration-none"
        >
          Se connecter
        </router-link>
      </div>
    </v-card>
  </div>
</template>

<style scoped>
.cinema-auth-container {
  min-height: 100dvh;
  background: #f9fafb;
}
.cinema-brand-mark {
  border-radius: 12px;
  background: #5b5bf5;
  color: #ffffff;
  display: grid;
  place-items: center;
}
</style>
