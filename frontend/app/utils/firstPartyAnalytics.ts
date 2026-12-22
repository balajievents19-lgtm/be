const VISITOR_KEY = 'bre_analytics_vid'
const SESSION_KEY = 'bre_analytics_sid'
const SESSION_TOUCH_KEY = 'bre_analytics_sid_at'
const SESSION_TIMEOUT_MS = 30 * 60 * 1000
const UUID_PATTERN = /^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i

export const ANALYTICS_HEARTBEAT_MS = 15_000

export const shouldTrackFirstPartyPath = (path: string): boolean => {
  const pathname = path.split('?')[0]?.split('#')[0] || '/'
  return pathname !== '/admin' && !pathname.startsWith('/admin/')
}

export const shouldHonorPrivacySignals = (nav: {
  doNotTrack?: string | null
  globalPrivacyControl?: boolean
} | null | undefined): boolean => {
  if (!nav) {
    return false
  }

  if (nav.globalPrivacyControl === true) {
    return true
  }

  const dnt = String(nav.doNotTrack || '').trim()
  return dnt === '1' || dnt.toLowerCase() === 'yes'
}

export const isAnalyticsUuid = (value: string | null | undefined): boolean =>
  UUID_PATTERN.test(String(value || ''))

export const createAnalyticsUuid = (): string => {
  if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
    return crypto.randomUUID()
  }

  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (char) => {
    const rand = Math.floor(Math.random() * 16)
    const value = char === 'x' ? rand : (rand & 0x3) | 0x8
    return value.toString(16)
  })
}

export const readOrCreateVisitorId = (storage: Pick<Storage, 'getItem' | 'setItem'>): string => {
  const existing = storage.getItem(VISITOR_KEY)
  if (isAnalyticsUuid(existing)) {
    return existing as string
  }

  const created = createAnalyticsUuid()
  storage.setItem(VISITOR_KEY, created)
  return created
}

export const readOrCreateSessionId = (
  storage: Pick<Storage, 'getItem' | 'setItem'>,
  now = Date.now()
): string => {
  const existing = storage.getItem(SESSION_KEY)
  const touchedAt = Number(storage.getItem(SESSION_TOUCH_KEY) || 0)
  const expired = !touchedAt || now - touchedAt > SESSION_TIMEOUT_MS

  if (!expired && isAnalyticsUuid(existing)) {
    storage.setItem(SESSION_TOUCH_KEY, String(now))
    return existing as string
  }

  const created = createAnalyticsUuid()
  storage.setItem(SESSION_KEY, created)
  storage.setItem(SESSION_TOUCH_KEY, String(now))
  return created
}

export const analyticsPagePath = (fullPath: string): string => {
  const path = fullPath.split('#')[0] || '/'
  return path.startsWith('/') ? path.slice(0, 500) : `/${path}`.slice(0, 500)
}
