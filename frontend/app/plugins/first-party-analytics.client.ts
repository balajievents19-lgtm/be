import {
  ANALYTICS_HEARTBEAT_MS,
  analyticsPagePath,
  readOrCreateSessionId,
  readOrCreateVisitorId,
  shouldHonorPrivacySignals,
  shouldTrackFirstPartyPath
} from '~/utils/firstPartyAnalytics'
import { resolveLaravelWebOrigin } from '~/utils/apiBase'

type AnalyticsEvent = 'page_view' | 'heartbeat' | 'leave'

/**
 * First-party anonymous visit tracking. Independent from GA4.
 * Does not collect names, phones, emails, passwords, or raw IP addresses.
 */
export default defineNuxtPlugin(() => {
  const route = useRoute()
  const apiBase = useApiBase()

  if (shouldHonorPrivacySignals({
    doNotTrack: navigator.doNotTrack,
    globalPrivacyControl: Boolean((navigator as Navigator & { globalPrivacyControl?: boolean }).globalPrivacyControl)
  })) {
    return
  }

  let lastPageKey = ''
  let heartbeatTimer: ReturnType<typeof setInterval> | null = null
  let csrfReady = false

  const visitorId = readOrCreateVisitorId(window.localStorage)

  const currentSessionId = (): string => readOrCreateSessionId(window.sessionStorage)

  const readXsrfToken = (): string | undefined => {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/)
    return match?.[1] ? decodeURIComponent(match[1]) : undefined
  }

  const ensureCsrfCookie = async (): Promise<void> => {
    if (csrfReady && readXsrfToken()) {
      return
    }

    const origin = resolveLaravelWebOrigin(apiBase)
    await $fetch(`${origin}/sanctum/csrf-cookie`, {
      credentials: 'include',
      method: 'GET'
    })
    csrfReady = true
  }

  const send = async (event: AnalyticsEvent, keepalive = false): Promise<void> => {
    if (!shouldTrackFirstPartyPath(route.path)) {
      return
    }

    const path = analyticsPagePath(route.fullPath)
    const payload = {
      visitor_uuid: visitorId,
      session_uuid: currentSessionId(),
      event,
      path,
      title: document.title.slice(0, 200),
      referrer: document.referrer ? document.referrer.slice(0, 500) : null
    }

    try {
      await ensureCsrfCookie()
      const xsrf = readXsrfToken()
      await $fetch(`${apiBase}/analytics/collect`, {
        method: 'POST',
        credentials: 'include',
        keepalive,
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          ...(xsrf ? { 'X-XSRF-TOKEN': xsrf } : {})
        },
        body: payload
      })
    } catch {
      // Tracking must never interrupt browsing.
    }
  }

  const trackCurrentPage = (): void => {
    if (!shouldTrackFirstPartyPath(route.path)) {
      return
    }

    const key = analyticsPagePath(route.fullPath)
    if (key === lastPageKey) {
      return
    }

    lastPageKey = key
    void send('page_view')
  }

  const startHeartbeat = (): void => {
    if (heartbeatTimer) {
      return
    }

    heartbeatTimer = setInterval(() => {
      if (document.visibilityState === 'visible') {
        void send('heartbeat')
      }
    }, ANALYTICS_HEARTBEAT_MS)
  }

  watch(() => route.fullPath, () => {
    trackCurrentPage()
  }, { immediate: true })

  startHeartbeat()

  const onLeave = (): void => {
    void send('leave', true)
  }

  window.addEventListener('pagehide', onLeave)
  document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'hidden') {
      onLeave()
    }
  })
})
