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
