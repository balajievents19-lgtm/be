import assert from 'node:assert/strict'
import { describe, it } from 'node:test'
import { normalizeGaMeasurementId, shouldTrackPublicPath } from '../../app/utils/googleAnalytics.ts'

describe('normalizeGaMeasurementId', () => {
  it('accepts a GA4 measurement id from site settings', () => {
    assert.equal(normalizeGaMeasurementId('g-z7bbny3s93'), 'G-Z7BBNY3S93')
    assert.equal(normalizeGaMeasurementId('  G-ABC123  '), 'G-ABC123')
    assert.equal(normalizeGaMeasurementId('Z7BBNY3S93'), 'G-Z7BBNY3S93')
  })

  it('rejects missing or non-GA4 ids so tracking stays disabled', () => {
    assert.equal(normalizeGaMeasurementId(null), null)
    assert.equal(normalizeGaMeasurementId(''), null)
    assert.equal(normalizeGaMeasurementId('UA-123456-1'), null)
    assert.equal(normalizeGaMeasurementId('GTM-ABC'), null)
    assert.equal(normalizeGaMeasurementId('G-'), null)
  })
})

describe('shouldTrackPublicPath', () => {
  it('tracks public pages and skips the admin panel', () => {
    assert.equal(shouldTrackPublicPath('/'), true)
    assert.equal(shouldTrackPublicPath('/gallery/weddings'), true)
    assert.equal(shouldTrackPublicPath('/services/wedding-planning?ref=home'), true)
    assert.equal(shouldTrackPublicPath('/admin'), false)
    assert.equal(shouldTrackPublicPath('/admin/settings'), false)
  })
})
