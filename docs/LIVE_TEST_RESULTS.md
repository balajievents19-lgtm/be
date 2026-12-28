# Balaji Royal Events — Live test results

**Date:** 28 December 2026  
**Application baseline:** `1998588f7dff1fb1807fad8cade8a6d508f84a1e`  
**Production deploy this cycle:** docs-only `81ec8055` succeeded; post-deploy homepage/contact/packages/`/up`/sitemap/robots returned 200

Unrun tests are not marked passed.

## Local / CI-equivalent

| Suite | Result |
|---|---|
| Laravel `php artisan test --compact` | 373 passed, 2446 assertions |
| Frontend lint `pnpm run lint` | passed |
| Frontend typecheck `pnpm run typecheck` | passed |
| Frontend unit tests | 64 passed |
| Frontend production build | passed |
| GitHub CI for `1998588f` | https://github.com/balajievents19-lgtm/be/actions/runs/51796018746 — success |

## Live Playwright against https://www.balajiroyalevents.com/

Command: `PLAYWRIGHT_BASE_URL=https://www.balajiroyalevents.com PLAYWRIGHT_API_BASE=https://www.balajiroyalevents.com playwright test`

Desktop Chromium + Pixel 5: **74 passed**.

Covered:

- smoke render, one H1, meta description
- guest contact and homepage enquiry without login
- mocked successful enquiry → exactly one `generate_lead` without PII
- mocked failed enquiry → zero `generate_lead`
- phone and WhatsApp conversion events
- sitemap and robots
- branded 404
- trailing-slash canonical redirect
- tablet overflow
- packages enquiry workflow
- room-events API remains unreadable

Playwright intercepted `POST /api/contact` for the conversion tests. No production CRM row was created.

## Live HTTP / API / browser

| Check | Result |
|---|---|
| Public pages listed in the audit | 200 |
| Sitemap crawl | 49/49 success |
| Invalid contact API | 422 |
| Contact empty submit | client validation messages shown |
| Package query prefill | subject `Package Enquiry: Royal Wedding Package ( Alsisar )` |
| Login dialog | opened with identifier and password fields |
| Reset password labels | present |
| GA4 id on homepage and contact | `G-Z7BBNY3S93` |
| Live `generate_lead` asset | `/_nuxt/KlQ8-4we.js` |

## Not run or not available

- Successful production enquiry save
- Admin Filament CRUD
- Customer login with a real account
- Password-reset email delivery
- GA4 DebugView / Realtime / Key events
- Search Console coverage and queries
- Field Core Web Vitals
- Live VPS git SHA, backup listing, isolated restore
- Production application logs
