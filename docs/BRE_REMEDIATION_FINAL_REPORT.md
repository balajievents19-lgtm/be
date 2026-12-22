# Balaji Royal Events — Remediation Final Report

**Date:** 23 December 2026  
**Repository:** `C:/laragon/www/be`  
**Branch / deployed commit:** `main` / `a2ce2a116d9ee2266255c73e14b0ed1702f9c2f9`  
**Production:** https://www.balajiroyalevents.com/  
**Application deploy run:** https://github.com/balajievents19-lgtm/be/actions/runs/51151323820 (`4413d7f7`)  
**Current production deploy run:** https://github.com/balajievents19-lgtm/be/actions/runs/51153042197 (`a2ce2a11`)  
**CI run:** https://github.com/balajievents19-lgtm/be/actions/runs/51153042131

This report closes the original 35 findings in `docs/BRE_FINAL_FINDINGS_REGISTER.csv`. Finding identities are unchanged. Unverified owner, account, or server items are not marked fixed.

## 1. Executive summary

The original audit corrections remain live. Room Allocation was completed, tested, and deployed after the owner authorized it. Production CMS content was preserved: gallery photos, packages, Google rating, testimonials, GA4, and Search Console token.

A clean GitHub checkout could not build the frontend because the leftover root Nuxt `tsconfig.json` pointed at gitignored `/.nuxt` files. That blocked the first Room Allocation deploys. After the root tsconfig was corrected, CI and Deploy production both succeeded for `4413d7f7`. Live unauthenticated `/api/room-events` now returns 401.

Owner-dependent content was not invented. Conflicting street addresses, unapproved package prices, unverified statistics, missing social URLs, empty gallery categories, missing founder/about photos, empty Google review texts, and disabled captcha still use honest public fallbacks.

## 2. All 35 findings and final status

| Finding ID | Final status |
|---|---|
| ULT-SEO-001 | FIXED_AND_VERIFIED |
| ULT-SEO-002 | FIXED_AND_VERIFIED |
| ULT-SEO-003 | FIXED_AND_VERIFIED |
| ULT-SEO-004 | EXTERNAL_ACCESS_PENDING |
| ULT-CNT-001 | SAFE_FALLBACK_IMPLEMENTED |
| ULT-CNT-002 | SAFE_FALLBACK_IMPLEMENTED |
| ULT-CNT-003 | SAFE_FALLBACK_IMPLEMENTED |
| ULT-CNT-004 | SAFE_FALLBACK_IMPLEMENTED |
| ULT-CNT-005 | SAFE_FALLBACK_IMPLEMENTED |
| ULT-CNT-006 | SAFE_FALLBACK_IMPLEMENTED |
| ULT-CNT-007 | SAFE_FALLBACK_IMPLEMENTED |
| ULT-CNT-008 | SAFE_FALLBACK_IMPLEMENTED |
| ULT-CNT-009 | SAFE_FALLBACK_IMPLEMENTED |
| ULT-CNT-010 | FIXED_AND_VERIFIED |
| ULT-CNT-011 | SAFE_FALLBACK_IMPLEMENTED |
| ULT-CNT-012 | FIXED_AND_VERIFIED |
| ULT-A11Y-001 | FIXED_AND_VERIFIED |
| ULT-A11Y-002 | FIXED_AND_VERIFIED |
| ULT-A11Y-003 | FIXED_AND_VERIFIED |
| ULT-FE-001 | FIXED_AND_VERIFIED |
| ULT-FE-002 | FIXED_AND_VERIFIED |
| ULT-FE-003 | FIXED_AND_VERIFIED |
| ULT-FE-004 | FIXED_AND_VERIFIED |
| ULT-SEC-001 | FIXED_AND_VERIFIED |
| ULT-SEC-002 | SAFE_FALLBACK_IMPLEMENTED |
| ULT-SEC-003 | SAFE_FALLBACK_IMPLEMENTED |
| ULT-PERF-001 | FIXED_AND_VERIFIED |
| ULT-AN-001 | EXTERNAL_ACCESS_PENDING |
| ULT-ADM-001 | EXTERNAL_ACCESS_PENDING |
| ULT-QA-001 | FIXED_AND_VERIFIED |
| ULT-INFRA-001 | EXTERNAL_ACCESS_PENDING |
| ULT-INFRA-002 | FIXED_AND_VERIFIED |
| ULT-WIP-001 | FIXED_AND_VERIFIED |
| ULT-CQ-001 | FIXED_AND_VERIFIED |
| BRE-SEO-003 | EXTERNAL_ACCESS_PENDING |

Finding-level evidence is in `docs/BRE_REMEDIATION_FINAL_REGISTER.csv`.

## 3. Local versus live

Production remained the source of truth for CMS records.

Preserved live content after deploy:

- Gallery: 14 categories, 30 photos. Empty categories still show Coming Soon.
- Packages: all three public packages still say Enquire for Pricing.
- Google Reviews: rating 4.9, count 26, review texts empty, Maps link present.
- Testimonials and homepage gallery items already published on production.
- Footer address `Jhunjhunu, Rajasthan, India`, phone `+91-9672155556`, email `balajievents19@gmail.com`.
- Social profile fields remain null. Footer does not publish generic network homepages.
- GA4 ID `G-Z7BBNY3S93` and Search Console verification meta remain present.

Local-only CMS differences, such as unpublished local package rupee labels or fewer local gallery photos, were not copied over production.

