<script setup lang="ts">
/**
 * Media Converter Extension Registration View.
 */
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import AuthCard from '@core/auth/components/AuthCard.vue'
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
    errorMessage.value = translate('media-converter.ui.msg.passwords_do_not_match', 'Les mots de passe ne correspondent pas.')
    return
  }
  loading.value = true
  errorMessage.value = ''
  try {
    const res = await fetch('/api/v1/auth/register', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({ name: name.value, email: email.value, password: password.value, password_confirmation: passwordConfirmation.value }),
    })
    if (!res.ok) {
      const data = await res.json()
      throw new Error(data.message || 'Erreur lors de l\'inscription.')
    }
    router.push({ name: 'converter.login' })
  } catch (err: any) {
    errorMessage.value = err?.message || 'Erreur lors de l\'inscription.'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <AuthCard
    :title="$t('media-converter.ui.title.create_a_pixely_converter_account', 'Créer un compte Pixely Converter')"
    :subtitle="$t('media-converter.ui.msg.join_your_media_conversion_space', 'Rejoignez votre espace de conversion multimédia.')"
    logo-alt="Pixely Converter"
    brand-eyebrow="PIXELY MEDIA CONVERTER"
    brand-heading="Rapide, sécurisé et sans publicité."
    brand-description="Rejoignez-nous pour gérer vos conversions, retrouver votre historique et télécharger vos médias en illimité."
    brand-footer="La conversion multimédia, à portée de clic."
    form-eyebrow="VOTRE ESPACE CONVERSION"
    home-href="/pixely-converter"
    :home-label="$t('media-converter.ui.msg.back_to_pixely_converter', 'Retour à Pixely Converter')"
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

    <v-form @submit.prevent="handleRegister">
      <v-text-field
        v-model="name"
        variant="outlined"
        :label="$t('media-converter.ui.object.form.full_name', 'Nom complet')"
        prepend-inner-icon="mdi-account-outline"
        required
        class="mb-3"
      />
      <v-text-field
        v-model="email"
        :label="$t('media-converter.ui.object.form.email_address', 'Adresse email')"
        type="email"
        variant="outlined"
        prepend-inner-icon="mdi-email-outline"
        required
        class="mb-3"
      />
      <v-text-field
        v-model="password"
        :label="$t('media-converter.ui.object.form.password', 'Mot de passe')"
        type="password"
        variant="outlined"
        prepend-inner-icon="mdi-lock-outline"
        required
        class="mb-3"
      />
      <v-text-field
        v-model="passwordConfirmation"
        :label="$t('media-converter.ui.object.form.confirm_password', 'Confirmer le mot de passe')"
        type="password"
        variant="outlined"
        prepend-inner-icon="mdi-lock-check-outline"
        required
        class="mb-6"
      />

      <v-btn
        variant="flat"
        :style="{ backgroundColor: '#e11d48', color: '#ffffff !important' }"
        block
        size="large"
        type="submit"
        :loading="loading"
        class="font-weight-bold mb-4 text-white"
      >
        {{ $t('media-converter.ui.action.sign_up', 'S\'inscrire') }}
      </v-btn>
    </v-form>

    <div class="text-center mt-6">
      <span class="text-body-2 text-medium-emphasis">{{ $t('media-converter.ui.msg.already_have_an_account', 'Déjà un compte ?') }} </span>
      <router-link
        to="/pixely-converter/login"
        class="font-weight-bold text-decoration-none"
        :style="{ color: '#e11d48' }"
      >
        {{ $t('media-converter.ui.action.sign_in', 'Se connecter') }}
      </router-link>
    </div>
  </AuthCard>
</template>
