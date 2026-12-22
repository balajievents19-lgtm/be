# Balaji Royal Events — Remediation Final Report

**Date:** 22 December 2026  
**Repository:** `C:/laragon/www/be`  
**Branch / deployed commit:** `main` / `818ea316`  
**Production:** https://www.balajiroyalevents.com/  
**Recovery point:** `recovery/pre-remediation-dc1d569c` at `dc1d569c`

This report closes the 35 findings in `docs/BRE_FINAL_FINDINGS_REGISTER.csv`. Unverified owner, account, or server items are not marked fixed.

## 1. Executive summary

Safe technical defects were corrected, tested, deployed, and rechecked on the live site. Owner-dependent content was not invented. Conflicting street addresses, unapproved package prices, unverified statistics, missing social URLs, empty gallery categories, missing founder/about photos, empty Google review texts, and disabled captcha now use honest public fallbacks.

GitHub Actions CI and Deploy production both succeeded for `818ea316`. Live `/api/room-events` remains 404. Room Allocation files remain untracked and were not deployed. Nginx, DNS, and SSL were not changed. HTTP apex still uses two hops.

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

## 3. All changes made

- Split website and homepage SEO cache keys and invalidation.
- One H1 on blog and FAQ detail pages.
- 301 trailing-slash URLs to the canonical path, query string preserved.
- City-level public address while street addresses conflict.
- Social URL sanitizing and hidden empty profiles.
- Google review texts omitted when empty; rating, count, and Maps link remain.
- Inconsistent or missing package prices shown as Enquire for Pricing, with admin validation.
- Empty gallery categories keep Coming Soon; homepage lists only categories with photos.
- Text-led founder and about layouts when photos are missing.
- Unverified homepage statistics unpublished; non-numeric brand line shown.
- Gallery item 36 title prefix removed.
- Unconfirmed Jaipur service claim neutralized to Khetri.
- SFX description comma spacing corrected.
- Accessible labels on reset-password, login, and account security fields.
- Packages skip-link focus styling aligned.
- Homepage FAQ failure state made reachable.
- WhatsApp float, mobile placeholder, and 320px top bar corrected.
- CSP Report-Only added; captcha left disabled; privacy page documents DNT/GPC.
- Production checklist updated for protected media.
- Unused `frontend/app/data/home.ts` removed.

## 4. Exact files created

- `backend/app/Support/PackagePrice.php`
- `backend/app/Support/PublicNap.php`
- `backend/app/Support/PublicSocialUrl.php`
- `backend/database/migrations/2026_12_22_221000_correct_public_copy_audit_findings.php`
- `backend/tests/Feature/Api/ServicePackageApiTest.php`
- `backend/tests/Unit/PublicNapTest.php`
- `frontend/server/middleware/trailing-slash.ts`
- `frontend/tests/unit/faqPreviewState.test.ts`
- `docs/BRE_REMEDIATION_FINAL_REGISTER.csv`
- `docs/BRE_REMEDIATION_FINAL_REPORT.md`

## 5. Exact files modified

- `backend/PRODUCTION_CHECKLIST.md`
- `backend/app/Filament/Resources/ServicePackages/Schemas/ServicePackageForm.php`
- `backend/app/Filament/Resources/Settings/Schemas/SettingForm.php`
- `backend/app/Http/Controllers/Api/HomeController.php`
- `backend/app/Http/Controllers/Api/SeoController.php`
- `backend/app/Http/Middleware/SecurityHeaders.php`
- `backend/app/Http/Resources/Api/GalleryCategoryResource.php`
- `backend/app/Http/Resources/Api/GalleryItemResource.php`
- `backend/app/Http/Resources/Api/OfficeLocationResource.php`
- `backend/app/Http/Resources/Api/ServicePackageResource.php`
- `backend/app/Http/Resources/Api/SettingResource.php`
- `backend/app/Services/Google/GoogleReviewsService.php`
- `backend/app/Services/Seo/SchemaBuilder.php`
- `backend/app/Services/Seo/SeoService.php`
- `backend/app/Support/Brand.php`
- `backend/app/Support/ContentCache.php`
- `backend/config/seo.php`
- `backend/tests/Feature/Api/GoogleReviewsApiTest.php`
- `backend/tests/Feature/Api/HomeApiTest.php`
- `backend/tests/Feature/Api/SeoApiTest.php`
- `backend/tests/Feature/Api/SettingsApiTest.php`
- `backend/tests/Feature/ProductionSecurityTest.php`
- `backend/tests/Unit/BrandTest.php`
- `frontend/app/components/auth/LoginModal.vue`
- `frontend/app/components/auth/RegisterModal.vue`
- `frontend/app/components/home/FaqPreview.vue`
- `frontend/app/components/home/Gallery.vue`
- `frontend/app/components/home/HeroSearch.vue`
- `frontend/app/components/home/Stats.vue`
- `frontend/app/components/layout/AppTopBar.vue`
- `frontend/app/components/layout/WhatsAppFloat.vue`
- `frontend/app/pages/about.vue`
- `frontend/app/pages/account.vue`
- `frontend/app/pages/blog/[slug].vue`
- `frontend/app/pages/faq/[slug].vue`
- `frontend/app/pages/gallery/[slug].vue`
- `frontend/app/pages/gallery/index.vue`
- `frontend/app/pages/packages.vue`
- `frontend/app/pages/privacy-policy.vue`
- `frontend/app/pages/reset-password.vue`
- `frontend/e2e/smoke.spec.ts`
- `frontend/nuxt.config.ts`

