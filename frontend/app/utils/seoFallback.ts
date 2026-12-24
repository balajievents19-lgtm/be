/** Published website description used when page SEO cannot be resolved. */
export const DEFAULT_SEO_DESCRIPTION
  = 'Balaji Royal Events provides wedding planning, tent house, catering, décor, photography, DJ and entertainment services in Jhunjhunu, Mandawa, and across Rajasthan.'

export const CANONICAL_ORIGIN = 'https://www.balajiroyalevents.com'

export const resolvedSeoDescription = (
  value?: string | null,
  override?: string | null
): string => {
  const primary = String(value || '').trim()
  if (primary) {
    return primary
  }

  const secondary = String(override || '').trim()
  if (secondary) {
    return secondary
  }

  return DEFAULT_SEO_DESCRIPTION
}

export const resolvedSeoTitle = (
  value?: string | null,
  override?: string | null
): string => {
  const primary = String(value || '').trim()
  if (primary) {
    return primary
  }

  const secondary = String(override || '').trim()
  if (secondary) {
    return secondary.includes('Balaji Royal Events')
      ? secondary
      : `${secondary} | Balaji Royal Events`
  }

  return 'Balaji Royal Events'
}

export const fallbackCanonical = (path?: string | null): string => {
  const raw = String(path || '/').trim() || '/'
  const withSlash = raw.startsWith('/') ? raw : `/${raw}`
  const normalized = withSlash === '/' ? '' : withSlash.replace(/\/+$/, '')

  return `${CANONICAL_ORIGIN}${normalized}`
}
