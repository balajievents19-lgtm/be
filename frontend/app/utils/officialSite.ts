export const OFFICIAL_SITE_ORIGIN = 'https://www.balajiroyalevents.com'

export const officialCanonical = (path: string): string => {
  const normalized = path.startsWith('/') ? path : `/${path}`
  return `${OFFICIAL_SITE_ORIGIN}${normalized === '/' ? '/' : normalized}`
}
