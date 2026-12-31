<script setup lang="ts">
/**
 * Music Extension Registration View.
 */
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import AuthCard from '@core/auth/components/AuthCard.vue'
import { extensionAccents } from '@design-system/tokens/design-tokens'
import { translate } from '@shared/plugins/i18n'
import { registrationErrorMessage, type RegistrationErrorBody } from '../utils/registrationError'

const router = useRouter()
const name = ref('')
const email = ref('')
const password = ref('')
const passwordConfirmation = ref('')
const loading = ref(false)
const errorMessage = ref('')

async function handleRegister(): Promise<void> {
  if (password.value !== passwordConfirmation.value) {
    errorMessage.value = translate('music.ui.msg.passwords_do_not_match', 'Les mots de passe ne correspondent pas.')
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
      const body = (await res.json().catch(() => null)) as RegistrationErrorBody | null
      errorMessage.value = registrationErrorMessage(res.status, body, {
        generic: translate('music.ui.msg.registration_failed', 'Erreur lors de l\'inscription. Réessayez dans un instant.'),
        tooManyAttempts: translate('music.ui.msg.registration_too_many', 'Trop de tentatives. Réessayez dans une minute.'),
      })
      return
    }
    router.push({ name: 'music.login' })
  } catch {
    errorMessage.value = translate('music.ui.msg.registration_failed', 'Erreur lors de l\'inscription. Réessayez dans un instant.')
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <AuthCard
    :title="$t('music.ui.title.create_a_pixely_music_account', 'Créer un compte Pixely Music')"
    :subtitle="$t('music.ui.msg.join_your_music_space_and_find', 'Rejoignez votre espace musique et retrouvez vos découvertes.')"
    brand-logo="/brand/extensions/music/logo-dark.svg"
    mobile-logo="/brand/extensions/music/logo-light.svg"
    logo-alt="Pixely Music"
    brand-eyebrow="PIXELY MUSIC"
    brand-heading="Écoutez. Découvrez. Vibrez."
    brand-description="Rejoignez une communauté de passionnés et gardez vos découvertes musicales à portée de main."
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

    <v-form @submit.prevent="handleRegister">
      <v-text-field
        v-model="name"
        variant="outlined"
        :label="$t('music.ui.object.form.full_name_artist', 'Nom complet / Artiste')"
        prepend-inner-icon="mdi-account-outline"
        required
        class="mb-3"
      />
      <v-text-field
        v-model="email"
        :label="$t('music.ui.object.form.email_address', 'Adresse email')"
        type="email"
        variant="outlined"
        prepend-inner-icon="mdi-email-outline"
        required
        class="mb-3"
      />
      <v-text-field
        v-model="password"
        :label="$t('music.ui.object.form.password', 'Mot de passe')"
        type="password"
        variant="outlined"
        prepend-inner-icon="mdi-lock-outline"
        required
        class="mb-3"
      />
      <v-text-field
        v-model="passwordConfirmation"
        :label="$t('music.ui.object.form.confirm_password', 'Confirmer le mot de passe')"
        type="password"
        variant="outlined"
        prepend-inner-icon="mdi-lock-check-outline"
        required
        class="mb-6"
      />

      <v-btn
        variant="flat"
        :style="{ backgroundColor: extensionAccents.light.music.primary, color: '#ffffff !important' }"
        block
        size="large"
        type="submit"
        :loading="loading"
        class="font-weight-bold mb-4 text-white"
      >
        {{ $t('music.ui.action.sign_up', 'S\'inscrire') }}
      </v-btn>
    </v-form>

    <div class="text-center mt-6">
      <span class="text-body-2 text-medium-emphasis">{{ $t('music.ui.msg.already_have_an_account', 'Déjà un compte ?') }} </span>
      <router-link
        to="/pixely-music/login"
        class="font-weight-bold text-decoration-none"
        :style="{ color: extensionAccents.light.music.primary }"
      >
        {{ $t('music.ui.action.sign_in', 'Se connecter') }}
      </router-link>
    </div>
  </AuthCard>
</template>
