<script setup lang="ts">
import { ref } from 'vue'

const props = withDefaults(
  defineProps<{
    password?: string
    confirmPassword?: string
  }>(),
  {
    password: '',
    confirmPassword: '',
  },
)

const emit = defineEmits<{
  (e: 'submit', payload: { password: string; confirmPassword: string }): void
  (e: 'back'): void
}>()

const modelPassword = ref(props.password)
const modelConfirmPassword = ref(props.confirmPassword)
const showPassword = ref(false)
const showConfirmPassword = ref(false)

function resetPassword(): void {
  emit('submit', {
    password: modelPassword.value,
    confirmPassword: modelConfirmPassword.value,
  })
}
</script>

<template>
  <div class="auth-layout d-flex align-center justify-center min-vh-100 bg-background">
    <v-card
      class="w-100 max-w-400 p-8"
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
          {{ $t('core.ui_design.title.reset_password', 'Reset Password') }}
        </h1>
        <p class="text-body-2 text-medium-emphasis mb-0">
          {{ $t('core.ui_design.msg.enter_your_email_and_we_ll_2', 'Enter your email and we\'ll send you instructions to reset your password') }}
        </p>
      </div>

      <v-text-field
        v-model="modelPassword"
        :label="$t('core.ui_design.object.form.new_password', 'New Password')"
        prepend-inner-icon="mdi-lock-outline"
        :append-inner-icon="showPassword ? 'mdi-eye-outline' : 'mdi-eye-off-outline'"
        :type="showPassword ? 'text' : 'password'"
        :rules="[(v: string) => !!v || 'Password is required', (v: string) => (v?.length ?? 0) >= 6 || 'Minimum 6 characters']"
        class="mb-6"
        @click:append-inner="showPassword = !showPassword"
      />
      <v-text-field
        v-model="modelConfirmPassword"
        :label="$t('core.ui_design.object.form.confirm_password', 'Confirm Password')"
        prepend-inner-icon="mdi-lock-outline"
        :append-inner-icon="showConfirmPassword ? 'mdi-eye-outline' : 'mdi-eye-off-outline'"
        :type="showConfirmPassword ? 'text' : 'password'"
        :rules="[(v: string) => !!v || 'Please confirm your password', (v: string) => v === modelPassword || 'Passwords do not match']"
        class="mb-8"
        @click:append-inner="showConfirmPassword = !showConfirmPassword"
      />

      <div class="d-flex justify-center mb-4">
        <v-btn
          color="primary"
          variant="flat"
          block
          @click="resetPassword"
        >
          {{ $t?.('core.common.action.set_new_password', 'Set New Password') }}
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