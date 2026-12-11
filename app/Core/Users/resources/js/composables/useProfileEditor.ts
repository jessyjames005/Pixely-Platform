import { computed, ref, watch, type Ref } from 'vue'
import type { Profile } from '../models/User'

/**
 * Owns the editable draft for the self-service profile screen so the view can
 * focus on layout while the API store remains the source of persisted values.
 */
export function useProfileEditor(profile: Readonly<Ref<Profile | null>>) {
  const formName = ref('')
  const formBio = ref('')
  const formTimezone = ref('UTC')
  const avatarFile = ref<File | File[] | null>(null)

  watch(profile, (currentProfile) => {
    if (!currentProfile) return

    formName.value = currentProfile.name
    formBio.value = currentProfile.bio ?? ''
    formTimezone.value = currentProfile.timezone
  }, { immediate: true })

  const selectedAvatar = computed(() => {
    const selection = avatarFile.value
    return Array.isArray(selection) ? selection[0] : selection
  })

  const initials = computed(() => {
    const name = formName.value.trim() || profile.value?.name || ''
    const letters = name.split(/\s+/).filter(Boolean).slice(0, 2)

    return letters.map((letter) => letter.charAt(0).toUpperCase()).join('') || 'P'
  })

  function resetAvatarSelection(): void {
    avatarFile.value = null
  }

  return {
    avatarFile,
    formBio,
    formName,
    formTimezone,
    initials,
    resetAvatarSelection,
    selectedAvatar,
  }
}
