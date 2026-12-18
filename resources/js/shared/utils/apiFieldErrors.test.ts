// Unit tests for the JSON:API field error helpers
import { describe, it, expect } from 'vitest'
import { fieldErrorsFrom, hasGlobalError } from './apiFieldErrors'
import { ApiClientError } from '../services/apiClient'

const validation = new ApiClientError(422, 'VALIDATION_ERROR', 'The given data was invalid.', [
  { status: '422', detail: 'The email has already been taken.', source: { pointer: '/data/attributes/email' } },
  { status: '422', title: 'Invalid', source: { pointer: '/data/attributes/name' } },
  { status: '422', detail: 'Something global.' },
])

describe('apiFieldErrors', () => {
  it('groups attribute errors by field name', () => {
    expect(fieldErrorsFrom(validation)).toEqual({
      email: ['The email has already been taken.'],
      name: ['Invalid'],
    })
  })

  it('returns an empty object without an error', () => {
    expect(fieldErrorsFrom(null)).toEqual({})
  })

  it('detects errors that are not tied to a field', () => {
    expect(hasGlobalError(validation)).toBe(true)
    expect(hasGlobalError(null)).toBe(false)
    expect(hasGlobalError(new ApiClientError(0, 'NETWORK_ERROR', 'Network request failed.'))).toBe(true)
    expect(
      hasGlobalError(
        new ApiClientError(422, 'VALIDATION_ERROR', 'Invalid.', [
          { detail: 'Taken.', source: { pointer: '/data/attributes/email' } },
        ]),
      ),
    ).toBe(false)
  })
})
