export default defineEventHandler((event) => {
  const url = getRequestURL(event)
  const pathname = url.pathname

  if (pathname.length <= 1 || !pathname.endsWith('/')) {
    return
  }

  if (pathname.startsWith('/api') || pathname.startsWith('/protected-media') || pathname.startsWith('/storage')) {
    return
  }

  const canonicalPath = pathname.replace(/\/+$/, '') || '/'
  return sendRedirect(event, `${canonicalPath}${url.search}`, 301)
})
