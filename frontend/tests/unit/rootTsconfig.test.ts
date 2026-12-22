import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, resolve } from 'node:path'
import { describe, it } from 'node:test'
import { fileURLToPath } from 'node:url'

const repoRoot = resolve(dirname(fileURLToPath(import.meta.url)), '../../..')

describe('root tsconfig', () => {
  it('does not point a clean checkout at missing generated Nuxt files', () => {
    const raw = readFileSync(resolve(repoRoot, 'tsconfig.json'), 'utf8')
    const parsed = JSON.parse(raw.replace(/^\s*\/\/.*$/gm, '')) as {
      references?: Array<{ path?: string }>
    }

    assert.equal(parsed.references, undefined)
  })
})
