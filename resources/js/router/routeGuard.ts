import type { RouteLocationNormalized, Router } from 'vue-router'
import { useAuthStore } from '@core/auth/store/auth.store'
import { useExtensionsStore } from '@core/extensions/store/extensions.store'
import { useNotify } from '@shared/composables/useNotify'
import { translate as t } from '@shared/plugins/i18n'
import { isAdminPath } from '@shared/navigation/navigationShell'
import type { NavItem } from '@shared/navigation/types'
import { syncExtensionRoutes } from './extensionRouteRegistry'

export function createRouteGuard(router: Router) {
  return async (to: RouteLocationNormalized) => {
    const authStore = useAuthStore()

    if (!authStore.initialized) {
      await authStore.checkAuth()
    }

    const isAdminDestination = isAdminPath(to.path)
    const requiresAuth = to.meta.requiresAuth === true || isAdminDestination
    const requiresPermission = to.meta.requiresPermission as string | undefined
    // Child route metadata can replace the parent's permission in `to.meta`.
    const hasAdminAccess = authStore.user?.id
      ? authStore.can('system.admin.access')
      : false

    if (requiresAuth && !authStore.user) {
      // A zone with its own sign-in page (e.g. Pixely Music) can name it in `meta.loginRoute`.
      const loginRoute = typeof to.meta.loginRoute === 'string' ? to.meta.loginRoute : 'login'
      return { name: loginRoute }
    }

    if (isAdminDestination && authStore.user && !hasAdminAccess) {
      return { name: 'account.dashboard' }
    }

    if (requiresPermission && authStore.user && !authStore.can(requiresPermission)) {
      return hasAdminAccess && isAdminDestination
        ? { name: 'admin.dashboard' }
        : { name: 'login' }
    }

    if (isAdminDestination && authStore.user) {
      const extensionsStore = useExtensionsStore()
      let extensionLoadingFailed = false
      try {
        await extensionsStore.fetchNavigation(false, authStore.user.id)
      } catch (error) {
        // Core routes remain usable when runtime extension metadata is unavailable.
        // This is an operational failure, not an authorization or silent fallback.
        extensionLoadingFailed = true
        console.error('Extension navigation could not be loaded.', error)
        const notify = useNotify()
        notify.error(t(
          'core.nav.msg.navigation_load_failed',
          'Navigation could not be loaded. Core administration remains available.',
        ))
      }

      const collectExtensionIds = (items: readonly NavItem[]): string[] =>
        items.flatMap((item) => [
          ...(item.extensionId ? [item.extensionId] : []),
          ...(item.children ? collectExtensionIds(item.children) : []),
        ])

      const extensionIds = extensionsStore.navigationLoaded
        ? [...new Set(collectExtensionIds(extensionsStore.navigation))]
        : []

      try {
        await syncExtensionRoutes(router, extensionIds)
      } catch (error) {
        // Failed modules must not remove or replace Core routes; report the
        // exact loader/registry failure while allowing the shell to continue.
        extensionLoadingFailed = true
        console.error('Extension routes could not be loaded.', error)
        const notify = useNotify()
        notify.error(t(
          'core.nav.msg.routes_load_failed',
          'Extension routes could not be loaded. Core administration remains available.',
        ))
      }

      const resolved = router.resolve(to.fullPath)
      if (resolved.name !== to.name) {
        if (resolved.name === 'public.page' && !extensionLoadingFailed) {
          const notify = useNotify()
          notify.warning(t(
            'core.nav.msg.extension_page_unavailable',
            'This extension page is unavailable or no longer visible.',
          ))
          return { name: 'admin.dashboard', replace: true }
        }
        if (resolved.name === 'public.page') {
          return { name: 'admin.dashboard', replace: true }
        }
        return { path: to.fullPath, replace: true }
      }

      if (resolved.name === 'public.page' && to.path.startsWith('/admin/')) {
        if (!extensionLoadingFailed) {
          const notify = useNotify()
          notify.warning(t(
            'core.nav.msg.extension_page_unavailable',
            'This extension page is unavailable or no longer visible.',
          ))
        }
        return { name: 'admin.dashboard', replace: true }
      }
    }

    if (to.name === 'login' && authStore.user) {
      return { name: hasAdminAccess ? 'admin.dashboard' : 'account.dashboard' }
    }

    return true
  }
}