## 4. Room Allocation

Staff-only Room Allocation is deployed. Public Nuxt pages do not list guests.

Live checks on 23 December 2026:

- Unauthenticated `GET /api/room-events` → 401 `Unauthenticated.`
- `/admin/room-allocation` → 302 `/admin/login`
- `/admin/login` → 200 with Email and Password fields

WhatsApp Business API credentials are not configured. Staff get a manual `wa.me` fallback. The API returns `sent: false` and does not claim a message was delivered.

Details: `docs/BRE_ROOM_ALLOCATION_IMPLEMENTATION.md`.

## 5. Database and media safety

- Production `.env` was not overwritten.
- The local database was not imported.
- Deploy uses additive `php artisan migrate --force` only.
- Room Allocation migrations:
  - `2026_11_01_120000_create_room_allocation_tables`
  - `2026_12_23_001000_extend_room_allocation_guest_operations`
- `deploy/deploy.sh` writes a timestamped database dump and media archive before migrate and stops if either file is empty.
- GitHub job logs and the production shell were not available, so backup filenames and byte counts were not copied into this report.
- No `migrate:fresh`, `db:wipe`, truncate, or production record deletion was run.

## 6. Test results

Local run before the successful deploy:

- Laravel: 343/343
- Frontend lint, typecheck, production build: passed
- Frontend unit: 55/55 after the root tsconfig guard
- Playwright: 62/62, retries 0
- Room Allocation feature tests: 10/10 inside the Laravel suite

GitHub Actions for `4413d7f7`:

- `ci` run 51151324160: success
- `Deploy production` run 51151323820: success
- Laravel tests, frontend checks, and VPS deploy jobs all succeeded

The frontend CI production build now succeeds on a clean checkout. `frontend/tests/unit/rootTsconfig.test.ts` fails if the root tsconfig again uses solution-style `.nuxt` references.

## 7. Live URLs verified after `4413d7f7` and reconfirmed after `a2ce2a11`

| URL | Result |
|---|---|
| `/` | 200, one H1, canonical www, skip link, GA4, phone, email |
| `/about` `/services` `/gallery` `/packages` `/blog` `/faq` `/contact` | 200, one H1, meta description, canonical |
| `/blog/royal-wedding-mandap-decoration-alsisar-mahal-rajasthan` | 200, one H1 |
| `/blog/priya-ashishs-beautiful-mehndi-ceremony-in-rajasthan` | 200, one H1 |
| `/faq/how-can-i-contact-balaji-events` | 200, one H1, Khetri, no Jaipur |
| `/gallery/sfx-effects-entry` | 200, Coming Soon, one H1 |
| `/about/` | 301 `/about` |
| `/about/?utm=1` | 301 `/about?utm=1` |
| `/sitemap.xml` `/robots.txt` `/up` | 200 |
| `/api/home` `/api/settings` `/api/seo` `/api/seo/resolve?type=home` | 200 |
| `/api/service-packages` `/api/google-reviews` `/api/gallery/categories` | 200 |
| `/api/room-events` | 401 |
| `/admin/login` | 200 |
| `/admin/room-allocation` | 302 login |

`/api/seo` title remains the website title. Homepage resolve title remains the homepage title.

Contact enquiry submit without a customer session shows Login Required. No production enquiry record was created.

Live 320px homepage: Vendor, Invite, Registration, Login stay on one line. `Mobile number` is fully visible. WhatsApp does not cover Select Date.

## 8. Regression prevention

- Laravel audit regression tests
- Playwright smoke, SEO, packages, sitemap, robots, and room-events checks
- CI and deploy workflows run Laravel tests and frontend lint/typecheck/unit/build before VPS deploy
- Mapping: `docs/BRE_REGRESSION_TEST_MAPPING.csv`
- Backup and rollback: `docs/BRE_BACKUP_AND_ROLLBACK.md`

Known defects are now gated. New defects can still occur.

## 9. Owner-input dependencies

1. Official street address. Public fallback remains `Jhunjhunu, Rajasthan, India`.
2. Official social profile URLs, if they exist.
3. Approved package prices.
4. Genuine photographs for empty gallery categories.
5. Authorized founder and optional About photographs.
6. Confirmation of homepage statistics.
7. Whether Jaipur should be claimed.
8. Captcha enablement and Turnstile keys.
9. Consent-banner / legal decision.
10. Staging admin credentials for Filament CRUD, including Room Allocation screens.

## 10. External-access dependencies

- Nginx one-hop HTTP apex redirect, only if authorized.
- Google Places review texts.
- GA4 Realtime / DebugView.
- Search Console property confirmation.
- Production shell for backup file listing, restore test, logs, queue, disk, and database health.

## 11. Remaining genuine blockers

No executable public-site defect from the original 35 remains blocked. Remaining open items need owner content, private account access, or authorized server access.

Live Filament create/edit was not exercised. WhatsApp Business sending was not claimed.

## 12. Rollback

1. Previous production line before this Room Allocation deploy: `32bb1a8c` / later remediation commits on `main`.
2. Restore the chosen SHA and re-run `deploy/deploy.sh`.
3. Do not wipe the production database.
4. If Room Allocation tables must be removed, restore the matching pre-migrate dump. Do not truncate unrelated CMS tables.
5. See `docs/BRE_BACKUP_AND_ROLLBACK.md`.
