import assert from 'node:assert/strict'
import { describe, it } from 'node:test'

const shouldShowFaqSection = (itemsLength: number, failed: boolean): boolean =>
  itemsLength > 0 || failed

const shouldShowFaqFailure = (itemsLength: number, failed: boolean): boolean =>
  failed && itemsLength === 0

describe('homepage FAQ failure state', () => {
  it('keeps the failure message reachable when the list is empty', () => {
    assert.equal(shouldShowFaqSection(0, true), true)
    assert.equal(shouldShowFaqFailure(0, true), true)
  })

  it('hides the section when there are no items and no failure', () => {
    assert.equal(shouldShowFaqSection(0, false), false)
  })
})
