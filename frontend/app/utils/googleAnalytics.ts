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

export interface GenerateLeadInput {
  leadId?: number | string | null
  formType: string
  pagePath: string
  serviceCategory?: string | null
}

const LEAD_STORAGE_PREFIX = 'bre_ga_generate_lead:'
const SAFE_LEAD_PARAM = /^[a-z0-9/_-]{1,80}$/i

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

const safeLeadValue = (value: string | null | undefined): string | null => {
  const trimmed = String(value || '').trim()
  if (!trimmed || !SAFE_LEAD_PARAM.test(trimmed)) {
    return null
  }
  return trimmed
}

/** Keep only non-personal generate_lead parameters. */
export const sanitizeGenerateLeadParams = (input: GenerateLeadInput): Record<string, string> | null => {
  const leadId = String(input.leadId ?? '').trim()
  if (!/^\d+$/.test(leadId)) {
    return null
  }

  const formType = safeLeadValue(input.formType)
  const pagePath = String(input.pagePath || '').split('?')[0]?.split('#')[0] || '/'
  if (!formType || !pagePath.startsWith('/')) {
    return null
  }

  const params: Record<string, string> = {
    form_type: formType,
    page_path: pagePath
  }

  const serviceCategory = String(input.serviceCategory || '').trim()
  if (serviceCategory && /^[A-Za-z0-9 &/_-]{1,80}$/.test(serviceCategory) && !serviceCategory.includes('@')) {
    params.service_category = serviceCategory
  }

  return params
}

const leadAlreadyTracked = (leadId: string): boolean => {
  try {
    return sessionStorage.getItem(LEAD_STORAGE_PREFIX + leadId) === '1'
  } catch {
    return false
  }
}

const markLeadTracked = (leadId: string): void => {
  try {
    sessionStorage.setItem(LEAD_STORAGE_PREFIX + leadId, '1')
  } catch {
    // Ignore storage failures; the in-memory caller still sends one event.
  }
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

/**
 * Fire generate_lead once, and only after the API returns a saved enquiry id.
 * Never include names, phones, emails or message text.
 */
export const trackGenerateLead = (input: GenerateLeadInput): boolean => {
  const params = sanitizeGenerateLeadParams(input)
  const leadId = String(input.leadId ?? '').trim()
  if (!params || leadAlreadyTracked(leadId)) {
    return false
  }

  if (typeof window === 'undefined' || !window.__balajiGaMeasurementId || typeof window.gtag !== 'function') {
    return false
  }

  markLeadTracked(leadId)
  trackGaEvent('generate_lead', params)
  return true
}
