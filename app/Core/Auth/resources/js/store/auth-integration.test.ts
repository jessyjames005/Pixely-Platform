import { describe, it, expect, vi, beforeEach } from 'vitest'
import { setActivePinia, createPinia } from 'pinia'
import { useAuthStore } from './auth.store'
import { apiClient, fetchCsrfCookie } from '@shared/services/apiClient'

vi.mock('@shared/services/apiClient', () => ({
  apiClient: {
    get: vi.fn(),
    getResource: vi.fn(),
    post: vi.fn(),
  },
  fetchCsrfCookie: vi.fn().mockResolvedValue(undefined),
}))

describe('Auth Store & Integration Logic', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.mocked(apiClient.post).mockReset()
    vi.mocked(fetchCsrfCookie).mockClear()
  })

  it('verifies login success stores user and handles 2FA flag', async () => {
    const store = useAuthStore()
    vi.mocked(apiClient.post).mockResolvedValueOnce({
      meta: { two_factor_required: true },
    })

    const res = await store.login('test@example.com', 'secret')
    expect(res.twoFactorRequired).toBe(true)
  })

  it('verifies completeTwoFactorChallenge works with code', async () => {
    const store = useAuthStore()
    vi.mocked(apiClient.post).mockResolvedValueOnce({
      data: {
        type: 'users',
        id: '1',
        attributes: {
          name: 'Test User',
          email: 'test@example.com',
          permissions: ['system.admin.access'],
          roles: [],
          two_factor_enabled: true,
        },
      },
    })

    await store.completeTwoFactorChallenge({ code: '654321' })
    expect(store.user?.name).toBe('Test User')
    expect(store.can('system.admin.access')).toBe(true)
  })
})
