/// <reference types="node" />

import { describe, expect, it } from 'vitest'

import { createRequire } from 'node:module'

const require = createRequire(import.meta.url)
const {
  checkFreshness,
  generateCssBlock,
  loadDesignTokens,
} = require('../../../../scripts/design-system-tokens.cjs')

describe('Design System stylesheet tokens', () => {
  it('keeps the generated stylesheet deterministic and in sync with TypeScript tokens', () => {
    // The checked-in stylesheet is generated output, so source edits must be regenerated before validation.
    const tokens = loadDesignTokens()
    const generated = generateCssBlock(tokens)

    expect(generateCssBlock(tokens)).toBe(generated)
    expect(checkFreshness().fresh).toBe(true)
    for (const [tokenName, tokenValue] of Object.entries(tokens.stylesheetTokens)) {
      expect(generated).toContain(`${tokenName}: ${tokenValue};`)
    }
  })
})
