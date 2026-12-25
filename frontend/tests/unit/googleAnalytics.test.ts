import assert from 'node:assert/strict'
import { describe, it } from 'node:test'
import { classifyGaConversionHref, normalizeGaMeasurementId, sanitizeGenerateLeadParams, shouldTrackPublicPath, trackGenerateLead } from '../../app/utils/googleAnalytics.ts'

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

describe('sanitizeGenerateLeadParams', () => {
  it('keeps only safe non-personal lead parameters', () => {
    assert.deepEqual(sanitizeGenerateLeadParams({
      leadId: 42,
      formType: 'service_inquiry',
      pagePath: '/services/wedding-planning?ref=home',
      serviceCategory: 'Wedding Planning'
    }), {
      form_type: 'service_inquiry',
      page_path: '/services/wedding-planning',
      service_category: 'Wedding Planning'
    })
  })

  it('rejects missing lead ids and personal values', () => {
    assert.equal(sanitizeGenerateLeadParams({
      leadId: null,
      formType: 'contact_page',
      pagePath: '/contact'
    }), null)
    assert.equal(sanitizeGenerateLeadParams({
      leadId: 7,
      formType: 'contact_page',
      pagePath: '/contact',
      serviceCategory: 'guest@example.com'
    })?.service_category, undefined)
  })
})

describe('trackGenerateLead', () => {
  it('sends generate_lead once per saved enquiry id', () => {
    const events: unknown[] = []
    const store = new Map<string, string>()
    Object.defineProperty(globalThis, 'window', {
      configurable: true,
      value: {
        __balajiGaMeasurementId: 'G-Z7BBNY3S93',
        gtag: (...args: unknown[]) => {
          events.push(args)
        }
      }
    })
    Object.defineProperty(globalThis, 'sessionStorage', {
      configurable: true,
      value: {
        getItem: (key: string) => store.get(key) ?? null,
        setItem: (key: string, value: string) => {
          store.set(key, value)
        }
      }
    })

    assert.equal(trackGenerateLead({
      leadId: 99,
      formType: 'slider',
      pagePath: '/',
      serviceCategory: 'Wedding'
    }), true)
    assert.equal(trackGenerateLead({
      leadId: 99,
      formType: 'slider',
      pagePath: '/',
      serviceCategory: 'Wedding'
    }), false)
    assert.equal(events.length, 1)
    assert.equal((events[0] as unknown[])[1], 'generate_lead')
    assert.deepEqual((events[0] as unknown[])[2], {
      send_to: 'G-Z7BBNY3S93',
      form_type: 'slider',
      page_path: '/',
      service_category: 'Wedding'
    })
  })
})
