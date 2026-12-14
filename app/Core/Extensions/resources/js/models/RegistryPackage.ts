// Registry catalog shapes returned by GET /api/v1/packages (public Registry API)
export type RegistryPackageType = 'platform' | 'extension' | 'theme' | 'plugin'

export interface RegistryLatestRelease {
  version: string
  channel: string
  published_at: string
}

export interface RegistryPackage {
  type: RegistryPackageType
  package_id: string
  name: string
  latest_release: RegistryLatestRelease
}

export interface RegistryCatalogResponse {
  data: RegistryPackage[]
  meta: {
    per_page: number
    has_more: boolean
    next_cursor: string | null
  }
}
