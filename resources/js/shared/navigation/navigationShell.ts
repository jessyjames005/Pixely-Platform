import type { NavItem } from './types'
import { navLabel } from './types'

export interface CommandDestination {
  label: string
  to: string
  icon: string
  extensionId?: string
}

export interface BreadcrumbItem {
  label: string
  to?: string
  disabled?: boolean
}

/** Match the admin root and descendants without treating similarly named paths as admin routes. */
export function isAdminPath(path: string): boolean {
  return path === '/admin' || path.startsWith('/admin/')
}

/** Normalize only same-origin admin paths before passing API results to the router. */
export function normalizeAdminDestination(destination: string, origin = window.location.origin): string | null {
  if (!destination.startsWith('/') || destination.startsWith('//') || destination.includes('\\')) {
    return null
  }

  try {
    const url = new URL(destination, origin)
    if (url.origin !== origin || !isAdminPath(url.pathname)) return null

    return url.pathname
  } catch {
    return null
  }
}

/** Move through a command palette's options while wrapping at either end. */
export function moveCommandSelection(current: number, count: number, direction: -1 | 1): number {
  if (count === 0) return -1
  if (current < 0) return direction === 1 ? 0 : count - 1

  return (current + direction + count) % count
}

/** Flatten only real navigation destinations; navigation groups are never commands. */
export function flattenCommandDestinations(items: readonly NavItem[]): CommandDestination[] {
  return items.flatMap((item) => {
    const children = item.children ?? []
    if (children.length > 0) {
      return flattenCommandDestinations(children)
    }

    return [{
      label: navLabel(item),
      to: item.to,
      icon: item.icon,
      ...(item.extensionId ? { extensionId: item.extensionId } : {}),
    }]
  })
}

/** Filter command destinations with a simple case-insensitive label/path query. */
export function searchCommandDestinations(
  items: readonly NavItem[],
  query: string,
): CommandDestination[] {
  const normalizedQuery = query.trim().toLocaleLowerCase()
  if (!normalizedQuery) return flattenCommandDestinations(items)

  return flattenCommandDestinations(items).filter((item) =>
    item.label.toLocaleLowerCase().includes(normalizedQuery)
    || item.to.toLocaleLowerCase().includes(normalizedQuery),
  )
}

/** Build a breadcrumb chain from visible navigation and leave groups non-clickable. */
export function deriveBreadcrumbs(
  items: readonly NavItem[],
  currentPath: string,
  fallbackTitle: string,
  administrationLabel: string,
  adminPageLabel: string,
): BreadcrumbItem[] {
  const walk = (
    candidates: readonly NavItem[],
    ancestors: BreadcrumbItem[],
  ): BreadcrumbItem[] | null => {
    for (const item of candidates) {
      if (item.children?.length) {
        const result = walk(
          item.children,
          [...ancestors, { label: navLabel(item), disabled: true }],
        )
        if (result) return result
      } else if (item.to === currentPath) {
        return [
          ...ancestors,
          { label: navLabel(item), to: item.to, disabled: false },
        ]
      }
    }
    return null
  }

  const matched = walk(items, [])
  if (matched) {
    return [
      { label: administrationLabel, to: '/admin', disabled: false },
      ...matched,
    ]
  }

  // Pages outside the sidebar, such as My Profile, need an honest fallback.
  return [
    { label: administrationLabel, to: '/admin', disabled: false },
    { label: fallbackTitle.trim() || adminPageLabel, disabled: true },
  ]
}
