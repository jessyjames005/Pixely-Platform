import { computed } from 'vue'
import { useTheme } from 'vuetify'

export interface PublicThemeContext {
  isDark: ReturnType<typeof computed<boolean>>
  toggle(): void
}

export function usePublicTheme(): PublicThemeContext {
  const theme = useTheme()
  const isDark = computed(() => theme.global.name.value === 'pixelyDark')

  function toggle(): void {
    theme.global.name.value = isDark.value ? 'pixelyLight' : 'pixelyDark'
  }

  return {
    isDark,
    toggle,
  }
}
