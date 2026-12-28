import { absolutizeSeoMediaUrls, toAbsoluteSeoMediaUrl } from '~/utils/publicMediaUrl'
import { fallbackCanonical, resolvedSeoDescription, resolvedSeoTitle } from '~/utils/seoFallback'

export interface SeoMetaPayload {
  title?: string | null
  description?: string | null
  keywords?: string | null
  canonical?: string | null
  robots?: string | null
  image?: string | null
  open_graph?: {
    title?: string | null
    description?: string | null
    url?: string | null
    type?: string | null
    site_name?: string | null
    image?: string | null
    locale?: string | null
  } | null
  twitter?: {
    card?: string | null
    title?: string | null
    description?: string | null
    image?: string | null
  } | null
}

export interface SeoResolvePayload {
  meta: SeoMetaPayload
  schema: Array<Record<string, unknown>>
}

interface SeoResolveApiResponse {
  data: SeoResolvePayload
}

export interface UsePageSeoOptions {
  /** SeoController resolve type (home, about, service, gallery-category, …). */
  type: string
  slug?: string | null
  path?: string
  title?: string
  description?: string
  /**
   * When true, skip injecting JSON-LD scripts from the resolve payload.
   * Use when the page already emits the same schema elsewhere.
   */
  skipSchema?: boolean
  /** Drop schema blocks whose @type matches (e.g. avoid duplicate FAQPage). */
  omitSchemaTypes?: string[]
}

const emptyPayload = (): SeoResolvePayload => ({
  meta: {},
  schema: []
})

/**
 * Applies production SEO from GET /api/seo/resolve.
 * Shared key + dedupe:defer; graceful empty meta on upstream failure.
 *
 * Call this (without awaiting yet) before other setup awaits so Nuxt 4
 * still has instance context for useSeoMeta/useHead/useAsyncData.
 * Then `await` the returned promise so SSR HTML includes resolved meta.
 */
export const usePageSeo = async (options: UsePageSeoOptions) => {
  const base = useApiBase()
  const slug = options.slug ? String(options.slug) : ''
  const cacheKey = `seo-resolve:${options.type}:${slug}:${options.path || ''}:${options.title || ''}`
  const failed = useState(`seo-resolve-failed-${cacheKey}`, () => false)
  const payload = useState<SeoResolvePayload>(`${cacheKey}:payload`, () => emptyPayload())
  const requestOrigin = useRequestURL().origin
  const route = useRoute()
  const fallbackPath = options.path || route.path

  const seoOrigin = computed(() => {
    const canonical = payload.value.meta?.canonical
    if (typeof canonical === 'string' && /^https?:\/\//i.test(canonical)) {
      try {
        return new URL(canonical).origin
      } catch {
        return requestOrigin
      }
    }

    return requestOrigin
  })

  const meta = computed(() => absolutizeSeoMediaUrls(payload.value.meta ?? {}, seoOrigin.value))
  const schemas = computed(() => {
    const list = payload.value.schema ?? []
    const omit = new Set(options.omitSchemaTypes ?? [])
    const filtered = omit.size
      ? list.filter((schema) => {
          const type = schema['@type']
          return typeof type !== 'string' || !omit.has(type)
        })
      : list

    return absolutizeSeoMediaUrls(filtered, seoOrigin.value)
  })

  // Register BEFORE fetch — Nuxt 4 loses instance context after async resume.
  useSeoMeta({
    title: () => resolvedSeoTitle(meta.value.title, options.title),
    description: () => resolvedSeoDescription(meta.value.description, options.description),
    robots: () => meta.value.robots || undefined,
    ogTitle: () => meta.value.open_graph?.title || resolvedSeoTitle(meta.value.title, options.title),
    ogDescription: () => resolvedSeoDescription(meta.value.open_graph?.description || meta.value.description, options.description),
    ogUrl: () => meta.value.open_graph?.url || meta.value.canonical || fallbackCanonical(fallbackPath),
    ogType: () => {
      const type = meta.value.open_graph?.type
      if (type === 'article' || type === 'video.other') {
        return type
      }

      return 'website'
    },
    ogImage: () => {
      const image = meta.value.open_graph?.image || meta.value.image || undefined
      return image ? toAbsoluteSeoMediaUrl(image, seoOrigin.value) : undefined
    },
    ogSiteName: () => meta.value.open_graph?.site_name || undefined,
    twitterCard: () => {
      const card = meta.value.twitter?.card
      return card === 'summary' || card === 'summary_large_image' || card === 'app' || card === 'player'
        ? card
        : 'summary_large_image'
    },
    twitterTitle: () => meta.value.twitter?.title || resolvedSeoTitle(meta.value.title, options.title),
    twitterDescription: () => resolvedSeoDescription(meta.value.twitter?.description || meta.value.description, options.description),
    twitterImage: () => {
      const image = meta.value.twitter?.image || meta.value.image || undefined
      return image ? toAbsoluteSeoMediaUrl(image, seoOrigin.value) : undefined
    }
  })

  useHead(() => {
    const canonical = meta.value.canonical || fallbackCanonical(fallbackPath)
    const keywords = meta.value.keywords
    const script = options.skipSchema
      ? []
      : schemas.value.map((schema, index) => ({
          key: `ld-json-${options.type}-${index}`,
          type: 'application/ld+json' as const,
          innerHTML: JSON.stringify(schema)
        }))

    return {
      link: canonical
        ? [{ rel: 'canonical' as const, href: canonical, key: `canonical-${options.type}` }]
        : [],
      meta: keywords
        ? [{ name: 'keywords', content: keywords }]
        : [],
      script
    }
  })

  const query: Record<string, string> = {
    type: options.type
  }
  if (slug) {
    query.slug = slug
  }
  if (options.path) {
    query.path = options.path
  }
  if (options.title) {
    query.title = options.title
  }
  if (options.description) {
    query.description = options.description
  }

  const resolveSeo = async (): Promise<SeoResolvePayload> => {
    const response = await laravelFetch<SeoResolveApiResponse>(`${base}/seo/resolve`, { query })
    return response.data ?? emptyPayload()
  }

  const asyncData = await useAsyncData(
    cacheKey,
    async () => {
      try {
        const payload = await resolveSeo()
        failed.value = false
        return payload
      } catch {
        try {
          const payload = await resolveSeo()
          failed.value = false
          return payload
        } catch {
          try {
            const website = await laravelFetch<SeoResolveApiResponse>(`${base}/seo`)
            failed.value = true
            return website.data ?? emptyPayload()
          } catch {
            failed.value = true
            return emptyPayload()
          }
        }
      }
    },
    {
      ...useLaravelFetchDefaults<SeoResolvePayload>(),
      server: true,
      default: (): SeoResolvePayload => emptyPayload()
    }
  )

  if (asyncData.data.value) {
    payload.value = asyncData.data.value
  }

  return Object.assign(asyncData, {
    meta,
    schemas,
    failed
  })
}
