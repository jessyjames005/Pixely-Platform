// Pure helpers used by the Marketplace screen: matching Registry packages with
// installed extensions and deciding which status/action to show.
import type { ExtensionSummary } from '../models/Extension'
import type { RegistryPackage } from '../models/RegistryPackage'

export type MarketplaceStatus = 'installed' | 'update_available' | 'available'

export interface MarketplaceEntry {
  pkg: RegistryPackage
  status: MarketplaceStatus
  installed: ExtensionSummary | null
}

// "vendor/cinema-movie" -> "cinema-movie". Registry package IDs are namespaced
// ("vendor/name") while installed extensions are identified by their short ID.
export function packageSlug(packageId: string): string {
  const segment = packageId.split('/').pop() ?? packageId
  return segment.trim().toLowerCase()
}

interface ParsedVersion {
  core: number[]
  prerelease: string[]
}

function parseVersion(version: string): ParsedVersion {
  const [corePart, ...rest] = version.trim().replace(/^v/i, '').split('+')[0].split('-')
  const core = corePart.split('.').map((part) => Number.parseInt(part, 10) || 0)
  while (core.length < 3) core.push(0)
  return { core, prerelease: rest.length > 0 ? rest.join('-').split('.') : [] }
}

// Returns >0 when a is newer than b, <0 when older, 0 when equal (semver order).
export function compareVersions(a: string, b: string): number {
  const left = parseVersion(a)
  const right = parseVersion(b)

  for (let i = 0; i < Math.max(left.core.length, right.core.length); i += 1) {
    const diff = (left.core[i] ?? 0) - (right.core[i] ?? 0)
    if (diff !== 0) return diff
  }

  // A version without prerelease tag is newer than one that has it.
  if (left.prerelease.length === 0 && right.prerelease.length === 0) return 0
  if (left.prerelease.length === 0) return 1
  if (right.prerelease.length === 0) return -1

  for (let i = 0; i < Math.max(left.prerelease.length, right.prerelease.length); i += 1) {
    const l = left.prerelease[i]
    const r = right.prerelease[i]
    if (l === undefined) return -1
    if (r === undefined) return 1
    const ln = /^\d+$/.test(l)
    const rn = /^\d+$/.test(r)
    if (ln && rn) {
      const diff = Number(l) - Number(r)
      if (diff !== 0) return diff
    } else if (ln !== rn) {
      return ln ? -1 : 1
    } else if (l !== r) {
      return l < r ? -1 : 1
    }
  }
  return 0
}

// Matches each catalog package with an installed extension (by short ID) and
// derives its status from the version comparison.
export function buildMarketplaceEntries(
  packages: RegistryPackage[],
  installedExtensions: ExtensionSummary[],
): MarketplaceEntry[] {
  const installedBySlug = new Map(installedExtensions.map((ext) => [ext.id.toLowerCase(), ext]))

  return packages.map((pkg) => {
    const installed = pkg.type === 'extension' ? (installedBySlug.get(packageSlug(pkg.package_id)) ?? null) : null

    let status: MarketplaceStatus = 'available'
    if (installed) {
      status = compareVersions(pkg.latest_release.version, installed.version) > 0 ? 'update_available' : 'installed'
    }

    return { pkg, status, installed }
  })
}
