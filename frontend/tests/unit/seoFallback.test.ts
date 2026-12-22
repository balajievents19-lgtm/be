import assert from 'node:assert/strict'
import { describe, it } from 'node:test'
import { DEFAULT_SEO_DESCRIPTION, resolvedSeoDescription } from '../../app/utils/seoFallback.ts'

describe('resolvedSeoDescription', () => {
  it('keeps a resolved page description', () => {
    assert.equal(resolvedSeoDescription('Latest news and updates from Balaji Royal Events.'), 'Latest news and updates from Balaji Royal Events.')
  })

  it('uses the page override when resolve returns an empty description', () => {
    assert.equal(
      resolvedSeoDescription('  ', 'Invite friends and family to plan their celebration with Balaji Royal Events.'),
      'Invite friends and family to plan their celebration with Balaji Royal Events.'
    )
  })

  it('falls back to the published website description', () => {
    assert.equal(resolvedSeoDescription(null, undefined), DEFAULT_SEO_DESCRIPTION)
  })
})
