import { describe, expect, it, vi } from 'vitest'
import { ref } from 'vue'
import { usePublicTheme } from './usePublicTheme'

vi.mock('vuetify', () => ({
  useTheme: () => ({
    global: {
      name: ref('pixelyLight'),
    },
  }),
}))

describe('usePublicTheme', () => {
  it('toggles theme between light and dark', () => {
    const theme = usePublicTheme()
    expect(theme.isDark.value).toBe(false)

    theme.toggle()
    expect(theme.isDark.value).toBe(true)

    theme.toggle()
    expect(theme.isDark.value).toBe(false)
  })
})
