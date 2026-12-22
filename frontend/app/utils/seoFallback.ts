/** Published website description used when page SEO cannot be resolved. */
export const DEFAULT_SEO_DESCRIPTION
  = 'Balaji Royal Events provides wedding planning, tent house, catering, décor, photography, DJ and entertainment services in Jhunjhunu, Mandawa, and across Rajasthan.'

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
