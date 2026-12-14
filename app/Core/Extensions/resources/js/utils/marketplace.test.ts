// Unit tests for the Marketplace helpers
import { describe, it, expect } from 'vitest'
import { buildMarketplaceEntries, compareVersions, packageSlug } from './marketplace'
import type { ExtensionSummary } from '../models/Extension'
import type { RegistryPackage } from '../models/RegistryPackage'

const pkg = (packageId: string, version: string, type: RegistryPackage['type'] = 'extension'): RegistryPackage => ({
  type,
  package_id: packageId,
  name: packageId,
  latest_release: { version, channel: 'stable', published_at: '2026-01-01T00:00:00.000000Z' },
})

const ext = (id: string, version: string): ExtensionSummary => ({
  id,
  name: id,
  version,
  capabilities: [],
  dependencies: [],
  enabled: true,
})

describe('packageSlug', () => {
  it('keeps the last segment, lower-cased', () => {
    expect(packageSlug('Vendor/Cinema-Movie')).toBe('cinema-movie')
    expect(packageSlug('gallery')).toBe('gallery')
  })
})

describe('compareVersions', () => {
  it('orders numeric parts, not strings', () => {
    expect(compareVersions('1.10.0', '1.9.0')).toBeGreaterThan(0)
    expect(compareVersions('1.0.0', '1.0.0')).toBe(0)
    expect(compareVersions('v2.0.0', '1.99.99')).toBeGreaterThan(0)
  })

  it('treats a prerelease as older than its release', () => {
    expect(compareVersions('1.0.0-beta.1', '1.0.0')).toBeLessThan(0)
    expect(compareVersions('1.0.0-beta.2', '1.0.0-beta.10')).toBeLessThan(0)
    expect(compareVersions('1.0.0-rc.1', '1.0.0-beta.9')).toBeGreaterThan(0)
  })

  it('pads missing parts', () => {
    expect(compareVersions('1.2', '1.2.0')).toBe(0)
  })
})

describe('buildMarketplaceEntries', () => {
  const installed = [ext('gallery', '1.0.0'), ext('tuleap', '1.2.0')]

  it('marks packages as available, installed or updatable', () => {
    const entries = buildMarketplaceEntries(
      [pkg('vendor/gallery', '1.5.0'), pkg('vendor/tuleap', '1.2.0'), pkg('vendor/blog', '1.0.0')],
      installed,
    )

    expect(entries.map((entry) => entry.status)).toEqual(['update_available', 'installed', 'available'])
    expect(entries[0].installed?.version).toBe('1.0.0')
    expect(entries[2].installed).toBeNull()
  })

  it('does not match non-extension packages with installed extensions', () => {
    const [entry] = buildMarketplaceEntries([pkg('vendor/gallery', '9.0.0', 'theme')], installed)
    expect(entry.status).toBe('available')
  })

  it('does not report a downgrade as an update', () => {
    const [entry] = buildMarketplaceEntries([pkg('vendor/tuleap', '1.0.0')], installed)
    expect(entry.status).toBe('installed')
  })
})
