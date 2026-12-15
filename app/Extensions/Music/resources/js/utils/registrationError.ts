// Turns a failed registration response into a message the listener can act on.
// Validation errors (422) come back as JSON:API errors: their `detail` explains
// what to fix; anything else falls back to a generic text.
export interface RegistrationErrorBody {
  errors?: Array<{ detail?: string; title?: string }>
  message?: string
}

export interface RegistrationErrorTexts {
  generic: string
  tooManyAttempts: string
}

export function registrationErrorMessage(
  status: number,
  body: RegistrationErrorBody | null,
  texts: RegistrationErrorTexts,
): string {
  if (status === 429) return texts.tooManyAttempts

  if (status === 422) {
    const details = [...new Set((body?.errors ?? []).map((error) => error.detail?.trim()).filter(Boolean))]
    if (details.length > 0) return details.join(' ')
    if (body?.message) return body.message
  }

  return texts.generic
}
