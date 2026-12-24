import assert from 'node:assert/strict'
import { describe, it } from 'node:test'
import { classifyGaConversionHref, normalizeGaMeasurementId, shouldTrackPublicPath } from '../../app/utils/googleAnalytics.ts'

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

describe('classifyGaConversionHref', () => {
  it('detects phone and WhatsApp links without needing the number in the event payload', () => {
    assert.equal(classifyGaConversionHref('tel:+919672155556'), 'phone_click')
    assert.equal(classifyGaConversionHref('https://wa.me/919672155556'), 'whatsapp_click')
    assert.equal(classifyGaConversionHref('https://wa.me/919672155556?text=Hello'), 'whatsapp_click')
    assert.equal(classifyGaConversionHref('https://api.whatsapp.com/send?phone=919672155556'), 'whatsapp_click')
  })

  it('ignores ordinary site links', () => {
    assert.equal(classifyGaConversionHref('/contact'), null)
    assert.equal(classifyGaConversionHref('mailto:balajievents19@gmail.com'), null)
    assert.equal(classifyGaConversionHref(''), null)
  })
})
