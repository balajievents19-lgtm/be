export default defineEventHandler((event) => {
  const host = getRequestHost(event, { xForwardedHost: true }).toLowerCase()

  if (host !== 'balajiroyalevents.com') {
    return
  }

  const url = getRequestURL(event)
  return sendRedirect(event, `https://www.balajiroyalevents.com${url.pathname}${url.search}`, 301)
})
