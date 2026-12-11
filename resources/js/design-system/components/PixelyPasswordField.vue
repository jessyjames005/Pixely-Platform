<script setup lang="ts">
import { ref } from 'vue'

withDefaults(
  defineProps<{
    label?: string
    modelValue?: string | null
    errorMessages?: string | string[]
    autocomplete?: string
  }>(),
  {
    label: 'Password',
    modelValue: '',
    autocomplete: 'current-password',
  },
)

defineEmits<{
  'update:modelValue': [value: string]
}>()

const showPassword = ref(false)
</script>

<template>
  <v-text-field
    :model-value="modelValue ?? ''"
    :label="label"
    :autocomplete="autocomplete"
    :error-messages="errorMessages"
    :type="showPassword ? 'text' : 'password'"
    variant="outlined"
    color="primary"
    density="comfortable"
    :append-inner-icon="showPassword ? 'mdi-eye-outline' : 'mdi-eye-off-outline'"
    @click:append-inner="showPassword = !showPassword"
    @update:model-value="$emit('update:modelValue', $event)"
  />
</template>
