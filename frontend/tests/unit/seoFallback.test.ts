import assert from 'node:assert/strict'
import { describe, it } from 'node:test'
import {
  DEFAULT_SEO_DESCRIPTION,
  fallbackCanonical,
  resolvedSeoDescription,
  resolvedSeoTitle
} from '../../app/utils/seoFallback.ts'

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

describe('resolvedSeoTitle', () => {
  it('keeps a resolved page title', () => {
    assert.equal(
      resolvedSeoTitle('Wedding Planner in Jhunjhunu | Balaji Royal Events'),
      'Wedding Planner in Jhunjhunu | Balaji Royal Events'
    )
  })

  it('uses the page title when resolve fails', () => {
    assert.equal(resolvedSeoTitle('', 'Invite Friends'), 'Invite Friends | Balaji Royal Events')
  })
})

describe('fallbackCanonical', () => {
  it('keeps the homepage canonical without a trailing slash', () => {
    assert.equal(fallbackCanonical('/'), 'https://www.balajiroyalevents.com')
  })

  it('builds a www canonical for inner pages', () => {
    assert.equal(
      fallbackCanonical('/services/wedding-planning'),
      'https://www.balajiroyalevents.com/services/wedding-planning'
    )
  })
})
