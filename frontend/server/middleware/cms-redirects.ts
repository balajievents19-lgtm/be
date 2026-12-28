type CmsRedirect = {
  from_path: string
  to_url: string
  status_code: number
}

const SKIP_PREFIXES = ['/api', '/_nuxt', '/protected-media', '/storage', '/sanctum']

let cachedAt = 0
let cachedRedirects: CmsRedirect[] = []

const normalizePath = (value: string): string => {
  const path = value.trim()
  if (!path) {
    return '/'
  }

  try {
    if (/^https?:\/\//i.test(path)) {
      return new URL(path).pathname.replace(/\/+$/, '') || '/'
    }
  } catch {
    return path
  }

  const withSlash = path.startsWith('/') ? path : `/${path}`
  return withSlash.replace(/\/+$/, '') || '/'
}

const loadRedirects = async (): Promise<CmsRedirect[]> => {
  if (Date.now() - cachedAt < 60_000 && cachedRedirects.length >= 0 && cachedAt > 0) {
    return cachedRedirects
  }

  const config = useRuntimeConfig()
  const apiBase = String(config.apiInternalBase || '').replace(/\/$/, '')
    || 'http://127.0.0.1:8000/api'

  try {
    const secret = String(config.ssrInternalSecret || '').trim()
    const response = await $fetch<{ data?: CmsRedirect[] }>(`${apiBase}/redirects`, {
      headers: secret ? { 'X-SSR-Secret': secret } : undefined
    })
    cachedRedirects = Array.isArray(response?.data) ? response.data : []
    cachedAt = Date.now()
  } catch {
    cachedAt = Date.now()
  }

  return cachedRedirects
}

export default defineEventHandler(async (event) => {
  const url = getRequestURL(event)
  const pathname = url.pathname

  if (SKIP_PREFIXES.some(prefix => pathname === prefix || pathname.startsWith(`${prefix}/`))) {
    return
  }

  const current = normalizePath(pathname)
  const redirects = await loadRedirects()
  const match = redirects.find(item => normalizePath(item.from_path) === current)

  if (!match) {
    return
  }

  const target = String(match.to_url || '').trim()
  if (!target) {
    return
  }

  const status = match.status_code === 302 ? 302 : 301
  const destination = /^https?:\/\//i.test(target)
    ? target
    : `${normalizePath(target)}${url.search}`

  if (normalizePath(destination) === current) {
    return
  }

  return sendRedirect(event, destination, status)
})
