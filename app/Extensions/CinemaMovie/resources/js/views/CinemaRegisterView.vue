<script setup lang="ts">
/**
 * CinemaMovie Extension Registration View.
 */
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import AuthCard from '@core/auth/components/AuthCard.vue'
import { extensionAccents } from '@design-system/tokens/design-tokens'
import { translate } from '@shared/plugins/i18n'

const router = useRouter()
const name = ref('')
const email = ref('')
const password = ref('')
const passwordConfirmation = ref('')
const loading = ref(false)
const errorMessage = ref('')

async function handleRegister(): Promise<void> {
  if (password.value !== passwordConfirmation.value) {
    errorMessage.value = translate('cinema-movie.ui.msg.passwords_do_not_match', 'Les mots de passe ne correspondent pas.')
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
  <AuthCard
    :title="$t('cinema-movie.ui.title.create_a_pixely_movies_account', 'Créer un compte Pixely Movies')"
    :subtitle="$t('cinema-movie.ui.msg.join_your_cinema_space_and_plan', 'Rejoignez votre espace cinéma et préparez vos prochaines séances.')"
    brand-logo="/brand/extensions/movies/logo-dark.svg"
    mobile-logo="/brand/extensions/movies/logo-light.svg"
    logo-alt="Pixely Movies"
    brand-eyebrow="PIXELY MOVIES"
    brand-heading="Le prochain grand film est ici."
    brand-description="Créez votre compte pour retrouver vos films, vos découvertes et vos prochaines séances."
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

    <v-form @submit.prevent="handleRegister">
      <v-text-field
        v-model="name"
        variant="outlined"
        :label="$t('cinema-movie.ui.object.form.full_name', 'Nom complet')"
        prepend-inner-icon="mdi-account-outline"
        required
        class="mb-3"
      />
      <v-text-field
        v-model="email"
        :label="$t('cinema-movie.ui.object.form.email_address', 'Adresse email')"
        type="email"
        variant="outlined"
        prepend-inner-icon="mdi-email-outline"
        required
        class="mb-3"
      />
      <v-text-field
        v-model="password"
        :label="$t('cinema-movie.ui.object.form.password', 'Mot de passe')"
        type="password"
        variant="outlined"
        prepend-inner-icon="mdi-lock-outline"
        required
        class="mb-3"
      />
      <v-text-field
        v-model="passwordConfirmation"
        :label="$t('cinema-movie.ui.object.form.confirm_password', 'Confirmer le mot de passe')"
        type="password"
        variant="outlined"
        prepend-inner-icon="mdi-lock-check-outline"
        required
        class="mb-6"
      />

      <v-btn
        variant="flat"
        :style="{ backgroundColor: extensionAccents.light.movies.primary, color: '#ffffff !important' }"
        block
        size="large"
        type="submit"
        :loading="loading"
        class="font-weight-bold mb-4 text-white"
      >
        {{ $t('cinema-movie.ui.action.sign_up', 'S\'inscrire') }}
      </v-btn>
    </v-form>

    <div class="text-center mt-6">
      <span class="text-body-2 text-medium-emphasis">{{ $t('cinema-movie.ui.msg.already_have_an_account', 'Déjà un compte ?') }} </span>
      <router-link
        to="/pixely-movies/login"
        class="font-weight-bold text-decoration-none"
        :style="{ color: extensionAccents.light.movies.primary }"
      >
        {{ $t('cinema-movie.ui.action.sign_in_2', 'Se connecter') }}
      </router-link>
    </div>
  </AuthCard>
</template>
