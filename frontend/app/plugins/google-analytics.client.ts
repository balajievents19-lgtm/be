import { shouldHonorPrivacySignals } from '~/utils/firstPartyAnalytics'
import { classifyGaConversionHref, normalizeGaMeasurementId, shouldTrackPublicPath, trackGaEvent } from '~/utils/googleAnalytics'

declare global {
  interface Window {
    dataLayer?: unknown[]
    gtag?: (...args: unknown[]) => void
    __balajiGaMeasurementId?: string
  }
}

const pageKey = (fullPath: string): string => fullPath.split('#')[0] || '/'

/**
 * Loads gtag.js once, after public settings include a GA4 measurement ID.
 * Default page_view is disabled so Nuxt route changes send exactly one event.
 * No consent manager exists in this project; nothing is bypassed.
 */
export default defineNuxtPlugin(() => {
  if (shouldHonorPrivacySignals({
    doNotTrack: navigator.doNotTrack,
    globalPrivacyControl: Boolean((navigator as Navigator & { globalPrivacyControl?: boolean }).globalPrivacyControl)
  })) {
    return
  }

  const { data: settings } = useSettings()
  const route = useRoute()

  const measurementId = computed(() => normalizeGaMeasurementId(settings.value?.seo?.google_analytics_id))

  let lastSentKey = ''
  let previousLocation = ''

  const ensureInitialized = (id: string) => {
    if (window.__balajiGaMeasurementId) {
      return
    }

    window.dataLayer = window.dataLayer || []
    window.gtag = function gtag() {
      // gtag.js reads an arguments object from the dataLayer queue.
      // eslint-disable-next-line prefer-rest-params
      window.dataLayer?.push(arguments)
    }
    window.gtag('js', new Date())
    window.gtag('config', id, { send_page_view: false })

    const script = document.createElement('script')
    script.async = true
    script.src = `https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(id)}`
    document.head.appendChild(script)
    window.__balajiGaMeasurementId = id
  }

  const trackPage = (fullPath: string, path: string) => {
    const id = measurementId.value
    if (!id || !shouldTrackPublicPath(path)) {
      return
    }

    const key = pageKey(fullPath)
    if (key === lastSentKey) {
      return
    }

    const pageLocation = `${window.location.origin}${key}`
    const pageReferrer = previousLocation || document.referrer || undefined
    const previousTitle = document.title
    const waitForRouteTitle = previousLocation !== ''
    lastSentKey = key
    previousLocation = pageLocation
    ensureInitialized(id)

    void (async () => {
      await nextTick()
      if (waitForRouteTitle) {
        const started = Date.now()
        while (document.title === previousTitle && Date.now() - started < 1500) {
          await new Promise(resolve => setTimeout(resolve, 50))
        }
      }
      if (lastSentKey !== key) {
        return
      }
      window.gtag?.('event', 'page_view', {
        send_to: id,
        page_title: document.title,
        page_location: pageLocation,
        page_path: key,
        ...(pageReferrer ? { page_referrer: pageReferrer } : {})
      })
    })()
  }

  const onConversionClick = (event: MouseEvent) => {
    const target = event.target
    if (!(target instanceof Element)) {
      return
    }

    const link = target.closest('a')
    if (!link) {
      return
    }

    const conversion = classifyGaConversionHref(link.getAttribute('href'))
    if (!conversion) {
      return
    }

    trackGaEvent(conversion, {
      page_path: window.location.pathname
    })
  }

  document.addEventListener('click', onConversionClick, true)

  watch(measurementId, (id) => {
    if (!id) {
      return
    }
    // Initial load only. GA4 enhanced measurement records later history changes,
    // so a second manual page_view here would duplicate client-side navigations.
    trackPage(route.fullPath, route.path)
  }, { immediate: true })
})
