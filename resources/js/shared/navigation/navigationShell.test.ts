import { describe, expect, it } from 'vitest'
import type { NavItem } from './types'
import {
  deriveBreadcrumbs,
  flattenCommandDestinations,
  isAdminPath,
  moveCommandSelection,
  normalizeAdminDestination,
  searchCommandDestinations,
} from './navigationShell'

const navigation: NavItem[] = [
  { label: 'Dashboard', to: '/admin', icon: 'mdi-view-dashboard' },
  {
    label: 'Extensions',
    to: '/admin/extensions',
    icon: 'mdi-puzzle',
    children: [
      { label: 'Gallery', to: '/admin/gallery', icon: 'mdi-image', permission: 'gallery.photos.view', extensionId: 'gallery' },
      { label: 'Settings', to: '/admin/settings', icon: 'mdi-cog' },
    ],
  },
]

describe('navigation shell helpers', () => {
  // Keep the admin boundary exact so public URLs with a similar prefix stay public.
  it('recognizes the admin root and nested paths only', () => {
    expect(isAdminPath('/admin')).toBe(true)
    expect(isAdminPath('/admin/music')).toBe(true)
    expect(isAdminPath('/administrator')).toBe(false)
    expect(isAdminPath('/music')).toBe(false)
  })

  // API-provided destinations must stay on the local admin surface.
  it('normalizes only same-origin admin destinations', () => {
    expect(normalizeAdminDestination('/admin/users', 'https://pixely.test')).toBe('/admin/users')
    expect(normalizeAdminDestination('/admin/users?next=https://evil.test#external', 'https://pixely.test'))
      .toBe('/admin/users')
    expect(normalizeAdminDestination('//evil.test/admin', 'https://pixely.test')).toBeNull()
    expect(normalizeAdminDestination('https://evil.test/admin', 'https://pixely.test')).toBeNull()
    expect(normalizeAdminDestination('/admin/../login', 'https://pixely.test')).toBeNull()
  })

  // The text field remains focused while arrows wrap across the option list.
  it('moves command selection in both directions and wraps at either end', () => {
    expect(moveCommandSelection(-1, 3, 1)).toBe(0)
    expect(moveCommandSelection(0, 3, -1)).toBe(2)
    expect(moveCommandSelection(2, 3, 1)).toBe(0)
    expect(moveCommandSelection(0, 0, 1)).toBe(-1)
  })

  it('includes only leaf destinations in command search results', () => {
    expect(flattenCommandDestinations(navigation).map((item) => item.to)).toEqual([
      '/admin',
      '/admin/gallery',
      '/admin/settings',
    ])
  })

  it('filters command destinations by label and path', () => {
    expect(searchCommandDestinations(navigation, 'gallery').map((item) => item.label)).toEqual(['Gallery'])
    expect(searchCommandDestinations(navigation, 'settings').map((item) => item.to)).toEqual(['/admin/settings'])
  })

  it('derives visible ancestors and keeps a safe fallback for profile pages', () => {
    expect(
      deriveBreadcrumbs(navigation, '/admin/gallery', 'Gallery', 'Administration', 'Admin page'),
    ).toEqual([
      { label: 'Administration', to: '/admin', disabled: false },
      { label: 'Extensions', disabled: true },
      { label: 'Gallery', to: '/admin/gallery', disabled: false },
    ])
    expect(
      deriveBreadcrumbs(navigation, '/admin/profile', 'My Profile', 'Administration', 'Admin page'),
    ).toEqual([
      { label: 'Administration', to: '/admin', disabled: false },
      { label: 'My Profile', disabled: true },
    ])
  })
})
