/** GA4 measurement IDs are public (G-XXXXXXXX), not secrets. */
const GA4_MEASUREMENT_ID = /^G-[A-Z0-9]+$/
/** CMS values sometimes omit the required G- prefix. */
const GA4_MEASUREMENT_BODY = /^[A-Z0-9]{6,}$/

export const normalizeGaMeasurementId = (value: string | null | undefined): string | null => {
  const id = value?.trim().toUpperCase() ?? ''
  if (GA4_MEASUREMENT_ID.test(id)) {
    return id
  }
  if (GA4_MEASUREMENT_BODY.test(id)) {
    return `G-${id}`
  }
  return null
}

/** Public Nuxt routes only. Filament admin is a separate Laravel app. */
export const shouldTrackPublicPath = (path: string): boolean => {
  const pathname = path.split('?')[0]?.split('#')[0] || '/'
  return pathname !== '/admin' && !pathname.startsWith('/admin/')
}

export type GaConversionEvent = 'phone_click' | 'whatsapp_click' | 'generate_lead'

declare global {
  interface Window {
    gtag?: (...args: unknown[]) => void
    __balajiGaMeasurementId?: string
  }
}

/** Classify a public contact href without recording the phone number. */
export const classifyGaConversionHref = (href: string | null | undefined): 'phone_click' | 'whatsapp_click' | null => {
  const value = String(href || '').trim()
  if (!value) {
    return null
  }

  const lower = value.toLowerCase()
  if (lower.startsWith('tel:')) {
    return 'phone_click'
  }

  try {
    const url = new URL(value, 'https://www.balajiroyalevents.com')
    const host = url.hostname.replace(/^www\./, '').toLowerCase()
    if (host === 'wa.me' || host === 'whatsapp.com' || host.endsWith('.whatsapp.com')) {
      return 'whatsapp_click'
    }
  } catch {
    if (lower.includes('wa.me/') || lower.includes('whatsapp.com')) {
      return 'whatsapp_click'
    }
  }

  return null
}

/** Send a GA4 event only after the public measurement ID is initialized. */
export const trackGaEvent = (name: GaConversionEvent, params: Record<string, string> = {}): void => {
  if (typeof window === 'undefined') {
    return
  }

  const id = window.__balajiGaMeasurementId
  if (!id || typeof window.gtag !== 'function') {
    return
  }

  window.gtag('event', name, {
    send_to: id,
    ...params
  })
}
