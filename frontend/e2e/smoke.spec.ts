import { expect, test } from '@playwright/test'

const pages = [
  { path: '/', title: /Balaji/i },
  { path: '/about', heading: /About/i },
  { path: '/services', heading: /Services/i },
  { path: '/packages', heading: /Packages/i },
  { path: '/gallery', heading: /Gallery/i },
  { path: '/blog', heading: /Blog|Latest|News/i },
  { path: '/faq', heading: /FAQ/i },
  { path: '/contact', heading: /Contact/i },
  { path: '/media', heading: /Media|Videos/i },
  { path: '/careers', heading: /Career/i },
  { path: '/vendor', heading: /Vendor/i },
  { path: '/login', heading: /Login/i },
  { path: '/register', heading: /Registration/i },
  { path: '/forgot-password', heading: /Forgot Password/i },
  { path: '/reset-password', heading: /Reset Password/i }
] as const

for (const pageDef of pages) {
  test(`smoke ${pageDef.path} renders`, async ({ page }) => {
    const consoleErrors: string[] = []
    page.on('pageerror', error => consoleErrors.push(error.message))

    const response = await page.goto(pageDef.path, { waitUntil: 'domcontentloaded' })
    expect(response?.ok() || response?.status() === 200).toBeTruthy()

    await expect(page.locator('#main-content, main').first()).toBeVisible()
    await expect(page.locator('h1')).toHaveCount(1)

    if ('title' in pageDef) {
      await expect(page).toHaveTitle(pageDef.title)
    }

    if ('heading' in pageDef) {
      await expect(page.getByRole('heading').first()).toBeVisible()
    }

    const metaDescription = page.locator('meta[name="description"]')
    if (pageDef.path !== '/login' && pageDef.path !== '/register' && pageDef.path !== '/forgot-password' && pageDef.path !== '/reset-password') {
      await expect(metaDescription.first()).toHaveAttribute('content', /.+/, { timeout: 15_000 })
    }

    expect(consoleErrors, consoleErrors.join('\n')).toEqual([])
  })
}

test('homepage has skip link and navigation', async ({ page }) => {
  await page.goto('/')
  await expect(page.getByRole('link', { name: /skip to main content/i })).toBeAttached()
  await expect(page.locator('#nav-main, nav[aria-label="Main navigation"]').first()).toBeVisible()
})

test('reset password fields have accessible labels', async ({ page }) => {
  await page.goto('/reset-password', { waitUntil: 'domcontentloaded' })
  await expect(page.getByLabel('Email', { exact: true })).toBeVisible()
  await expect(page.getByLabel('Reset token', { exact: true })).toBeVisible()
  await expect(page.getByLabel('New password', { exact: true })).toBeVisible()
  await expect(page.getByLabel('Confirm new password', { exact: true })).toBeVisible()
})

test('branded 404 page renders', async ({ page }) => {
  const response = await page.goto('/this-page-does-not-exist-bre', { waitUntil: 'domcontentloaded' })
  expect(response?.status()).toBe(404)
  await expect(page.getByRole('heading', { name: /page not found/i })).toBeVisible()
})

test('trailing slash redirects to the canonical path', async ({ request }) => {
  const response = await request.get('/about/?utm=1', { maxRedirects: 0 })
  expect([301, 302, 308]).toContain(response.status())
  expect(response.headers().location || '').toMatch(/\/about\?utm=1$/)
})

test('legacy corporate events URL redirects to services', async ({ request }) => {
  const response = await request.get('/services/corporate-events', { maxRedirects: 0 })
  expect(response.status()).toBe(301)
  expect(response.headers().location || '').toMatch(/\/services\/?$/)
})

test('legacy birthday URLs redirect to services', async ({ request }) => {
  for (const path of ['/services/birthday-celebration', '/services/birthday']) {
    const response = await request.get(path, { maxRedirects: 0 })
    expect(response.status()).toBe(301)
    expect(response.headers().location || '').toMatch(/\/services\/?$/)
  }
})

test('room allocation API is not publicly readable', async ({ request }) => {
  const apiBase = process.env.PLAYWRIGHT_API_BASE || 'http://127.0.0.1:8000'
  const response = await request.get(`${apiBase}/api/room-events`)
  expect([401, 403]).toContain(response.status())
})

test('homepage canonical and skip link stay present', async ({ page }) => {
  await page.goto('/')
  await expect(page.locator('link[rel="canonical"]')).toHaveAttribute('href', /https?:\/\/.+/)
  await expect(page.getByRole('link', { name: /skip to main content/i })).toBeAttached()
})

