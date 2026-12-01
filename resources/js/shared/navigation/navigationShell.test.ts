import { describe, expect, it } from 'vitest'
import type { NavItem } from './types'
import {
  deriveBreadcrumbs,
  flattenCommandDestinations,
  isAdminPath,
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
