// Shared TypeScript types matching the Pixely Platform API response contracts

// Pagination metadata returned alongside collection responses
export interface JsonApiResourceIdentifier {
  type: string
  id: string
  meta?: Record<string, unknown>
}

export interface JsonApiResource<TAttributes extends object = Record<string, unknown>>
  extends JsonApiResourceIdentifier {
  attributes: TAttributes
  relationships?: Record<string, unknown>
  links?: Record<string, unknown>
}

export interface JsonApiDocument<TData> {
  data: TData
  included?: JsonApiResource[]
  links?: Record<string, unknown>
  meta?: Record<string, unknown>
}

export interface JsonApiWriteDocument<TData> {
  data: TData
  links?: Record<string, unknown>
  meta?: Record<string, unknown>
}

export type JsonApiResourceInput<TAttributes extends object = Record<string, unknown>> =
  Omit<JsonApiResource<TAttributes>, 'id'> & { id?: string }

export interface JsonApiErrorSource {
  pointer?: string
  parameter?: string
  header?: string
}

export interface JsonApiError {
  id?: string
  links?: Record<string, unknown>
  status?: string
  code?: string
  title?: string
  detail?: string
  source?: JsonApiErrorSource
  meta?: Record<string, unknown>
}

export interface JsonApiErrorDocument {
  errors: JsonApiError[]
  jsonapi?: { version?: string; meta?: Record<string, unknown> }
}

export type JsonApiModel<TAttributes extends object> = TAttributes &
  JsonApiResourceIdentifier & {
    relationships?: Record<string, unknown>
    resourceMeta?: Record<string, unknown>
    resourceLinks?: Record<string, unknown>
    documentMeta?: Record<string, unknown>
    documentLinks?: Record<string, unknown>
    included?: JsonApiResource[]
  }

export interface JsonApiCollectionResult<TResource> {
  resources: TResource[]
  meta?: Record<string, unknown>
  links?: Record<string, unknown>
  included?: JsonApiResource[]
}

export interface PaginationMeta extends Record<string, unknown> {
  current_page?: number
  last_page?: number
  per_page?: number
  total?: number
}

export function serializeResource<TAttributes extends object>(
  type: string,
  attributes: TAttributes,
  id?: string,
): JsonApiWriteDocument<JsonApiResourceInput<TAttributes>> {
  return {
    data: {
      type,
      ...(id === undefined ? {} : { id }),
      attributes,
    },
  }
}

export function serializeRelationship(
  resources: JsonApiResourceIdentifier[],
): JsonApiDocument<JsonApiResourceIdentifier[]> {
  return { data: resources.map(({ type, id }) => ({ type, id })) }
}

const RESOURCE_MEMBERS = ['id', 'type', 'attributes', 'relationships', 'meta', 'links'] as const

/**
 * Return the attributes of a resource object.
 *
 * Some Core endpoints (for example /extensions) answer with flat objects
 * ({ id, name, enabled, ... }) instead of { id, type, attributes }. Without this
 * fallback every flat field is lost and the UI shows empty or disabled data.
 */
function resourceAttributes<TAttributes extends object>(
  resource: JsonApiResource<TAttributes> | null | undefined,
): Partial<TAttributes> {
  if (!resource) return {}
  if (resource.attributes !== undefined && resource.attributes !== null) return resource.attributes

  return Object.fromEntries(
    Object.entries(resource).filter(([key]) => !(RESOURCE_MEMBERS as readonly string[]).includes(key)),
  ) as Partial<TAttributes>
}

export function deserializeResource<TAttributes extends object>(
  resource: JsonApiResource<TAttributes> | null | undefined,
): JsonApiModel<TAttributes> | null {
  if (!resource) return null

  return {
    ...resourceAttributes(resource),
    id: resource.id,
    type: resource.type,
    ...(resource.relationships ? { relationships: resource.relationships } : {}),
    ...(resource.meta ? { resourceMeta: resource.meta } : {}),
    ...(resource.links ? { resourceLinks: resource.links } : {}),
  }
}

export function deserializeDocument<TAttributes extends object>(
  document: JsonApiDocument<JsonApiResource<TAttributes> | null> | null | undefined,
): JsonApiModel<TAttributes> | null {
  if (!document || document.data === null || document.data === undefined) return null

  return {
    ...deserializeResource(document.data),
    ...(document.meta ? { documentMeta: document.meta } : {}),
    ...(document.links ? { documentLinks: document.links } : {}),
    ...(document.included ? { included: document.included } : {}),
  }
}

export function deserializeCollection<TAttributes extends object>(
  document: JsonApiDocument<JsonApiResource<TAttributes>[]> | null | undefined,
): JsonApiCollectionResult<JsonApiModel<TAttributes>> {
  if (!document || !Array.isArray(document.data)) {
    return {
      resources: [],
      ...(document?.meta ? { meta: document.meta } : {}),
      ...(document?.links ? { links: document.links } : {}),
      ...(document?.included ? { included: document.included } : {}),
    }
  }

  return {
    resources: document.data.map(deserializeResource).filter(Boolean) as JsonApiModel<TAttributes>[],
    ...(document.meta ? { meta: document.meta } : {}),
    ...(document.links ? { links: document.links } : {}),
    ...(document.included ? { included: document.included } : {}),
  }
}

export function decodeJsonApiId(id: string, expectedParts: number | readonly number[]): string[] | null {
  try {
    const base64 = id.replace(/-/g, '+').replace(/_/g, '/')
    const padded = base64.padEnd(Math.ceil(base64.length / 4) * 4, '=')
    const bytes = Uint8Array.from(atob(padded), (character) => character.charCodeAt(0))
    const parsed: unknown = JSON.parse(new TextDecoder().decode(bytes))
    const partCounts = typeof expectedParts === 'number' ? [expectedParts] : expectedParts
    if (
      !Array.isArray(parsed) ||
      !partCounts.includes(parsed.length) ||
      parsed.some((part) => typeof part !== 'string' || part.length === 0)
    ) return null

    const canonicalJson = JSON.stringify(parsed).replace(/\//g, '\\/')
    const canonicalBytes = new TextEncoder().encode(canonicalJson)
    const canonicalBinary = Array.from(canonicalBytes, (byte) => String.fromCharCode(byte)).join('')
    const canonicalId = btoa(canonicalBinary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '')
    if (canonicalId !== id) return null

    return parsed as string[]
  } catch {
    return null
  }
}