test('sitemap and robots stay reachable', async ({ request }) => {
  const sitemap = await request.get('/sitemap.xml')
  expect(sitemap.ok()).toBeTruthy()
  const robots = await request.get('/robots.txt')
  expect(robots.ok()).toBeTruthy()
  const robotsBody = await robots.text()
  expect(robotsBody).toMatch(/sitemap/i)
  expect(robotsBody).toMatch(/Disallow:\s*\/api/i)
  const rss = await request.get('/rss.xml')
  expect(rss.ok()).toBeTruthy()
})

test('packages page keeps enquiry workflow', async ({ page }) => {
  await page.goto('/packages')
  await expect(page.locator('h1')).toHaveCount(1)
  await expect(page.getByRole('link', { name: /enquire/i }).first()).toBeVisible()
})

test('blog listing keeps one h1 and a meta description', async ({ page }) => {
  await page.goto('/blog', { waitUntil: 'domcontentloaded' })
  await expect(page.locator('h1')).toHaveCount(1)
  await expect(page.locator('meta[name="description"]')).toHaveAttribute('content', /.+/, { timeout: 15_000 })
})

test('contact page keeps one h1 and a meta description', async ({ page }) => {
  await page.goto('/contact', { waitUntil: 'domcontentloaded' })
  await expect(page.locator('h1')).toHaveCount(1)
  await expect(page.locator('meta[name="description"]')).toHaveAttribute('content', /.+/, { timeout: 15_000 })
})

test('guest visitors can open the contact enquiry form without login', async ({ page }) => {
  await page.goto('/contact', { waitUntil: 'domcontentloaded' })
  await expect(page.getByRole('textbox', { name: /your name/i })).toBeVisible()
  await expect(page.getByRole('textbox', { name: /^phone/i })).toBeVisible()
  await expect(page.getByRole('button', { name: /^submit$/i }).first()).toBeEnabled()
  await expect(page.getByText(/login required/i)).toHaveCount(0)
})

test('homepage enquiry form is available without login', async ({ page }) => {
  await page.goto('/', { waitUntil: 'domcontentloaded' })
  await expect(page.getByRole('button', { name: /send enquiry/i })).toBeVisible()
  await expect(page.getByText(/login required/i)).toHaveCount(0)
})

test('successful contact enquiry sends one generate_lead without PII', async ({ page }) => {
  await page.route('**/api/contact', async (route) => {
    if (route.request().method() !== 'POST') {
      await route.continue()
      return
    }
    await route.fulfill({
      status: 201,
      contentType: 'application/json',
      body: JSON.stringify({ data: { id: 9001, source: 'contact_page' } })
    })
  })
  await page.goto('/contact', { waitUntil: 'domcontentloaded' })
  await page.waitForFunction(() => Boolean((window as Window & { __balajiGaMeasurementId?: string }).__balajiGaMeasurementId), null, { timeout: 15_000 })
  await page.getByRole('textbox', { name: /your name/i }).fill('GA Test Guest')
  await page.getByRole('textbox', { name: /^phone/i }).fill('9876543210')
  await page.getByRole('textbox', { name: /your email/i }).fill('ga.test.guest@example.com')
  await page.getByRole('textbox', { name: /^subject/i }).fill('GA conversion check')
  await page.getByRole('textbox', { name: /your message/i }).fill('Designated Playwright lead tracking check.')
  await page.getByRole('button', { name: /^submit$/i }).first().click()
  await expect(page.getByText(/your message has been recorded/i)).toBeVisible()
  const leads = await page.evaluate(() => {
    const dataLayer = (window as Window & { dataLayer?: unknown[] }).dataLayer || []
    return dataLayer
      .map((entry) => {
        try {
          return Array.from(entry as ArrayLike<unknown>)
        } catch {
          return []
        }
      })
      .filter(entry => entry[0] === 'event' && entry[1] === 'generate_lead')
      .map(entry => entry[2] as Record<string, string>)
  })
  expect(leads).toHaveLength(1)
  expect(leads[0]?.form_type).toBe('contact_page')
  expect(leads[0]?.page_path).toBe('/contact')
  expect(JSON.stringify(leads[0])).not.toMatch(/GA Test Guest|9876543210|ga\.test\.guest@example.com/i)
})

