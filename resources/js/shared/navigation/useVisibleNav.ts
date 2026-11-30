import { computed, onMounted, watch } from 'vue'
import { useAuthStore } from '@core/auth/store/auth.store'
import { useExtensionsStore } from '@core/extensions/store/extensions.store'
import { decodeJsonApiId } from '@shared/types/api'
import type { ExtensionSummary } from '@core/extensions/models/Extension'
import { navRegistry } from '@shared/navigation/registry'
import { navLabel } from '@shared/navigation/types'
import type { NavItem } from '@shared/navigation/types'
import type { Surface } from '@shared/surface'

export { navLabel }

export function isExtensionEnabled(
  extensions: ExtensionSummary[],
  extensionId: string,
): boolean {
  return (
    extensions.find(
      (ext) => decodeJsonApiId(ext.id, 2)?.at(1) === extensionId,
    )?.enabled ?? false
  )
}

export function filterItem(
  item: NavItem,
  can: (permission: string) => boolean,
  extensionEnabled: (id: string) => boolean,
  currentSurface: Surface = 'admin',
): NavItem | null {
  if (item.surfaces && !item.surfaces.includes(currentSurface)) {
    return null
  }
  if (item.permission && !can(item.permission)) {
    return null
  }
  if (item.extensionId && !extensionEnabled(item.extensionId)) {
    return null
  }
  if (item.children) {
    const filtered = item.children
      .map((child) => filterItem(child, can, extensionEnabled, currentSurface))
      .filter((child): child is NavItem => child !== null)
    if (filtered.length === 0) {
      return null
    }
    if (filtered.length < item.children.length) {
      return { ...item, children: filtered }
    }
  }
  return item
}

const EXTENSIONS_GROUP_PATH = '/admin/extensions'

/**
 * Nests the runtime extension entries under the core "Extensions" group.
 *
 * The group's own permission (`system.extensions.view`) only guards the
 * lifecycle screen ("Manage extensions"), not the extension entries that are
 * already filtered by their own permission. Filtering the group as a whole
 * would hide every extension entry from users who may use an extension but
 * not manage extensions (for example the editor role and Gallery).
 */
export function withExtensionItems(
  group: NavItem,
  extensionItems: NavItem[],
  can: (permission: string) => boolean,
  extensionEnabled: (id: string) => boolean,
  currentSurface: Surface = 'admin',
): NavItem | null {
  const own = filterItem({ ...group, permission: undefined }, can, extensionEnabled, currentSurface)
  const children = [...(own?.children ?? []), ...extensionItems]

  return children.length > 0 ? { ...group, children } : null
}

export function useVisibleNav(surface: Surface = 'admin') {
  const authStore = useAuthStore()
  const extensionsStore = useExtensionsStore()

  const loadNav = () => {
    if (!extensionsStore.navigationLoaded) {
      extensionsStore.fetchNavigation(false, authStore.user?.id).catch(() => undefined)
    }
  }

  onMounted(() => {
    loadNav()
  })

  watch(() => authStore.user, () => {
    loadNav()
  })

  const can = (permission: string): boolean => authStore.can(permission)
  const extensionEnabled = (extensionId: string): boolean =>
    extensionsStore.extensions.length === 0
      ? true
      : isExtensionEnabled(extensionsStore.extensions, extensionId)

  const visibleItems = computed(() => {
    const extensionItems = extensionsStore.navigation
      .map((item) => filterItem(item, can, extensionEnabled, surface))
      .filter((item): item is NavItem => item !== null)
      .sort((left, right) => ((left.order ?? 1000) - (right.order ?? 1000)))

    return navRegistry
      .map((item) => {
        if (item.to === EXTENSIONS_GROUP_PATH) {
          return withExtensionItems(item, extensionItems, can, extensionEnabled, surface)
        }
        return filterItem(item, can, extensionEnabled, surface)
      })
      .filter((item): item is NavItem => item !== null)
  })

  return { visibleItems, isExtensionEnabled, filterItem }
}
