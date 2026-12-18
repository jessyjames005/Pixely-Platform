// Maps JSON:API validation errors (source.pointer) to per-field messages so forms
// can show them on the matching input instead of one generic alert.
import type { ApiClientError } from '../services/apiClient'

const ATTRIBUTE_POINTER = /^\/data\/attributes\/([^/]+)$/

// Returns { fieldName: [messages] } for errors whose pointer targets an attribute.
export function fieldErrorsFrom(error: ApiClientError | null): Record<string, string[]> {
  const result: Record<string, string[]> = {}

  for (const item of error?.errors ?? []) {
    const field = item.source?.pointer?.match(ATTRIBUTE_POINTER)?.[1]
    if (!field) {
      continue
    }
    const message = item.detail ?? item.title ?? ''
    if (message) {
      ;(result[field] ??= []).push(message)
    }
  }

  return result
}

// True when the error carries at least one message that is not tied to a field.
export function hasGlobalError(error: ApiClientError | null): boolean {
  if (!error) {
    return false
  }
  if (error.errors.length === 0) {
    return true
  }
  return error.errors.some((item) => !item.source?.pointer?.match(ATTRIBUTE_POINTER))
}
