// Unit tests for the registration error mapping
import { describe, expect, it } from 'vitest'
import { registrationErrorMessage } from './registrationError'

const texts = { generic: 'Generic', tooManyAttempts: 'Slow down' }

describe('registrationErrorMessage', () => {
  it('lists the validation details of a 422 without duplicates', () => {
    const body = {
      errors: [
        { detail: 'The email has already been taken.' },
        { detail: 'The password field must be at least 8 characters.' },
        { detail: 'The email has already been taken.' },
      ],
    }

    expect(registrationErrorMessage(422, body, texts)).toBe(
      'The email has already been taken. The password field must be at least 8 characters.',
    )
  })

  it('falls back to the message of a 422 without error details', () => {
    expect(registrationErrorMessage(422, { message: 'Invalid data.' }, texts)).toBe('Invalid data.')
  })

  it('explains rate limiting', () => {
    expect(registrationErrorMessage(429, null, texts)).toBe('Slow down')
  })

  it('uses the generic text for server errors and unreadable bodies', () => {
    expect(registrationErrorMessage(500, { message: 'Server Error' }, texts)).toBe('Generic')
    expect(registrationErrorMessage(500, null, texts)).toBe('Generic')
    expect(registrationErrorMessage(422, null, texts)).toBe('Generic')
  })
})