test('failed contact enquiry does not send generate_lead', async ({ page }) => {
  await page.route('**/api/contact', async (route) => {
    if (route.request().method() !== 'POST') {
      await route.continue()
      return
    }
    await route.fulfill({
      status: 422,
      contentType: 'application/json',
      body: JSON.stringify({ message: 'Enter exactly 10 digits with no +91, spaces, or punctuation.', errors: { mobile: ['Enter exactly 10 digits with no +91, spaces, or punctuation.'] } })
    })
  })
  await page.goto('/contact', { waitUntil: 'domcontentloaded' })
  await page.waitForFunction(() => Boolean((window as Window & { __balajiGaMeasurementId?: string }).__balajiGaMeasurementId), null, { timeout: 15_000 })
  await page.getByRole('textbox', { name: /your name/i }).fill('GA Test Guest')
  await page.getByRole('textbox', { name: /^phone/i }).fill('9876543210')
  await page.getByRole('textbox', { name: /your email/i }).fill('ga.test.guest@example.com')
  await page.getByRole('textbox', { name: /^subject/i }).fill('GA conversion check')
  await page.getByRole('textbox', { name: /your message/i }).fill('Designated Playwright failed lead check.')
  await page.getByRole('button', { name: /^submit$/i }).first().click()
  await expect(page.getByText(/enter exactly 10 digits/i)).toBeVisible()
  const leadCount = await page.evaluate(() => {
    const dataLayer = (window as Window & { dataLayer?: unknown[] }).dataLayer || []
    return dataLayer
      .map((entry) => {
        try {
          return Array.from(entry as ArrayLike<unknown>)
        } catch {
          return []
        }
      })
      .filter(entry => entry[0] === 'event' && entry[1] === 'generate_lead')
      .length
  })
  expect(leadCount).toBe(0)
})

test('phone and WhatsApp clicks send GA4 conversion events', async ({ page }) => {
  await page.goto('/contact', { waitUntil: 'domcontentloaded' })
  await page.waitForFunction(() => Boolean((window as Window & { __balajiGaMeasurementId?: string }).__balajiGaMeasurementId), null, { timeout: 15_000 })
  await page.evaluate(() => {
    document.querySelectorAll('a[href^="tel:"], a[href*="wa.me"]').forEach((link) => {
      link.addEventListener('click', event => event.preventDefault())
    })
  })
  await page.locator('a[href^="tel:"]:visible').first().click()
  await page.locator('a[href*="wa.me"]:visible').first().click()
  const events = await page.evaluate(() => {
    const dataLayer = (window as Window & { dataLayer?: unknown[] }).dataLayer || []
    return dataLayer
      .map((entry) => {
        try {
          return Array.from(entry as ArrayLike<unknown>)
        } catch {
          return []
        }
      })
      .filter(entry => entry[0] === 'event')
      .map(entry => String(entry[1]))
  })
  expect(events).toContain('phone_click')
  expect(events).toContain('whatsapp_click')
})

test('tablet header keeps consultation reachable without horizontal overflow', async ({ page }) => {
  await page.setViewportSize({ width: 768, height: 1024 })
  await page.goto('/', { waitUntil: 'domcontentloaded' })
  await expect(page.getByRole('button', { name: 'Open navigation menu' })).toBeVisible()
  const overflow = await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth + 1)
  expect(overflow).toBeFalsy()
})

test('success story photos stay clear of the story text', async ({ page }) => {
  for (const width of [390, 546, 768, 1280]) {
    await page.setViewportSize({ width, height: 900 })
    await page.goto('/', { waitUntil: 'domcontentloaded' })

    const stories = page.locator('.story-block article')
    await expect(stories.first()).toBeVisible()
    const count = await stories.count()
    expect(count).toBeGreaterThan(0)

    for (let index = 0; index < count; index += 1) {
      const article = stories.nth(index)
      const image = article.locator('img')
      const text = article.locator('p').first()
      if (await image.count() === 0) {
        continue
      }

      const imageBox = await image.boundingBox()
      const textBox = await text.boundingBox()
      expect(imageBox, `story ${index} image at ${width}px`).toBeTruthy()
      expect(textBox, `story ${index} text at ${width}px`).toBeTruthy()

      const overlaps = !(
        imageBox!.x + imageBox!.width <= textBox!.x + 1
        || imageBox!.x >= textBox!.x + textBox!.width - 1
        || imageBox!.y + imageBox!.height <= textBox!.y + 1
        || imageBox!.y >= textBox!.y + textBox!.height - 1
      )
      expect(overlaps, `story ${index} overlaps text at ${width}px`).toBeFalsy()
    }
  }
})

const detailPages = [
  '/services/wedding-planning',
  '/gallery/wedding_planner',
  '/gallery/sfx-effects-entry',
  '/blog/royal-wedding-mandap-decoration-alsisar-mahal-rajasthan',
  '/faq/how-can-i-contact-balaji-events',
  '/invite',
  '/account'
] as const

for (const path of detailPages) {
  test(`detail ${path} has one h1`, async ({ page }) => {
    const response = await page.goto(path, { waitUntil: 'domcontentloaded' })
    expect(response?.ok() || response?.status() === 200).toBeTruthy()
    await expect(page.locator('h1')).toHaveCount(1)
  })
}
