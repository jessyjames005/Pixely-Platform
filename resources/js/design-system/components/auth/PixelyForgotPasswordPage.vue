<script setup lang="ts">
import { ref } from 'vue'

const props = withDefaults(
  defineProps<{
    email?: string
  }>(),
  {
    email: '',
  },
)

const emit = defineEmits<{
  (e: 'submit', email: string): void
  (e: 'back'): void
}>()

const modelEmail = ref(props.email)

function resetPassword(): void {
  emit('submit', modelEmail.value)
}
</script>

<template>
  <div class="auth-layout d-flex align-center justify-center min-vh-100 bg-background">
    <v-card
      class="w-100 max-w-480 p-8"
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
          {{ $t('core.ui_design.title.forgot_password', 'Forgot Password') }}
        </h1>
        <p class="text-body-2 text-medium-emphasis mb-0">
          {{ $t('core.ui_design.msg.enter_your_email_and_we_ll', 'Enter your email and we\'ll send you instructions to reset your password.') }}
        </p>
      </div>

      <v-text-field
        v-model="modelEmail"
        :label="$t('core.ui_design.object.form.email', 'Email')"
        prepend-inner-icon="mdi-email-outline"
        :rules="[(v: string) => !!v || 'Email is required', (v: string) => /.+@.+\..+/.test(v) || 'Invalid email']"
        class="mb-8"
      />

      <div class="d-flex justify-center mb-4">
        <v-btn
          color="primary"
          variant="flat"
          block
          @click="resetPassword"
        >
          {{ $t?.('core.common.action.send_email', 'Send Email') }}
        </v-btn>
      </div>

      <div class="text-center mt-8 border-t border-opacity-10 border-gray-light pt-6">
        <a
          href="#"
          class="text-primary font-weight-medium text-decoration-underline"
          @click.prevent="emit('back')"
        >
          {{ $t?.('auth.back_to_login', 'Back to login') }}
        </a>
      </div>
    </v-card>
  </div>
</template>