<script setup lang="ts">
import { ref } from 'vue'
import { translate as t } from '@shared/plugins/i18n'

const props = withDefaults(
  defineProps<{
    title?: string
    subtitle?: string
    email?: string
    password?: string
  }>(),
  {
    title: 'Login',
    subtitle: 'Please sign-in to your account and start the adventure',
    email: 'johndoe@email.com',
    password: '',
  },
)

const emit = defineEmits<{
  (e: 'login', payload: { email: string; password: string; rememberMe: boolean }): void
  (e: 'forgot-password'): void
  (e: 'register'): void
}>()

const showPassword = ref(false)
const rememberMe = ref(false)

const modelEmail = ref(props.email)
const modelPassword = ref(props.password)

function handleLogin(): void {
  emit('login', {
    email: modelEmail.value,
    password: modelPassword.value,
    rememberMe: rememberMe.value,
  })
}
</script>

<template>
  <div class="auth-layout d-flex align-center justify-center min-vh-100 bg-background">
    <v-card
      class="w-100 max-w-560 p-8"
      :style="{ borderRadius: '24px', backgroundColor: 'rgb(var(--v-theme-surface))' }"
      elevation="0"
      border
    >
      <div class="text-center mb-8">
        <div
          class="auth-logo d-flex align-center justify-center mb-6"
          :style="{
            width: '48px',
            height: '48px',
            borderRadius: '12px',
            backgroundColor: 'rgb(var(--v-theme-primary-light))',
            marginInline: 'auto',
          }"
        >
          <v-icon
            icon="mdi-letter-m"
            size="28"
            color="primary"
          />
        </div>
        <h1 class="text-h5 font-weight-bold mb-2">
          {{ title }}
        </h1>
        <p class="text-body-2 text-medium-emphasis mb-0">
          {{ subtitle }}
        </p>
      </div>

      <v-text-field
        v-model="modelEmail"
        :label="$t('core.ui_design.object.form.email', 'Email')"
        prepend-inner-icon="mdi-email-outline"
        :rules="[(v: string) => !!v || 'Email is required', (v: string) => /.+@.+\..+/.test(v) || 'Invalid email']"
        class="mb-4"
      />
      <div class="d-flex align-center mb-6">
        <v-checkbox
          v-model="rememberMe"
          :label="$t('core.ui_design.object.form.remember_me', 'Remember me')"
          class="mr-auto"
          hide-details
        />
        <a
          href="#"
          class="text-body-2 text-decoration-underline text-primary"
          @click.prevent="emit('forgot-password')"
        >{{ t('core.common.action.forgot_password', 'Mot de passe oublié ?') }}</a>
      </div>
      <v-text-field
        v-model="modelPassword"
        :label="t('core.common.object.password.label', 'Mot de passe')"
        :type="showPassword ? 'text' : 'password'"
        prepend-inner-icon="mdi-lock-outline"
        :append-inner-icon="showPassword ? 'mdi-eye-outline' : 'mdi-eye-off-outline'"
        :rules="[(v: string) => !!v || 'Password is required', (v: string) => (v?.length ?? 0) >= 6 || 'Minimum 6 characters']"
        class="mb-8"
        @click:append-inner="showPassword = !showPassword"
      />
      <div class="d-flex justify-space-between align-center mb-4">
        <v-btn
          color="primary"
          variant="flat"
          block
          prepend-icon="mdi-login"
          @click="handleLogin"
        >
          {{ t('core.common.action.login', 'Connexion') }}
        </v-btn>
      </div>
      <div class="text-center mt-6">
        <span class="text-body-2 text-medium-emphasis mr-2">
          {{ t('core.auth.msg.new_here', 'Nouveau sur la plateforme ?') }}
        </span>
        <a
          href="#"
          class="text-primary font-weight-medium text-decoration-underline"
          @click.prevent="emit('register')"
        >
          {{ t('core.auth.action.create_account', 'Créer un compte') }}
        </a>
      </div>
      <div class="d-flex align-center justify-center mt-8 border-t border-opacity-10 border-gray-light pt-6">
        <v-icon
          icon="mdi-facebook"
          size="18"
          color="#3B5998"
          class="mr-4"
        />
        <v-icon
          icon="mdi-twitter"
          size="18"
          color="#1DA1F2"
          class="mr-4"
        />
        <v-icon
          icon="mdi-google"
          size="18"
          color="#DB4437"
        />
      </div>
    </v-card>
  </div>
</template>