Deleted: `frontend/app/data/home.ts`

## 6. Database changes

Production migration `2026_12_22_221000_correct_public_copy_audit_findings` ran through `deploy/deploy.sh` (`php artisan migrate --force`).

- Stripped a leading `Title:` from matching gallery item titles.
- Normalized comma spacing on the SFX category description.
- Replaced the contact FAQ Jaipur phrase with Khetri.

No records were deleted. Package prices, street addresses, statistics rows, and gallery categories were not overwritten with guessed values. `down()` does not reverse the copy corrections.

## 7. Migrations

- Applied: `2026_12_22_221000_correct_public_copy_audit_findings`
- Not applied / not committed: `2026_11_01_120000_create_room_allocation_tables.php`

## 8. API changes

- `/api/seo` uses `api.content.seo.website`.
- `/api/seo/resolve?type=home` still uses `api.content.seo.home`.
- Settings and office public address use the city fallback on conflict.
- Social URLs are sanitized.
- Package `price_label` / `price_amount` are consistent or enquiry-only.
- Gallery titles drop a leading `Title:` prefix.
- Gallery category descriptions get readable comma spacing.
- Home statistics are omitted unless `PUBLIC_STATISTICS_VERIFIED=true`.
- Homepage gallery categories require `items_count > 0`.
- Google reviews omit empty texts and include `reviews_available`.

## 9. Admin changes

- Package form validates that price label and amount agree.
- Settings social fields tell editors to enter full profile URLs.
- Live Filament CRUD was not exercised.

## 10. Security changes

- `Content-Security-Policy-Report-Only` is live on public HTML and API responses.
- CSP is not enforced.
- HSTS remains `max-age=31536000; includeSubDomains`.
- Captcha remains disabled.
- `/storage/` remains 404.
- `/api/room-events` remains 404.

## 11. SEO changes

Live after deploy:

- `/api/seo` title: `Balaji Royal Events | Wedding & Event Management in Rajasthan`
- Homepage resolve title: `Wedding Planner, Tent House & Event Decoration in Jhunjhunu | Balaji Royal Events`
- Homepage schema includes `BreadcrumbList` and `FAQPage`; website SEO does not.
- Homepage HTML title is the homepage title.
- Blog and FAQ details have one H1.
- `/about/` 301s to `/about`.
- Canonical host remains `https://www.balajiroyalevents.com`.
- Search Console verification meta remains present.

## 12. Performance measurements before and after

Audit crawl samples: gallery 6113 ms, tent-mandap 8390 ms, contact 3176 ms.

Live HTML after deploy, three repeats, milliseconds:

| URL | Times |
|---|---|
| `/gallery` | 520, 419, 458 |
| `/services/tent-mandap-venue-setup` | 557, 466, 496 |
| `/contact` | 432, 471, 429 |
| `/careers` | 423, 489, 1057 |
| `/services/stage-lighting-led` | 594, 452, 439 |
| `/faq` | 568, 1007, 448 |
| `/` | 491, 488, 474 |

Lighthouse and field Core Web Vitals were not measured. Local Windows preview timings were slower and are not used as production evidence.

## 13. Accessibility results

- Reset-password live HTML contains visible labels.
- Login modal source has visible labels.
- Account security labels are in deployed source. A logged-in live session was not opened.
- Packages skip link includes `outline-offset-2`.
- Live pages in the inventory crawl returned one H1, except Laravel `/up`.

## 14. Mobile verification results

Live 320px homepage screenshot:

