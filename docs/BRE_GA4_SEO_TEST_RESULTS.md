# Balaji Royal Events — GA4 and SEO test results

**Date:** 25 December 2026  
**Verified production commit:** `f1b6ab234eca9316d6d885f02e51888a41a84548`

## Local / CI

| Suite | Result |
|---|---|
| Laravel `php artisan test` | 373 passed |
| Laravel `SeoApiTest` | 16 passed |
| Frontend lint | passed |
| Frontend typecheck | passed |
| Frontend unit tests | 64 passed |
| Frontend production build | passed |
| GitHub CI `706a71e5` | https://github.com/balajievents19-lgtm/be/actions/runs/51794076107 — success |
| GitHub CI `f1b6ab23` | https://github.com/balajievents19-lgtm/be/actions/runs/51795326094 — success |

## Live Playwright against https://www.balajiroyalevents.com/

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

## Live HTML / API

- Priority titles, descriptions, H1s, and canonicals match `docs/BRE_SEO_PAGE_BY_PAGE.md`
- GA4 id `G-Z7BBNY3S93` remains on public pages
- NAP remains Jhunjhunu, Rajasthan, India / +91-9672155556 / balajievents19@gmail.com
- Service schema includes the expanded `areaServed` list

## Not run or not available

- GA4 DebugView and Realtime
- Search Console coverage and query reports
- Field Core Web Vitals
- Fresh Lighthouse / PageSpeed (Insights API returned 429; Lighthouse is not installed in the frontend package)
- A real production enquiry save
