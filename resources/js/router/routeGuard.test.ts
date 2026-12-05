import { createMemoryHistory, createRouter, type RouteRecordRaw } from 'vue-router'
import { defineComponent } from 'vue'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createRouteGuard } from './routeGuard'

const authState = vi.hoisted(() => ({
  initialized: true,
  user: null as { id: string } | null,
  permissions: new Set<string>(),
}))

vi.mock('@core/auth/store/auth.store', () => ({
  useAuthStore: () => ({
    get initialized() {
      return authState.initialized
    },
    get user() {
      return authState.user
    },
    can: (permission: string) => authState.permissions.has(permission),
  }),
}))

vi.mock('@core/extensions/store/extensions.store', () => ({
  useExtensionsStore: () => ({
    fetchNavigation: vi.fn(async () => undefined),
    navigationLoaded: true,
    navigation: [],
  }),
}))

const EmptyView = defineComponent({ render: () => null })
const router = createRouter({
  history: createMemoryHistory(),
  routes: [
    { path: '/login', name: 'login', component: EmptyView },
    {
      path: '/admin',
      name: 'admin.layout',
      component: EmptyView,
      meta: { requiresAuth: true, requiresPermission: 'system.admin.access', surface: 'admin' },
      children: [
        { path: '', name: 'admin.dashboard', component: EmptyView },
        {
          path: 'users',
          name: 'admin.users',
          component: EmptyView,
          meta: { requiresPermission: 'users.view' },
        },
      ],
    },
    {
      path: '/account',
      component: EmptyView,
      meta: { requiresAuth: true, surface: 'user' },
      children: [{ path: '', name: 'account.dashboard', component: EmptyView }],
    },
  ] satisfies RouteRecordRaw[],
})
const guard = createRouteGuard(router)

describe('router authorization redirects', () => {
  // Invoke redirects without navigating, so the former redirect cycle stays bounded.
  beforeEach(() => {
    authState.initialized = true
    authState.user = null
    authState.permissions.clear()
  })

  it('sends an authenticated user without admin access to the account dashboard', async () => {
    authState.user = { id: 'user-1' }

    expect(await guard(router.resolve('/admin'))).toEqual({ name: 'account.dashboard' })
  })

  it('keeps unauthenticated admin visits on the login page', async () => {
    expect(await guard(router.resolve('/admin'))).toEqual({ name: 'login' })
  })

  it('sends an authenticated non-admin visiting login to the account dashboard', async () => {
    authState.user = { id: 'user-1' }

    expect(await guard(router.resolve('/login'))).toEqual({ name: 'account.dashboard' })
  })

  it('sends an admin-authorized user visiting login to the admin dashboard', async () => {
    authState.user = { id: 'admin-1' }
    authState.permissions.add('system.admin.access')

    expect(await guard(router.resolve('/login'))).toEqual({ name: 'admin.dashboard' })
  })

  it('returns an admin-authorized user without route permission to the admin dashboard', async () => {
    authState.user = { id: 'admin-1' }
    authState.permissions.add('system.admin.access')

    expect(await guard(router.resolve('/admin/users'))).toEqual({ name: 'admin.dashboard' })
  })
})