- Top bar: Vendor, Invite, Registration, Login on one line.
- Placeholder `Mobile number` fully visible.
- Select Date fully visible.
- WhatsApp button does not cover Select Date.

Local 320px and 375px checks matched the same layout. Real iPhone/Android hardware was not used.

## 15. Test results

Executed:

- `php artisan test --compact`: 323 passed.
- Frontend unit tests: 51 passed.
- `pnpm lint`: passed.
- `pnpm typecheck`: passed.
- `pnpm build`: passed.
- Playwright desktop + mobile: 50 unique tests passed after a serial run and a rerun of three load-related failures.
- GitHub Actions `ci` for `818ea316`: success.
- GitHub Actions `Deploy production` run 72: success.

Not executed:

- Lighthouse
- Field Core Web Vitals
- GA4 Realtime / DebugView
- Search Console property UI
- Live Filament CRUD
- Production backup restore
- Real-device mobile lab

## 16. Production deployment details

- Commit `818ea316` pushed to `origin/main`.
- Deploy workflow: https://github.com/balajievents19-lgtm/be/actions/runs/51122649127
- Deploy script: `deploy/deploy.sh`
- Safe migration ran. No `migrate:fresh`, `db:wipe`, or truncate.
- Room Allocation was not in the commit.
- Nginx, DNS, and SSL were not edited.

## 17. URLs verified

The 73 inventory URLs were requested after deploy. Public pages returned 200 with one H1. Missing blog, FAQ, gallery, and service URLs returned branded 404. `/admin` redirected to `/admin/login`. `/storage/` returned 404. `/up`, `/sitemap.xml`, and `/robots.txt` returned 200. `/api/room-events` returned 404.

Also verified:

- `/about/?utm=1` → 301 `/about?utm=1`
- HTTP apex → HTTPS apex → HTTPS www
- HTTPS apex → HTTPS www

## 18. Owner information still required

One consolidated request:

1. Official street address. Current public fallback is `Jhunjhunu, Rajasthan, India`. CMS still stores both `Golai Mod, Road No.3, Near JM Bajaj Bike Agency, Jhunjhunu` and `Ward No.22, Near JM Bajaj Bike Agency, Jhunjhunu, 333001`.
2. Official social profile URLs, only if they exist. Example: a full Instagram profile URL, not `https://instagram.com`.
3. Approved package prices for Royal Wedding Package (Alsisar), Heritage Wedding Package – Mandawa, and Wedding & Event Package – Jhunjhunu. Until then the site shows Enquire for Pricing.
4. Genuine photographs for SFX Effects, Photography, Catering, Hospitality, Makeup, Corporate Event, and Invites & Gifts.
5. Authorized founder photograph for the published team record.
6. Optional genuine About photograph.
7. Confirmation or replacement of 2000+ Weddings Planned, 120+ Destination Events, 1200+ Happy Families, 8+ Years of Experience.
8. Whether Jaipur should be claimed as a service area.
9. Whether Google Places should return review texts, or acceptance of rating/count/Maps only.
10. Captcha enablement decision plus Turnstile site key and secret if yes.
11. GA4 Realtime/DebugView confirmation and Search Console property confirmation.
12. Staging admin credentials, plus backup schedule, last successful backup, restore-test evidence, and log/monitoring access.

Do not send invented testimonials, ratings, team identities, package inclusions, stock photos, or a guessed street address.

## 19. External access still required

- Nginx/server access, only if the owner authorizes a one-hop HTTP apex redirect.
- Google Places / Business account if review texts should appear.
- Turnstile keys if captcha should be enabled.
- GA4 and Search Console accounts.
- Staging or production admin login.
- Production shell for backups, restore, logs, queue, disk, and database health.

## 20. Rollback information

1. Recovery branch: `recovery/pre-remediation-dc1d569c` (`dc1d569c`).
2. Previous production commit before this deploy: `dc1d569c`.
3. To roll back application code: restore that SHA on the server and re-run `deploy/deploy.sh`.
4. Do not wipe the production database.
5. The copy-correction migration does not auto-reverse. Title, SFX spacing, and FAQ wording would need a manual CMS edit if a content rollback is required.
6. CSP is Report-Only, so rollback of enforcement is not required.

## Historical revalidation

After deploy, live checks still showed:

- Official phone `+91-9672155556`
- Canonical www host
- Search Console verification meta
- HSTS
- Branded 404
- `/up` 200
- `/storage/` 404
- GA4 ID `G-Z7BBNY3S93` in settings

These historical items were rechecked as live public behavior. Admin-only historical items were not re-exercised without credentials.
