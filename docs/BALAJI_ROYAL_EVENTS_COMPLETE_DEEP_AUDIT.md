# Balaji Royal Events — Complete Deep Audit

**Project:** Balaji Royal Events  
**Production:** https://www.balajiroyalevents.com/  
**Audit date:** 22 December 2026  
**Audit type:** Read-only technical and functional audit  
**Local Git HEAD:** `aeee96e9` (`Polish Analytics dashboard cards and unavailable location labels.`)  
**Scope restriction:** Fageriya was not inspected, accessed, modified, or deployed.  
**Change policy:** No application source, database records, migrations, production settings, or deployments were changed. This report is the only file written for the audit.

Evidence labels used throughout:

- **CONFIRMED:** Observed in source, live HTTP, browser, or automated tests.
- **POTENTIAL RISK:** Code or configuration could cause harm, but live exploitation or production impact was not demonstrated.
- **NOT VERIFIED:** The check required credentials, owner access, production shell/logs, GA4 property access, or a write that this audit refused to perform.

---

## 1. Executive Summary

Balaji Royal Events is a live Nuxt 4 public website backed by Laravel 13 APIs and a Filament 4 admin panel. Public pages, core CMS APIs, HTTPS on the `www` host, sitemap/robots, customer login gating, CSRF on stateful POSTs, and both GA4 and first-party analytics collection were observed working on production.

The site is **not fully ready**. The highest-impact confirmed defects are:

1. Both published blog posts emit canonical and Open Graph URLs on `https://balajieventjjn.com/...`, a hostname that did not resolve during this audit.
2. Homepage Events Overview cards link to `/services/birthday-celebration` and `/services/corporate-events`, both of which return HTTP 404.
3. The apex host `https://balajiroyalevents.com/` serves the full site with HTTP 200 and does not redirect to `www`.
4. Public name/address/phone data is inconsistent across settings, office location, FAQ, footer, and structured data.
5. Google Search Console verification is empty, and no `google-site-verification` meta tag is present.

Automated tests passed: Laravel PHPUnit **311/311**, frontend unit tests **49/49**. Live admin Create/Read/Update/Delete workflows were **NOT VERIFIED** because no admin credentials were used. GA4 Realtime in the Google Analytics property was **NOT VERIFIED**.

**Final readiness score: 68 / 100.** Methodology is in section 20.

---

## 2. Complete Module Inventory

### 2.1 Repository layout

| Area | Path | Role |
|---|---|---|
| Public frontend | `frontend/` | Nuxt 4, Nuxt UI 4, Vue 3, Tailwind 4 |
| API and admin | `backend/` | Laravel 13, Filament 4, Sanctum, Spatie Permission |
| Deploy scripts | `deploy/` | Production deploy helpers |
| Docs | `docs/` | Project documentation |
| CI | `.github/workflows/ci.yml`, `.github/workflows/deploy-production.yml` | Validate and deploy `main` |

Untracked local work present at audit start and preserved: Room Allocation PHP/migration files, `deploy/tmp-*` scripts, `frontend/.lighthouse-tmp/`, `mobile/qa-home.png`. Room Allocation is **not** part of committed HEAD `aeee96e9` and was not observed on production.

### 2.2 Frontend modules

**Pages (24):** `/`, `/about`, `/services`, `/services/[slug]`, `/packages`, `/gallery`, `/gallery/[slug]`, `/blog`, `/blog/[slug]`, `/faq`, `/faq/[slug]`, `/contact`, `/media`, `/events`, `/privacy-policy`, `/terms`, `/careers`, `/vendor`, `/invite`, `/login`, `/register`, `/forgot-password`, `/reset-password`, `/account`.

**Layouts / middleware:** `frontend/app/layouts` has 0 files. `frontend/app/middleware` does not exist. Pages compose `LayoutAppHeader` and `HomeFooter` directly.

**Plugins:** `google-analytics.client.ts`, `first-party-analytics.client.ts`, `image-protection.client.ts`.

**Composables (19):** `useSettings`, `useHome`, `useNavigation`, `usePageSeo`, `useServices`, `usePackages`, `useGallery`, `useBlog`, `useFaqs`, `useEventTypes`, `useEventOverviews`, `useExternalMedia`, `usePublicForms`, `useCustomerAuth`, `useLaravelApi`, `useApiBase`, `useSanitizedHtml`, `useLatestUpdates`, `useSwiperAfterHydrate`.

**Integrations:** Laravel `/api`, Sanctum CSRF cookie, protected media URLs, Google Maps embed, WhatsApp `wa.me`, YouTube/Instagram external media, GA4 `gtag.js`.

### 2.3 Backend modules

**Public GET APIs:** home, navigation, hero-slides, settings, seo, seo/resolve, services, service-categories, service-packages, gallery, gallery categories, blog, faqs, event-overviews, event-types, external-media, testimonials, google-reviews, geo reverse/search.

**Public POST APIs:** contact, newsletter, analytics/collect.

**Customer auth:** register, login, logout, me, forgot/reset password, email verify/resend, OAuth, sessions, social accounts, change password/email/mobile.

**Staff content API:** gallery and external-media moderation endpoints under `/api/staff-content`.

**Admin analytics API:** `/api/admin/analytics/*` requires `auth`.

**Web routes:** `/sitemap.xml`, `/robots.txt`, `/protected-media/{token}`, `/admin/preview/{token}`, gated `/storage/{path}`, estimate PDF.

**Cross-cutting:** `SecurityHeaders`, Sanctum stateful API, `ContentCache` TTL 300s, protected media tokens, Spatie RBAC via `AdminModules`.

### 2.4 Filament admin modules

**Navigation groups observed in source:** Website (clusters), CRM, Users, Analytics.

**Clusters:** Home, Header, Slider, About, Services, Packages, Gallery, Blog, FAQ, Client Stories, Contact, Footer, Brand, SEO.

**Resources (31):** Estimates, Estimate Catalogue Items, Staff Posts, Gallery Videos, Blog Posts, External Media, Gallery Items, Services, Customers, Event Types, Contact Inquiries, FAQ Categories, FAQs, Gallery Categories, Hero Slides, Service Packages, Testimonials, Users, Client Story Videos, Blog Categories, Client Reviews, Event Overviews, Navigation Items, Newsletter Subscribers, Service Categories, Settings, Statistics, Team Members, Office Locations, Redirects, CTA Sections.

**Pages:** Dashboard, Access Not Assigned, Media Approvals, Analytics Home/Live Visitors/Website Overview/Visitor Reports, plus cluster setting pages including Manage Service Pricing, Manage Google Reviews, homepage/brand/SEO managers.

**Widgets:** `ContentStatsOverview`, `QuickActionsWidget`.

**Relation managers:** none found under `backend/app/Filament`.

---

## 3. All Inspected Pages and Routes

### 3.1 Production public pages

| Route | HTTP | Title observed | Notes |
|---|---|---|---|
| `/` | 200 | Wedding Planner, Tent House & Event Decoration in Jhunjhunu \| Balaji Royal Events | Browser journey completed |
| `/about` | 200 | About Us \| Balaji Royal Events | Browser journey completed |
| `/services` | 200 | Services \| Balaji Royal Events | HTTP + SEO extract |
| `/services/wedding-planning` | 200 | Wedding Planner in Jhunjhunu, Mandawa & Alsisar \| Balaji Royal Events | Detail SEO OK |
| `/services/birthday-celebration` | 404 | 404 - Service not found | Linked from homepage |
| `/services/corporate-events` | 404 | 404 - Service not found | Linked from homepage |
| `/packages` | 200 | Packages \| Balaji Royal Events | Browser journey completed |
| `/gallery` | 200 | Gallery \| Balaji Royal Events | Browser journey completed |
| `/gallery/wedding_planner` | 200 | Wedding Planner Gallery \| Balaji Royal Events | Category SEO OK |
| `/blog` | 200 | Blog \| Balaji Royal Events | SPA navigation observed |
| `/blog/royal-wedding-mandap-decoration-alsisar-mahal-rajasthan` | 200 | Royal Wedding Mandap Decoration at Alsisar Mahal \| Balaji Royal Events | Canonical host wrong |
| `/blog/priya-ashishs-beautiful-mehndi-ceremony-in-rajasthan` | 200 | observed via SEO API | Canonical host and slug wrong |
| `/blog/this-post-does-not-exist` | 404 | 404 - Blog post not found | Default Nuxt 404 |
| `/faq` | 200 | FAQ’s \| Balaji Royal Events | Browser journey completed |
| `/faq/how-can-i-contact-balaji-events` | 200 | Contact Balaji Royal Events \| Wedding & Event Planner | Live FAQ content |
| `/contact` | 200 | Contact Us \| Balaji Royal Events | Guest submit blocked pending login |
| `/media` | 200 | Videos & Media \| Balaji Royal Events | HTTP + SEO extract |
| `/events` | 200 | Events \| Balaji Royal Events | HTTP + SEO extract |
| `/privacy-policy` | 200 | Privacy Policy \| Balaji Royal Events | HTTP + SEO extract |
| `/terms` | 200 | Terms & Conditions \| Balaji Royal Events | HTTP + SEO extract |
| `/careers` | 200 | Careers \| Balaji Royal Events | No robots meta, no JSON-LD |
| `/vendor` | 200 | Become a Vendor \| Balaji Royal Events | Public roadmap copy |
| `/invite` | 200 | Invite Friends \| Balaji Royal Events | No robots meta, no JSON-LD |
| `/login` | 200 | Login \| Balaji Royal Events | `noindex, nofollow` |
| `/register` | 200 | Registration \| Balaji Royal Events | `noindex, nofollow` |
| `/forgot-password` | 200 | Forgot Password \| Balaji Royal Events | `noindex, nofollow` |
| `/account` | 200 | My Account \| Balaji Royal Events | Unauthenticated HTML still 200 |
| `/reset-password` | not browser-tested | source sets noindex | NOT VERIFIED live |
| `/this-page-should-404` | 404 | 404 - Page not found | Default Nuxt error UI |
| `/admin/login` | 200 | Login - Balaji Royal Events | Sign-in form rendered |
| `/admin/analytics/live-visitors` | 302 | — | Unauthenticated redirect |
| `/sitemap.xml` | 200 | — | 46 URLs |
| `/robots.txt` | 200 | — | Disallows admin/auth paths |
| `/up` | 404 | Nuxt 404 HTML | Laravel health route not publicly reachable |

### 3.2 Production APIs inspected

`/api/home`, `/api/settings`, `/api/seo`, `/api/seo/resolve`, `/api/navigation`, `/api/services`, `/api/gallery`, `/api/gallery/categories`, `/api/blog`, `/api/faqs`, `/api/testimonials`, `/api/google-reviews`, `/api/event-overviews`, `/api/service-packages` all returned 200.

Unauthenticated `/api/admin/analytics/live`, `/api/customer/me`, and `POST /api/staff-content/gallery-items` returned 401.

### 3.3 Host and protocol checks

| Request | Result |
|---|---|
| `http://www.balajiroyalevents.com/` | 301 to `https://www.balajiroyalevents.com/` |
| `https://www.balajiroyalevents.com/` | 200 |
| `http://balajiroyalevents.com/` | 301 to `https://balajiroyalevents.com/` |
| `https://balajiroyalevents.com/` | 200, no redirect to www |
| `https://balajieventjjn.com/` | DNS resolution failed |

---

## 4. Admin Panel Audit Matrix

Live authenticated CRUD was **NOT VERIFIED**. The matrix below is from source inspection plus unauthenticated production gates.

| Module | Nav | Create | Read | Update | Delete | Validation / notes | Live CRUD |
|---|---|---|---|---|---|---|---|
| Dashboard | Yes | n/a | Source widgets exist | n/a | n/a | Stats widget hidden from restricted staff | NOT VERIFIED |
| Hero slides | Cluster | Yes | Yes | Yes | Yes | Source resource present | NOT VERIFIED |
| Services | Cluster | Yes | Yes | Yes | Yes | Public 10 services live | NOT VERIFIED |
| Service pricing page | Cluster | Placeholder | Placeholder | Placeholder | n/a | `ManageServicePricing.php` only points to Packages | NOT VERIFIED |
| Packages | Cluster | Yes | Yes | Yes | Yes | 3 live packages; one has no price label | NOT VERIFIED |
| Gallery items | Cluster | Yes | Yes | Yes | Yes | FileUpload for images | NOT VERIFIED |
| Gallery videos (legacy) | Hidden | Routes remain | Routes remain | Routes remain | Routes remain | `shouldRegisterNavigation = false` | NOT VERIFIED |
| Gallery categories | Cluster | Yes | Yes | Yes | Yes | 14 live categories; several empty | NOT VERIFIED |
| External media | Cluster | Yes | Yes | Yes | Yes | Homepage shows 3 items | NOT VERIFIED |
| Media Approvals | Website | n/a | Pending lists | Approve/Reject | n/a | Gallery reject requires reason; external reject does not | NOT VERIFIED |
| Blog posts / categories | Cluster | Yes | Yes | Yes | Yes | 2 live posts; stored canonicals wrong | NOT VERIFIED |
| FAQs / categories | Cluster | Yes | Yes | Yes | Yes | 8 live FAQs | NOT VERIFIED |
| Testimonials / reviews / stories | Cluster | Yes | Yes | Yes | Yes | Three resources share `Testimonial` with type scopes | NOT VERIFIED |
| Contact inquiries | CRM | No public create in admin | List/view | Status fields in source | Source present | Public form requires customer login | NOT VERIFIED |
| Customers | CRM | Disabled | List only | No edit page | No delete page | `CustomerResource` pages = index only | NOT VERIFIED |
| Newsletter | CRM | Disabled | List only | No edit/unsubscribe UI in resource pages | No delete page | Public subscribe can reactivate | NOT VERIFIED |
| Estimates / catalogue | CRM | Yes | Yes | Yes | Yes | PDF route exists | NOT VERIFIED |
| Users / roles | Users | Yes | Yes | Yes | Yes | Panel access also depends on `User::canAccessPanel` | NOT VERIFIED |
| Settings resource | Hidden | Hidden | Hidden | Cluster pages used | n/a | Settings resource navigation off | NOT VERIFIED |
| SEO / robots / sitemap pages | Cluster | n/a | Source pages exist | Source pages exist | n/a | Live GSC field empty | NOT VERIFIED |
| Redirects | Cluster | Yes | Yes | Yes | Yes | Live redirect behaviour for apex not implemented at HTTP host layer | NOT VERIFIED |
| Team members | Cluster | Yes | Yes | Yes | Yes | `/api/home` hardcodes `team_members` to `[]` | NOT VERIFIED |
| Office locations | Cluster | Yes | Yes | Yes | Yes | Live office address/phone differ from contact settings | NOT VERIFIED |
| Statistics | Cluster | Yes | Yes | Yes | Yes | Homepage shows CMS stats | NOT VERIFIED |
| Analytics pages | Analytics | n/a | Source pages exist | n/a | n/a | Unauthenticated page 302; API 401 | NOT VERIFIED |
| Google reviews manager | Contact cluster | n/a | Source page exists | Refresh action in source | n/a | Live rating 4.9 / 26, review texts empty | NOT VERIFIED |

Non-functional or incomplete admin surfaces confirmed in source:

- `backend/app/Filament/Pages/Services/ManageServicePricing.php` is a help placeholder.
- `backend/app/Filament/Pages/Home/ManageFeaturedGallerySection.php` tells editors to toggle “Show on Homepage”, but homepage gallery renders categories, and `/api/home` returns `featured_gallery: []`.

---

## 5. Frontend Audit

### 5.1 What worked in browser

- Homepage rendered hero, stats, services, events overview, gallery categories, media, Google rating, testimonials, FAQ preview, blog, footer, WhatsApp.
- Skip link, header nav, and footer nav were present.
- Guest hero enquiry showed “Login Required”.
- Guest contact submit showed “Login Required. Please login first to continue.”
- Gallery, packages, about, contact, FAQ, blog listing rendered.
- Unknown URL and missing service slug returned branded-enough Nuxt 404 with “Go back home”.

### 5.2 Confirmed frontend defects

See BRE-FE-001 through BRE-FE-009 in sections 16 and 17.

### 5.3 Accessibility

- Public pages inspected have one H1.
- Login modal fields use visually hidden labels.
- Register modal inputs use placeholders only (`frontend/app/components/auth/RegisterModal.vue`).
- Hero name/mobile fields have `aria-label`.
- Three gallery API items have empty `alt_text`; titles exist as fallback candidates, but explicit alt is missing.

### 5.4 Loading, empty, error states

- Homepage sections have pending/failed props in source.
- Blog detail failure path is unreachable because missing post throws 404 first.
- Gallery category failure copy says the category “could not be found”, including non-404 API failures.
- Empty gallery categories display “Photos not added yet” on `/gallery`.

### 5.5 Hydration and console

Full console-log capture across every route was **NOT VERIFIED**. Homepage browser evaluation reached `document.readyState === "complete"`. No hydration failure was observed on the journeys that were opened.

### 5.6 Responsiveness

Desktop journeys were completed. A 390×844 device metrics override was applied briefly, then cleared. A full mobile visual pass of every page was **NOT VERIFIED**.

---

## 6. Backend and API Audit

### 6.1 Observed healthy behaviour

- Public content APIs returned 200 with CMS payloads.
- Stateful POSTs to contact, newsletter, analytics collect, and customer login without CSRF returned **419 CSRF token mismatch**.
- Session cookies from `/sanctum/csrf-cookie` were `Secure`, session cookie `HttpOnly`, SameSite present.
- CORS with `Origin: https://evil.example` did not reflect that origin.
- `.env` and `/storage/../.env` returned 404 HTML.
- Admin analytics and customer `/me` rejected unauthenticated callers.

### 6.2 Confirmed backend defects

- Newsletter `updateOrCreate` always writes `status = Active` (`NewsletterController.php`).
- `/api/home` hardcodes `featured_gallery` and `team_members` to empty collections (`HomeController.php` lines 278 and 289).
- Blog SEO uses stored `canonical_url` when present (`SeoService::forBlogPost`).
- Staff gallery API accepts free-form `image` string (`StaffContentController.php`).
- Staff reject endpoints accept unbounded `notes`.

### 6.3 Authorization

- Customer enquiry APIs overwrite identity from the authenticated customer.
- `User::canAccessPanel()` allows any user with a role even if the email is not on `ADMIN_EMAILS`.
- `StaffPostResource::getRecordRouteBindingEloquentQuery()` returns the unscoped parent query.

Live staff-to-staff record access was **NOT VERIFIED**.

### 6.4 Validation and throttles

Dedicated throttles exist for contact, newsletter, analytics, geo, and customer auth. `change-password`, `change-email`, and `change-mobile` rely on the default `api` limiter only. Captcha support exists in `backend/config/captcha.php` and is disabled unless `CAPTCHA_ENABLED=true`. Frontend source contains no captcha/Turnstile integration. Production `CAPTCHA_ENABLED` value was **NOT VERIFIED**.

---

## 7. Database Audit

Database inspection was limited to migration source. Production and local databases were not queried, so orphaned rows, live index presence, and constraint drift are **NOT VERIFIED**.

### 7.1 Migrations

43 migration files are present, including analytics tables dated 2026-12-22. Untracked `2026_11_01_120000_create_room_allocation_tables.php` is local WIP and was not executed.

### 7.2 Confirmed source-level schema notes

- `contact_inquiries.follow_up_at` was added without an index (`2026_08_10_215200_add_follow_up_at_to_contact_inquiries_table.php`).
- `contact_inquiries.source` was added without an index (`2026_08_10_120000_add_slider_lead_fields_to_contact_inquiries.php`).
- Production indexes migration adds mobile/email and soft-delete indexes, not the two columns above.
- Analytics tables define UUID uniqueness, visitor/session foreign keys, and activity indexes.

### 7.3 Model relationships

Models for CMS, customers, staff moderation, estimates, and analytics exist in source. Relationship runtime integrity on production is **NOT VERIFIED**.

### 7.4 Migration risk

Room Allocation untracked code references `AdminModules::ROLE_ROOM_ALLOCATION_MANAGER`, which does not exist in `backend/app/Support/Rbac/AdminModules.php`. If those untracked files were deployed without completing RBAC constants, admin authorization would fail. This is local WIP risk, not a confirmed production defect.

---

## 8. Content and Media Audit

### 8.1 Live content counts from public APIs

| Collection | Count / state |
|---|---|
| Hero slides | 3, each with desktop and mobile protected-media images |
| Services | 10 |
| Packages | 3; Jhunjhunu package showed no price label |
| Gallery items | 30 |
| Gallery categories | 14; browser showed 7 categories as “Photos not added yet” |
| Blog posts | 2 |
| FAQs | 8 |
| Testimonials API | 6 |
| Homepage testimonials | 3 |
| Success stories | 3 |
| Event types | 7 |
| External media homepage | 3 |
| Team members on `/api/home` | 0 because API hardcodes empty |
| Featured customer reviews | 0 |
| Social links | facebook/instagram/youtube/linkedin/twitter all null |
| Google reviews | configured, rating 4.9, review_count 26, `reviews` array empty |

### 8.2 Brand and NAP

Observed live values, not invented:

- Company name: Balaji Royal Events
- Contact phone / WhatsApp: `+91-9672155556`
- Alternate phone: `9462577065`
- Emergency contact: `+91-9462577065`
- Office location phone: `+91-9462577065`
- FAQ contact answer: `+91-9462577065`
- Contact address: `Golai Mod, Road No.3, Near JM Bajaj Bike Agency, Jhunjhunu, ( Rajasthan )`
- Office location address: `Ward No.22, Near Jm Bajaj Bike Agency`, Jhunjhunu, 333001
- Email: `balajievents19@gmail.com`
- Footer and WhatsApp use `+91-9672155556`
- Contact and About pages show both phones

Hardcoded fallback file `frontend/app/data/contact.ts` still contains older master-design address `Shop No.15, Road No.3, Opposite : Jamuna Resort Jhunjhunu` and `Balajievent.net`. Live contact/about pages currently build boxes from settings, so the fallback was not observed on the live contact page.

### 8.3 Media

- Sample of 15 gallery protected-media URLs returned HTTP 200 `image/jpeg`.
- Hero images are present in `/api/home`.
- Static assets `/images/heading-blackBgimg.png`, `/images/img-fream.png`, `/images/starting-point.png`, `/images/parallax/friend-infoBg.jpg`, `/favicon.ico` returned 200.
- Unused-media deletion was not performed. A full unused-asset inventory is **NOT VERIFIED**.
- Upload workflow live testing was **NOT VERIFIED**.

### 8.4 Placeholder / incomplete public copy

- `/vendor` states that vendor portal features are “part of the enterprise roadmap”.
- `/careers` and `/invite` are informational pages that send users to contact.
- Gallery categories without photos remain publicly listed.

CMS statistics (`2000+` weddings, `120+` destination events, `1200+` families, `8+` years) are published values. This audit does not independently verify those figures.

---

## 9. SEO Audit

### 9.1 Working SEO controls

- `www` pages inspected generally have title, description, canonical, robots `index, follow`, OG title/url, and JSON-LD.
- Homepage has Organization, LocalBusiness, WebSite, BreadcrumbList, and FAQPage JSON-LD.
- `robots.txt` allows `/`, disallows admin and account/auth paths, and points to the sitemap.
- Sitemap is enabled and lists 46 URLs including services, gallery categories, blog posts, and FAQs.
- Login/register/forgot-password/account send `noindex, nofollow`.
- Unknown paths return HTTP 404.
- HTTP `www` redirects to HTTPS `www`.

### 9.2 GA4 ID comparison

| Source | Value |
|---|---|
| Requested comparison ID | `G-Z7BBNY3S93` |
| Live `/api/settings` `seo.google_analytics_id` | `Z7BBNY3S93` |
| Browser `window.__balajiGaMeasurementId` | `G-Z7BBNY3S93` |
| Loaded script | `https://www.googletagmanager.com/gtag/js?id=G-Z7BBNY3S93` |

The stored setting omits the `G-` prefix. The frontend normalizer converts `Z7BBNY3S93` to `G-Z7BBNY3S93`. No setting was changed.

### 9.3 Search Console

Live settings `google_search_console_verification` is null. Homepage HTML contained no `google-site-verification` meta tag.

### 9.4 Confirmed SEO defects

See BRE-SEO-001 through BRE-SEO-008.

### 9.5 Local business SEO

LocalBusiness JSON-LD uses telephone `+91-9672155556` and street address from contact settings. FAQ and office location publish a different phone and a different street line. `sameAs` is null because social URLs are empty.

---

## 10. Analytics Audit

### 10.1 GA4

Confirmed on production homepage:

- Settings ID normalizes to `G-Z7BBNY3S93`.
- `gtag.js` loaded.
- `g/collect` request observed with `en=page_view`, `tid=G-Z7BBNY3S93`, `dp=/`.

Confirmed on SPA navigation from `/packages` to `/blog`:

- First collect: `page_view` for `/packages`.
- Later collect: `page_view` with `dl=https://www.balajiroyalevents.com/blog` and title `Blog | Balaji Royal Events`.

GA4 account Realtime, DebugView, and property configuration were **NOT VERIFIED**.

Source notes:

- `frontend/app/plugins/google-analytics.client.ts` sends a manual page_view on initial measurement-ID availability and relies on GA4 enhanced measurement for later history changes.
- GA4 helper does not honor Do Not Track / GPC. First-party analytics does.

### 10.2 First-party analytics

- Browser requested `/sanctum/csrf-cookie` and `POST /api/analytics/collect`.
- Collect responses observed with status 200.
- Unauthenticated admin analytics API returned 401.
- Unauthenticated `/admin/analytics/live-visitors` returned 302.

Admin live dashboard contents were **NOT VERIFIED**.

### 10.3 Facebook Pixel

`facebook_pixel_id` is stored/exposed by settings and is currently null. No frontend pixel implementation was found.

---

## 11. Security Findings

Safe checks only. No credential stuffing, no destructive payloads, no production writes.

| Control | Result |
|---|---|
| HTTPS on www | Confirmed |
| HSTS | Missing on homepage and admin login responses |
| CSP | Missing; `SecurityHeaders.php` documents intentional omission |
| X-Frame-Options | SAMEORIGIN |
| X-Content-Type-Options | nosniff |
| Referrer-Policy | strict-origin-when-cross-origin |
| CSRF on stateful public POSTs | 419 without token |
| CORS evil origin | Not reflected |
| Admin/customer/staff unauthenticated APIs | 401 or 302 |
| Public `.env` | 404 |
| Cookie flags | Secure + SameSite; session HttpOnly |
| Captcha | Backend optional; frontend not implemented; production flag NOT VERIFIED |

Confirmed or potential security items are BRE-SEC-001 through BRE-SEC-008.

---

## 12. Performance Findings

### 12.1 Measured

| Check | Result |
|---|---|
| Public HTML TTFB-like curl times | About 0.32–0.66s for main pages |
| Public API curl times | About 0.23–0.34s |
| Browser homepage navigation | TTFB ~865 ms, DOMContentLoaded ~1697 ms, load ~1708 ms |
| Homepage HTML size | 140460 bytes |
| Homepage resource count | 44 |
| First-party collect duration | ~116–117 ms |
| GA collect duration | ~1551 ms |

### 12.2 Not verified this run

- Lab Lighthouse scores for this audit run
- Field Core Web Vitals (CrUX)
- INP
- CLS
- LCP element timing (paint/LCP entries were empty in the automation browser)
- Production PHP/OPcache/Nginx cache internals
- SQL EXPLAIN / N+1 query logs

Existing `frontend/.lighthouse-tmp/` artifacts were not treated as current evidence.

### 12.3 Source performance notes

- Public list endpoints generally `get()` entire active collections. Current payload sizes are small (30 gallery items, 10 services, 2 posts).
- `ContentCache` TTL is 300 seconds for many content APIs.
- `/api/seo` and `/api/seo/resolve` are not wrapped in `ContentCache`.
- `/api/settings` responded `Cache-Control: no-cache, private`.
- Gallery category listing eager-loads one preview item per category.

---

## 13. Functional Test Results

| Test | Result |
|---|---|
| `php artisan test` in `backend/` | 311 passed, 2156 assertions |
| Frontend unit tests via Node | 49 passed |
| Playwright e2e | NOT VERIFIED this run |
| Homepage browser journey | Passed render and nav |
| Guest hero enquiry | Login required shown |
| Guest contact submit | Login required shown |
| Gallery / packages / about / FAQ / blog list | Rendered |
| Broken event links | Confirmed 404 |
| Admin login page | Rendered |
| Admin authenticated workflows | NOT VERIFIED |
| Customer registration / OTP / password reset | NOT VERIFIED live; would create or email production users |
| Newsletter subscribe | NOT VERIFIED live; would write a subscriber |
| Estimate PDF | NOT VERIFIED |

---

## 14. Production Verification Results

| Item | Result |
|---|---|
| Public site reachable over HTTPS | Yes |
| HTTP www → HTTPS www | Yes |
| Apex HTTPS canonical host redirect | No, apex returns 200 |
| Core CMS APIs | 200 |
| Sitemap and robots | 200 |
| GA4 measurement ID after normalization | Matches `G-Z7BBNY3S93` |
| GA4 page_view request | Observed |
| First-party collect | Observed 200 |
| Security headers baseline | Partial; no HSTS/CSP |
| `/up` health | Public 404 |
| Production application logs | NOT VERIFIED |
| Production `.env` values | NOT VERIFIED; secrets not requested or printed |
| Production Git SHA | NOT VERIFIED by server access; local HEAD is `aeee96e9` |
| Deploy performed | No |

Local vs production content comparison of unpublished drafts is **NOT VERIFIED**.

---

## 15. Missing Owner-Provided Information

The following facts cannot be confirmed from code or public pages alone:

1. Which phone number is the official primary public number: `+91-9672155556` or `+91-9462577065`.
2. Which street address is official: Golai Mod / Road No.3, or Ward No.22.
3. Whether `balajieventjjn.com` is a retired domain that should 301 to the current site.
4. Whether apex `balajiroyalevents.com` should 301 to `www`.
5. Google Search Console property access and the intended verification token.
6. GA4 property access for Realtime confirmation.
7. Official social profile URLs.
8. Whether empty gallery categories should stay public.
9. Whether vendor/careers/invite pages are intended to be indexed.
10. Whether Customers and Newsletter admin screens are intentionally list-only.
11. Production values of `ADMIN_EMAILS`, `CAPTCHA_ENABLED`, mail delivery, and OAuth credentials.
12. Whether published statistics are approved marketing figures.
13. Admin credentials for live CRUD verification.
14. Whether Room Allocation untracked work is intended for a later release.

---

## 16. Confirmed Bugs

### BRE-SEO-001 — Blog canonicals point to a non-resolving domain

- **Severity:** P0 Critical
- **Affected module:** SEO / Blog
- **Evidence:** Live HTML and `/api/seo/resolve` for both posts. `https://balajieventjjn.com/` failed DNS (`getaddrinfo failed`). Second post canonical slug `priya-ashish-mehndi-ceremony-rajasthan` does not match the live slug.
- **Exact location:** Live `/blog/royal-wedding-mandap-decoration-alsisar-mahal-rajasthan`, `/blog/priya-ashishs-beautiful-mehndi-ceremony-in-rajasthan`; `backend/app/Services/Seo/SeoService.php` `forBlogPost()` uses `$post->canonical_url`.
- **Business impact:** Search engines are told the preferred URL is on a hostname that does not resolve. Blog ranking and sharing previews can fail or consolidate to a dead host.
- **Recommended solution:** Replace stored blog canonicals with the current `https://www.balajiroyalevents.com/blog/{slug}` URLs, and reject canonical hosts that are not the public site host.
- **Verification method:** Re-fetch both post HTML canonical/OG URLs and confirm they use the live www host and live slug.

### BRE-FE-001 — Homepage event cards link to missing services

- **Severity:** P1 High
- **Affected module:** Homepage / Events Overview
- **Evidence:** `/api/event-overviews` returns `link_url` `/services/birthday-celebration` and `/services/corporate-events`. Both page and API URLs returned 404. Browser opened `/services/birthday-celebration` and saw “Service not found”.
- **Exact location:** Homepage Events Overview; `/api/event-overviews`; live routes above.
- **Business impact:** Visitors clicking Birthday or Corporate cards hit a 404 instead of a service page.
- **Recommended solution:** Point those cards at existing service slugs or published pages, or publish the missing services.
- **Verification method:** Click each homepage event card and confirm HTTP 200 and matching content.

### BRE-SEO-002 — Apex host serves a duplicate site

- **Severity:** P1 High
- **Affected module:** Production / SEO
- **Evidence:** `https://balajiroyalevents.com/` returned 200 with the same title as www. Canonical on that response pointed to `https://www.balajiroyalevents.com`. `http://balajiroyalevents.com/` redirected only to HTTPS apex, not www.
- **Exact location:** Production Nginx/host configuration; live apex responses.
- **Business impact:** Duplicate hostnames split crawl signals. Pages that build canonicals from request origin, such as `/careers` on apex, can emit apex canonicals.
- **Recommended solution:** 301 apex HTTP and HTTPS to the matching `https://www.balajiroyalevents.com` URL.
- **Verification method:** `curl -sI` apex URLs and confirm 301 to www.

### BRE-CNT-001 — Public phone and address are inconsistent

- **Severity:** P1 High
- **Affected module:** Content / Local SEO
- **Evidence:** Settings/footer/WhatsApp/JSON-LD use `+91-9672155556` and Golai Mod address. Alternate phone, emergency contact, office location, and FAQ contact answer use `9462577065`. Office address is Ward No.22. Contact and About pages display both phones. FAQ office answer does not state a street address.
- **Exact location:** `/api/settings`, `/api/home` office_locations, `/faq`, `/contact`, `/about`, homepage JSON-LD.
- **Business impact:** Customers and Google Business signals receive conflicting NAP data.
- **Recommended solution:** Owner confirms the official NAP, then publish one primary phone and one address everywhere, with alternate numbers labelled as alternate.
- **Verification method:** Compare footer, contact, about, FAQ, office location, and LocalBusiness schema after the content update.

### BRE-BE-001 — Newsletter resubmit reactivates any existing subscriber

- **Severity:** P1 High
- **Affected module:** Newsletter API
- **Evidence:** `NewsletterController::store()` `updateOrCreate` always sets `status` to Active.
- **Exact location:** `backend/app/Http/Controllers/Api/NewsletterController.php` lines 18–27.
- **Business impact:** An unsubscribed address can be returned to Active by any later public subscribe POST for that email.
- **Recommended solution:** Do not change status on existing unsubscribed records without an explicit re-consent flow.
- **Verification method:** Feature test with an Unsubscribed subscriber; this audit did not POST a real subscribe.

### BRE-FE-002 — Blog API failure is rendered as 404

- **Severity:** P2 Medium
- **Affected module:** Blog detail
- **Evidence:** `useBlogPost` sets `failed` and returns null on non-404 errors. `blog/[slug].vue` then throws 404 when `!post && !pending`. The “could not be loaded” template is unreachable in that path.
- **Exact location:** `frontend/app/composables/useBlog.ts`; `frontend/app/pages/blog/[slug].vue` lines 22–24 and 49–54.
- **Business impact:** Temporary API outages look like missing posts to users and crawlers.
- **Recommended solution:** Throw 404 only for genuine not-found responses; show the failure state for other errors.
- **Verification method:** Simulate a 500 from `/api/blog/{slug}` and confirm the page does not return 404.

### BRE-FE-003 — Gallery category errors use “not found” copy

- **Severity:** P2 Medium
- **Affected module:** Gallery category
- **Evidence:** Non-404 failures set `failed`. The page copy is “This gallery category could not be found.”
- **Exact location:** `frontend/app/composables/useGallery.ts`; `frontend/app/pages/gallery/[slug].vue` lines 40–45.
- **Business impact:** Outages are reported as missing content.
- **Recommended solution:** Use distinct not-found and temporary-failure messages.
- **Verification method:** Force a non-404 gallery category API error and read the on-page message.

### BRE-FE-004 — Hero enquiry validates empty local fields for logged-in customers

- **Severity:** P2 Medium
- **Affected module:** Homepage hero search
- **Evidence:** Submit requires `form.name` and `form.mobile`, but the payload uses `customer.name` / `customer.phone`. No watcher prefills those form fields from the customer.
- **Exact location:** `frontend/app/components/home/HeroSearch.vue` lines 103–123.
- **Business impact:** A logged-in customer can be blocked unless they retype name and mobile.
- **Recommended solution:** Prefill and/or skip local identity validation when the authenticated customer already has name and phone.
- **Verification method:** Log in as a verified customer and submit the hero form with blank name/mobile. Live login was NOT VERIFIED in this audit.

### BRE-FE-005 — Contact form clears locked identity after success

- **Severity:** P2 Medium
- **Affected module:** Contact form
- **Evidence:** After success, name/mobile/email are set to empty strings. Identity is locked to the customer, and the watcher only reruns when `customer` or `loaded` changes.
- **Exact location:** `frontend/app/components/contact/ContactForm.vue` lines 76–83 and 134–136.
- **Business impact:** A second enquiry in the same session can fail client validation.
- **Recommended solution:** Restore identity fields from the customer after success, or leave locked identity values in place.
- **Verification method:** Submit two enquiries as the same logged-in customer without reloading.

### BRE-FE-006 — Registration advances to OTP even when email send fails

- **Severity:** P2 Medium
- **Affected module:** Customer registration
- **Evidence:** `RegisterModal.vue` sets an error when `verification.sent` is false, then still sets `step` to `verify`. Backend register returns 201 after attempting send.
- **Exact location:** `frontend/app/components/auth/RegisterModal.vue` lines 92–97; `backend/app/Http/Controllers/Api/Customer/AuthController.php` register().
- **Business impact:** Users can be asked for a code that was never emailed.
- **Recommended solution:** Stay on the form, or show a resend path, when `sent` is false.
- **Verification method:** Register with mail delivery disabled in a non-production environment.

### BRE-ADM-001 — Service Pricing admin page is a placeholder

- **Severity:** P2 Medium
- **Affected module:** Filament Services
- **Evidence:** The page form contains only a placeholder telling editors to use Packages.
- **Exact location:** `backend/app/Filament/Pages/Services/ManageServicePricing.php`.
- **Business impact:** Editors opening Pricing do not get a pricing editor.
- **Recommended solution:** Remove the nav item or implement actual pricing fields.
- **Verification method:** Open Services → Pricing as an authorized admin.

### BRE-ADM-002 — Featured Gallery admin instructions do not match homepage behaviour

- **Severity:** P2 Medium
- **Affected module:** Homepage gallery / Filament Home
- **Evidence:** Admin help says homepage images come from “Show on Homepage”. Live gallery API has 10 `homepage_featured` items. `/api/home` returns `featured_gallery: []`. Homepage renders the first 4 gallery categories.
- **Exact location:** `ManageFeaturedGallerySection.php`; `HomeController.php` line 278; `frontend/app/components/home/Gallery.vue`; `frontend/app/pages/index.vue`.
- **Business impact:** Editors can feature images that the homepage never shows.
- **Recommended solution:** Either render featured gallery items on the homepage or change the admin instructions to match category cards.
- **Verification method:** Toggle a gallery item homepage flag and confirm whether the homepage changes.

### BRE-BE-002 — Home API never returns team members

- **Severity:** P2 Medium
- **Affected module:** Home API / Team
- **Evidence:** `HomeController` sets `'team_members' => collect()`. Filament has `TeamMemberResource`. About page snapshot showed no team section.
- **Exact location:** `backend/app/Http/Controllers/Api/HomeController.php` line 289.
- **Business impact:** Published team members cannot appear through the home payload.
- **Recommended solution:** Query active team members, or remove the unused admin module from the public content plan.
- **Verification method:** Create or inspect a team member in a non-production environment and confirm `/api/home`.

### BRE-SEO-004 — Careers, vendor, and invite pages have weaker SEO metadata

- **Severity:** P2 Medium
- **Affected module:** SEO
- **Evidence:** Live HTML for those routes had no robots meta, no OG image, and 0 JSON-LD blocks. They are absent from the sitemap. Canonicals are built from `useRequestURL().origin`, and apex `/careers` canonical was `https://balajiroyalevents.com/careers`.
- **Exact location:** `frontend/app/pages/careers.vue`, `vendor.vue`, `invite.vue`; live HTML.
- **Business impact:** These URLs can be indexed inconsistently and can advertise the apex host.
- **Recommended solution:** Use the CMS canonical host, add robots/OG/schema, and decide sitemap inclusion.
- **Verification method:** Re-fetch HTML on www and apex.

### BRE-SEO-005 — 404 pages use default Nuxt error UI

- **Severity:** P2 Medium
- **Affected module:** Frontend error handling
- **Evidence:** No `frontend/app/error.vue`. Live 404 title is `404 - Page not found: /this-page-should-404 | Nuxt`. Browser showed only 404 heading and “Go back home”.
- **Exact location:** Production 404 HTML; missing `frontend/app/error.vue`.
- **Business impact:** Error pages lose site navigation, branding, and recovery links.
- **Recommended solution:** Add a branded error page with header, footer, and helpful links.
- **Verification method:** Open an unknown URL and a missing service slug.

### BRE-MED-001 — Three gallery items have empty alt text

- **Severity:** P2 Medium
- **Affected module:** Gallery media
- **Evidence:** `/api/gallery` items 26, 27, and 53 have empty `alt_text`: Sangeet Night Celebration, Royal Sangeet Celebration, Royal Elephant Baraat Entry.
- **Exact location:** `/api/gallery`; gallery item records.
- **Business impact:** Screen readers and image SEO lose descriptive text unless the UI falls back to title.
- **Recommended solution:** Fill `alt_text` in admin for those items.
- **Verification method:** Re-read `/api/gallery` and inspect rendered `alt` attributes.

### BRE-CNT-002 — Social profile URLs are empty

- **Severity:** P2 Medium
- **Affected module:** Brand / SEO
- **Evidence:** `/api/settings` social object values are all null. Organization/LocalBusiness `sameAs` is null.
- **Exact location:** `/api/settings` `social`; homepage JSON-LD.
- **Business impact:** The site does not publish official social profiles in settings or schema.
- **Recommended solution:** Owner supplies official profile URLs and saves them in Brand social settings.
- **Verification method:** Confirm footer/social UI and JSON-LD `sameAs`.

### BRE-CNT-003 — Google rating is shown without review texts

- **Severity:** P2 Medium
- **Affected module:** Google reviews
- **Evidence:** `/api/google-reviews` returned rating 4.9, review_count 26, `reviews: []`, `error: null`. Homepage showed the rating and a maps link, with no review cards from Google.
- **Exact location:** `/api/google-reviews`; `frontend/app/components/home/GoogleReviews.vue`; homepage browser snapshot.
- **Business impact:** Visitors see a score but not the underlying Google review text on-site.
- **Recommended solution:** Confirm Places field mask/cache contents and display cached reviews when Google returns them.
- **Verification method:** Re-read the reviews payload and homepage section.

### BRE-AN-001 — GA4 does not honor Do Not Track / GPC

- **Severity:** P2 Medium
- **Affected module:** Analytics / Privacy
- **Evidence:** First-party plugin returns early when privacy signals are set. GA plugin and `googleAnalytics.ts` have no DNT/GPC check.
- **Exact location:** `frontend/app/plugins/google-analytics.client.ts`; `frontend/app/plugins/first-party-analytics.client.ts`; `frontend/app/utils/googleAnalytics.ts`.
- **Business impact:** Visitors who opt out via browser privacy signals can still load GA4.
- **Recommended solution:** Apply the same privacy-signal gate to GA4, subject to owner/legal decision.
- **Verification method:** Load the site with DNT/GPC enabled and confirm whether `gtag.js` is requested.

### BRE-SEC-005 — Staff gallery API accepts a free-form image path

- **Severity:** P2 Medium
- **Affected module:** Staff content API
- **Evidence:** Validation rule `'image' => ['nullable', 'string', 'max:255']` with no upload/path allowlist in that endpoint.
- **Exact location:** `backend/app/Http/Controllers/StaffContentController.php` lines 29 and nearby update rules.
- **Business impact:** A staff caller could store an unexpected path string if authorization is otherwise satisfied.
- **Recommended solution:** Accept uploaded files or stored media IDs only, and reject arbitrary paths.
- **Verification method:** Authenticated staff feature test posting an unexpected path. Live staff auth was NOT VERIFIED.

---

## 17. Potential Risks

### BRE-SEC-001 — Admin email allowlist is bypassed by any role

- **Severity:** P1 High
- **Classification:** POTENTIAL RISK for production impact; CONFIRMED in source
- **Affected module:** Filament authentication
- **Evidence:** If the email is not allowlisted, `canAccessPanel()` still returns true when `$this->roles()->exists()`.
- **Exact location:** `backend/app/Models/User.php` lines 47–66.
- **Business impact:** A role-assigned user outside `ADMIN_EMAILS` can enter `/admin`. Module policies may still limit actions.
- **Recommended solution:** Require allowlist membership for panel entry, or document that roles intentionally override the allowlist.
- **Verification method:** Attempt panel login as a role user whose email is not allowlisted, in a non-production environment. Production user list was NOT VERIFIED.

### BRE-SEC-002 — Staff post edit route binding is unscoped

- **Severity:** P1 High
- **Classification:** POTENTIAL RISK; CONFIRMED in source
- **Affected module:** Filament Staff Posts
- **Evidence:** List query uses `StaffEloquentScope::galleryItems`, but `getRecordRouteBindingEloquentQuery()` returns `parent::getEloquentQuery()`.
- **Exact location:** `backend/app/Filament/Resources/StaffPosts/StaffPostResource.php` lines 70–80.
- **Business impact:** A staff user who can guess another record ID may open an edit route outside their list scope, depending on policy checks on the page.
- **Recommended solution:** Apply the same staff scope to record route binding.
- **Verification method:** Authenticated staff request for another staff member’s post ID. NOT VERIFIED live.

### BRE-SEO-003 — Search Console verification is not configured

- **Severity:** P1 High
- **Classification:** CONFIRMED missing configuration
- **Affected module:** SEO
- **Evidence:** Settings value null; homepage has no verification meta.
- **Exact location:** `/api/settings` `seo.google_search_console_verification`; homepage HTML.
- **Business impact:** Domain ownership in Search Console may be unverified unless DNS verification exists outside this site. DNS verification was NOT VERIFIED.
- **Recommended solution:** Owner provides the verification method/token and confirms property status in Search Console.
- **Verification method:** Check Search Console and re-fetch homepage HTML.

### BRE-SEC-003 — Captcha is not active in the public frontend

- **Severity:** P2 Medium
- **Classification:** POTENTIAL RISK
- **Affected module:** Customer auth / public forms
- **Evidence:** Captcha defaults to disabled. Frontend search found no captcha/Turnstile usage. Production env flag NOT VERIFIED.
- **Exact location:** `backend/config/captcha.php`; `backend/app/Support/Captcha.php`.
- **Business impact:** Login/register abuse protection depends on throttles only if captcha remains off.
- **Recommended solution:** Enable captcha in production and add the widget to the relevant forms.
- **Verification method:** Inspect production login/register UI and a failed captcha response.

### BRE-SEC-004 — Account change endpoints lack dedicated throttles

- **Severity:** P2 Medium
- **Classification:** POTENTIAL RISK
- **Affected module:** Customer account security
- **Evidence:** `change-password`, `change-mobile`, and `change-email` have no dedicated throttle middleware; default API limit is 60/minute/IP.
- **Exact location:** `backend/routes/api.php` lines 139–143; `AppServiceProvider` `api` limiter.
- **Business impact:** Authenticated abuse of account-change endpoints is less tightly limited than login.
- **Recommended solution:** Add dedicated throttles similar to login/verify.
- **Verification method:** Review route middleware and feature-test 429 behaviour.

### BRE-SEC-006 — Staff reject notes are unbounded

- **Severity:** P3 Low
- **Classification:** CONFIRMED in source
- **Affected module:** Staff moderation API
- **Evidence:** Reject handlers pass `$request->string('notes')` with no max length. Filament gallery reject form uses max 500.
- **Exact location:** `backend/app/Http/Controllers/StaffContentController.php` lines 150 and 227.
- **Business impact:** Oversized notes can be stored if a staff caller is authorized.
- **Recommended solution:** Validate `notes` with the same max length as the Filament form.
- **Verification method:** Feature test posting a long notes string.

### BRE-SEC-007 — No Content-Security-Policy or HSTS

- **Severity:** P2 Medium
- **Classification:** CONFIRMED missing headers
- **Affected module:** Production HTTP
- **Evidence:** Live homepage and admin login responses had no `Strict-Transport-Security` and no `Content-Security-Policy`.
- **Exact location:** Production response headers; `backend/app/Http/Middleware/SecurityHeaders.php`.
- **Business impact:** Weaker browser isolation and no HSTS preload/upgrade signal.
- **Recommended solution:** Add HSTS at Nginx; introduce a CSP compatible with Nuxt, Filament, maps, and GA.
- **Verification method:** Re-read response headers.

### BRE-SEC-008 — Trusted proxies set to all

- **Severity:** P3 Low
- **Classification:** POTENTIAL RISK
- **Affected module:** Laravel HTTP
- **Evidence:** `trustProxies(at: '*', ...)`.
- **Exact location:** `backend/bootstrap/app.php`.
- **Business impact:** If the app is reachable without a trusted proxy, client IP and HTTPS detection can be spoofed.
- **Recommended solution:** Trust only the known proxy addresses in production.
- **Verification method:** Review production network path. Server config was NOT VERIFIED.

### BRE-ADM-003 — Customers and Newsletter admin are list-only

- **Severity:** P3 Low
- **Classification:** CONFIRMED source limitation; product intent unknown
- **Affected module:** Filament CRM
- **Evidence:** Both resources expose only index pages and `canCreate(): false`.
- **Exact location:** `CustomerResource.php`; `NewsletterSubscriberResource.php`.
- **Business impact:** Admins cannot edit or unsubscribe from those resource pages unless another UI exists. No other pages were found.
- **Recommended solution:** Confirm intent; add view/unsubscribe actions if operators need them.
- **Verification method:** Open both admin lists while authenticated.

### BRE-ADM-004 — External media reject has no reason

- **Severity:** P2 Medium
- **Classification:** CONFIRMED in source
- **Affected module:** Media Approvals
- **Evidence:** `rejectExternal()` calls `ContentModeration::reject()` with no notes. Gallery reject requires a reason.
- **Exact location:** `backend/app/Filament/Pages/MediaApprovals.php` lines 125–129.
- **Business impact:** Staff receive a rejection without a recorded reason.
- **Recommended solution:** Require a rejection reason for external media, matching gallery items.
- **Verification method:** Reject a pending external media item in admin.

### BRE-ADM-005 — Hidden Gallery Videos resource still has CRUD routes

- **Severity:** P3 Low
- **Classification:** CONFIRMED in source
- **Affected module:** Filament Gallery
- **Evidence:** `GalleryVideoResource` sets `shouldRegisterNavigation = false` but still defines create/edit/list pages.
- **Exact location:** `backend/app/Filament/Resources/GalleryVideos/GalleryVideoResource.php`.
- **Business impact:** Direct URL access may still expose a legacy editor.
- **Recommended solution:** Disable routes or redirect to Gallery Items if the resource is retired.
- **Verification method:** Open the legacy resource URL as admin.

### BRE-ADM-006 — Three Filament resources share the Testimonial model

- **Severity:** P3 Low
- **Classification:** CONFIRMED architecture, not necessarily a defect
- **Affected module:** Client stories
- **Evidence:** `TestimonialResource`, `ClientReviewResource`, and `ClientStoryVideoResource` all use `Testimonial`. Success stories resource scopes `type = SuccessStory`.
- **Exact location:** those resource classes.
- **Business impact:** Mis-scoped queries could mix reviews, stories, and videos.
- **Recommended solution:** Keep type scopes under test coverage.
- **Verification method:** Admin list filters and public API payloads.

### BRE-DB-001 — Missing indexes on inquiry follow-up and source

- **Severity:** P3 Low
- **Classification:** CONFIRMED in migrations; live query plans NOT VERIFIED
- **Affected module:** Database
- **Evidence:** Migrations add `follow_up_at` and `source` without indexes.
- **Exact location:** migration files named in section 7.
- **Business impact:** Admin filters on those columns can slow down as inquiries grow.
- **Recommended solution:** Add indexes if those columns are filtered or sorted.
- **Verification method:** Inspect live schema and query plans. Database was not queried.

### BRE-PERF-001 — Public list APIs are unbounded

- **Severity:** P2 Medium
- **Classification:** POTENTIAL RISK at current small catalogue size
- **Affected module:** Public APIs
- **Evidence:** Gallery, blog, FAQ, services, testimonials, and similar controllers `get()` full active sets.
- **Exact location:** `GalleryController`, `BlogController`, `FaqController`, `ServiceController`, and related controllers.
- **Business impact:** Payload size and query time will grow with content volume.
- **Recommended solution:** Paginate public lists or cap homepage/list payloads.
- **Verification method:** Measure payload size after content growth.

### BRE-PERF-002 — SEO endpoints are uncached

- **Severity:** P3 Low
- **Classification:** CONFIRMED in source
- **Affected module:** SEO API
- **Evidence:** `SeoController` has no `ContentCache` usage. Settings response was `no-cache, private`.
- **Exact location:** `backend/app/Http/Controllers/Api/SeoController.php`.
- **Business impact:** Every SSR page can recompute SEO payloads.
- **Recommended solution:** Cache resolve payloads and invalidate on content publish.
- **Verification method:** Compare repeated `/api/seo/resolve` timings and cache headers.

### BRE-FE-007 — Registration fields lack accessible names

- **Severity:** P2 Medium
- **Classification:** CONFIRMED in source
- **Affected module:** Register modal
- **Evidence:** Name, email, username, password, confirm password, and mobile inputs have placeholders and no `<label>` or `aria-label`.
- **Exact location:** `frontend/app/components/auth/RegisterModal.vue` lines 192–268.
- **Business impact:** Screen-reader users may not get persistent field names.
- **Recommended solution:** Add visible or sr-only labels.
- **Verification method:** Accessibility tree inspection of the register modal.

### BRE-FE-008 — No Nuxt layouts or route middleware

- **Severity:** P3 Low
- **Classification:** CONFIRMED architecture
- **Affected module:** Frontend architecture
- **Evidence:** No layouts directory files; no middleware directory.
- **Exact location:** `frontend/app`.
- **Business impact:** Auth gating and chrome are repeated per page; account protection depends on page-level logic.
- **Recommended solution:** Optional refactor only; not required if page-level gates remain correct.
- **Verification method:** Review `/account` unauthenticated behaviour. Live unauthenticated `/account` returned 200 HTML.

### BRE-CNT-004 — Vendor page publishes unfinished-product copy

- **Severity:** P3 Low
- **Classification:** CONFIRMED
- **Affected module:** Vendor page
- **Evidence:** Live/source copy says vendor portal features are part of the enterprise roadmap.
- **Exact location:** `frontend/app/pages/vendor.vue`; `/vendor`.
- **Business impact:** Partners see an unfinished portal promise.
- **Recommended solution:** Replace roadmap language with the current enquiry process only.
- **Verification method:** Re-read `/vendor`.

### BRE-CNT-005 — Several gallery categories have no photos

- **Severity:** P3 Low
- **Classification:** CONFIRMED
- **Affected module:** Gallery content
- **Evidence:** `/gallery` browser snapshot listed SFX, Photography, Catering, Hospitality, Makeup, Corporate Event, and Invites & Gifts as “Photos not added yet”.
- **Exact location:** `/gallery`.
- **Business impact:** Public gallery looks incomplete.
- **Recommended solution:** Add photos or hide empty categories.
- **Verification method:** Re-open `/gallery`.

### BRE-CNT-006 — FAQ slug still uses “balaji-events”

- **Severity:** P3 Low
- **Classification:** CONFIRMED
- **Affected module:** FAQ URLs
- **Evidence:** Live slug `/faq/how-can-i-contact-balaji-events` while the question text uses Balaji Royal Events.
- **Exact location:** `/api/faqs`; sitemap.
- **Business impact:** URL branding is inconsistent; changing the slug later needs a redirect.
- **Recommended solution:** Keep the slug and add a redirect if it is ever renamed.
- **Verification method:** Confirm sitemap and FAQ URL.

### BRE-SEO-006 — Homepage canonical slash differs from sitemap loc

- **Severity:** P3 Low
- **Classification:** CONFIRMED
- **Affected module:** SEO
- **Evidence:** Settings canonical `https://www.balajiroyalevents.com/`; homepage HTML canonical `https://www.balajiroyalevents.com`; sitemap first loc has no trailing slash.
- **Exact location:** `/api/settings`, homepage HTML, `/sitemap.xml`.
- **Business impact:** Minor canonical inconsistency.
- **Recommended solution:** Normalize trailing slash policy across settings, HTML, and sitemap.
- **Verification method:** Compare the three sources.

### BRE-SEO-007 — Facebook Pixel setting is unused

- **Severity:** P3 Low
- **Classification:** CONFIRMED unused integration
- **Affected module:** Settings / Analytics
- **Evidence:** Field exists in settings API and Filament; frontend has no pixel loader; live value null.
- **Exact location:** `SettingResource` / `SettingForm.php`; frontend plugins.
- **Business impact:** Admin field implies a feature that the public site does not implement.
- **Recommended solution:** Implement the pixel or hide the field.
- **Verification method:** Save a test ID in non-production and inspect public HTML.

### BRE-PROD-001 — Laravel `/up` is not publicly available

- **Severity:** P3 Low
- **Classification:** CONFIRMED public 404; intent NOT VERIFIED
- **Affected module:** Production health
- **Evidence:** `https://www.balajiroyalevents.com/up` returned Nuxt 404. Laravel `bootstrap/app.php` registers health `/up`.
- **Exact location:** production `/up`; `backend/bootstrap/app.php`.
- **Business impact:** External health checks cannot use the framework health route unless another private check exists.
- **Recommended solution:** Expose `/up` on the Laravel host only, or document the actual health probe.
- **Verification method:** Probe the intended health URL from the server network.

### BRE-WIP-001 — Untracked Room Allocation code is incomplete relative to RBAC

- **Severity:** P2 Medium
- **Classification:** Local WIP risk; not observed on production
- **Affected module:** Untracked Room Allocation
- **Evidence:** Untracked files exist. `RoomAllocationAccess` references `AdminModules::ROLE_ROOM_ALLOCATION_MANAGER`, which is absent from `AdminModules.php`.
- **Exact location:** `backend/app/Support/RoomAllocation/RoomAllocationAccess.php`; untracked migration and models.
- **Business impact:** Accidental deploy of partial WIP could break admin authorization or migrate unused tables.
- **Recommended solution:** Keep the work untracked/unreleased until RBAC, Filament, and tests are complete.
- **Verification method:** Confirm production does not contain room-allocation routes. Production filesystem was NOT VERIFIED.

### BRE-AN-002 — GA4 SPA tracking depends on enhanced measurement

- **Severity:** P3 Low
- **Classification:** Observed working for one navigation; property setting NOT VERIFIED
- **Affected module:** GA4
- **Evidence:** Plugin does not send a second manual page_view on route change. Browser observed a later `/blog` page_view after SPA navigation from `/packages`.
- **Exact location:** `frontend/app/plugins/google-analytics.client.ts` lines 88–94.
- **Business impact:** If enhanced measurement history tracking is disabled in GA4, SPA navigations would be under-counted.
- **Recommended solution:** Confirm the GA4 enhanced measurement setting, or send controlled manual page_views.
- **Verification method:** GA4 property configuration plus additional SPA journeys.

### BRE-FE-009 — Hardcoded contact fallbacks contain obsolete NAP

- **Severity:** P3 Low
- **Classification:** POTENTIAL RISK if settings fail
- **Affected module:** Frontend fallbacks
- **Evidence:** `frontend/app/data/contact.ts` still lists `+91-9462577065`, Shop No.15 / Jamuna Resort, and `Balajievent.net`. Live contact page used settings, not those fallbacks.
- **Exact location:** `frontend/app/data/contact.ts`.
- **Business impact:** An API failure path could show obsolete contact details if any UI still imports the fallback boxes.
- **Recommended solution:** Remove obsolete fallbacks or align them with approved NAP.
- **Verification method:** Search remaining runtime imports and simulate settings API failure.

---

## 18. Recommended Corrections

These are recommendations only. None were implemented.

1. **P0:** Correct both blog canonical URLs and prevent off-site canonical hosts.
2. **P1:** Repair homepage Birthday/Corporate links; 301 apex to www; publish one official NAP; stop newsletter reactivation; review admin allowlist and staff route binding; complete Search Console verification.
3. **P2:** Fix blog/gallery error states; hero/contact identity handling; registration email-failure path; admin pricing/featured-gallery/team mismatches; branded 404; gallery alt text; social URLs; Google review texts; GA privacy signals; staff image path validation; HSTS/CSP; captcha decision; empty gallery categories.
4. **P3:** Index/docs/cleanup items, unused pixel field, `/up` health exposure, FAQ slug, canonical slash, list-only CRM screens, unbounded public lists if the catalogue grows.

Owner content decisions in section 15 should precede NAP, social, GSC, and statistics changes.

---

## 19. Priority Classifications

### P0 Critical

- BRE-SEO-001 Blog canonicals point to a non-resolving domain

### P1 High

- BRE-FE-001 Homepage event cards link to missing services
- BRE-SEO-002 Apex host serves a duplicate site
- BRE-CNT-001 Public phone and address are inconsistent
- BRE-BE-001 Newsletter resubmit reactivates any existing subscriber
- BRE-SEC-001 Admin email allowlist is bypassed by any role
- BRE-SEC-002 Staff post edit route binding is unscoped
- BRE-SEO-003 Search Console verification is not configured

### P2 Medium

- BRE-FE-002, BRE-FE-003, BRE-FE-004, BRE-FE-005, BRE-FE-006, BRE-FE-007
- BRE-ADM-001, BRE-ADM-002, BRE-ADM-004
- BRE-BE-002
- BRE-SEO-004, BRE-SEO-005, BRE-SEC-007
- BRE-MED-001
- BRE-CNT-002, BRE-CNT-003
- BRE-AN-001
- BRE-SEC-003, BRE-SEC-004, BRE-SEC-005
- BRE-PERF-001
- BRE-WIP-001

### P3 Low

- BRE-SEC-006, BRE-SEC-008
- BRE-ADM-003, BRE-ADM-005, BRE-ADM-006
- BRE-DB-001
- BRE-PERF-002
- BRE-FE-008, BRE-FE-009
- BRE-CNT-004, BRE-CNT-005, BRE-CNT-006
- BRE-SEO-006, BRE-SEO-007
- BRE-PROD-001
- BRE-AN-002

---

## 20. Final Readiness Score

**Score: 68 / 100**

### Methodology

The score is a weighted sum of twelve audit areas. Each area starts at its maximum. Confirmed defects and material unverified gaps reduce that area. A feature was not scored as working merely because source exists.

| Area | Max | Awarded | Reason for deduction |
|---|---:|---:|---|
| Architecture | 8 | 7 | Clear Nuxt/Laravel/Filament split; missing layouts/middleware and hardcoded home payload gaps |
| Frontend | 12 | 8 | Public journeys mostly render; broken event links, error-state bugs, register a11y |
| Backend / API | 12 | 9 | Public APIs healthy; newsletter reactivation, home hardcodes, staff path validation |
| Filament admin | 10 | 6 | Source inventory complete; live CRUD NOT VERIFIED; placeholder/incomplete screens |
| Database | 6 | 5 | Migrations coherent; live data/index verification not performed; two missing indexes in source |
| Content and media | 10 | 6 | Core pages populated; NAP conflict, empty categories, empty socials, missing alts |
| SEO | 12 | 5 | Titles/sitemap/robots exist; dead blog canonicals, apex duplicate, missing GSC, weak 404/aux pages |
| Analytics | 6 | 5 | GA4 ID matches after normalize; page_view and first-party collect observed; Realtime NOT VERIFIED |
| Security | 10 | 7 | CSRF/auth gates held; allowlist/staff binding risks; no HSTS/CSP; captcha unverified |
| Performance | 6 | 4 | Pages/APIs responded quickly; CWV/Lighthouse this run NOT VERIFIED; unbounded lists |
| Functional testing | 4 | 3 | PHPUnit and unit tests passed; e2e and admin workflows not fully run |
| Production verification | 4 | 3 | HTTPS www, APIs, tracking observed; logs, env, health route, apex redirect incomplete |
| **Total** | **100** | **68** | |

Interpretation: the public marketing site is usable, but SEO canonicals, broken homepage links, NAP consistency, and unverified admin operations keep it below a full production-readiness bar.

---

## 21. Complete Unresolved Issues Checklist

- [ ] BRE-SEO-001 Correct blog canonical hosts and slugs
- [ ] BRE-FE-001 Fix homepage Birthday and Corporate event links
- [ ] BRE-SEO-002 Redirect apex host to www
- [ ] BRE-CNT-001 Owner-confirm and unify phone/address
- [ ] BRE-BE-001 Stop newsletter reactivation of unsubscribed emails
- [ ] BRE-SEC-001 Decide and enforce admin allowlist vs role bypass
- [ ] BRE-SEC-002 Scope staff post record route binding
- [ ] BRE-SEO-003 Configure and verify Search Console
- [ ] BRE-FE-002 Blog API failure should not 404
- [ ] BRE-FE-003 Gallery category failure copy
- [ ] BRE-FE-004 Hero form identity validation for logged-in customers
- [ ] BRE-FE-005 Contact form identity clear after success
- [ ] BRE-FE-006 Registration OTP step when email send fails
- [ ] BRE-FE-007 Register modal labels
- [ ] BRE-ADM-001 Service Pricing placeholder
- [ ] BRE-ADM-002 Featured Gallery admin vs homepage mismatch
- [ ] BRE-ADM-004 External media reject reason
- [ ] BRE-BE-002 Home API team members hardcoded empty
- [ ] BRE-SEO-004 Careers/vendor/invite metadata and canonical host
- [ ] BRE-SEO-005 Branded 404 page
- [ ] BRE-SEC-007 Add HSTS and evaluate CSP
- [ ] BRE-MED-001 Fill missing gallery alt text
- [ ] BRE-CNT-002 Publish official social URLs
- [ ] BRE-CNT-003 Google review texts empty
- [ ] BRE-AN-001 GA4 privacy-signal handling
- [ ] BRE-SEC-003 Captcha production decision and frontend support
- [ ] BRE-SEC-004 Throttle account-change endpoints
- [ ] BRE-SEC-005 Restrict staff image path input
- [ ] BRE-PERF-001 Plan pagination for public lists
- [ ] BRE-WIP-001 Keep incomplete Room Allocation work unreleased
- [ ] BRE-SEC-006 Bound staff reject notes
- [ ] BRE-SEC-008 Restrict trusted proxies
- [ ] BRE-ADM-003 Confirm Customers/Newsletter list-only intent
- [ ] BRE-ADM-005 Retire or lock legacy Gallery Videos routes
- [ ] BRE-ADM-006 Keep Testimonial type scopes tested
- [ ] BRE-DB-001 Consider inquiry indexes
- [ ] BRE-PERF-002 Cache SEO resolve payloads
- [ ] BRE-FE-008 Review account-page unauthenticated handling
- [ ] BRE-FE-009 Remove obsolete contact fallbacks
- [ ] BRE-CNT-004 Remove vendor roadmap placeholder copy
- [ ] BRE-CNT-005 Fill or hide empty gallery categories
- [ ] BRE-CNT-006 Keep FAQ slug redirects in mind
- [ ] BRE-SEO-006 Normalize canonical trailing slash
- [ ] BRE-SEO-007 Implement or hide Facebook Pixel field
- [ ] BRE-PROD-001 Document or expose health check
- [ ] BRE-AN-002 Confirm GA4 enhanced measurement for SPA
- [ ] Live Filament CRUD for every resource: NOT VERIFIED
- [ ] Customer registration, OTP, OAuth, password reset: NOT VERIFIED
- [ ] Newsletter subscribe write path: NOT VERIFIED
- [ ] Production logs, env, and server Git SHA: NOT VERIFIED
- [ ] Lab/field Core Web Vitals: NOT VERIFIED
- [ ] GA4 Realtime property confirmation: NOT VERIFIED
- [ ] Full unused-media inventory: NOT VERIFIED
- [ ] Playwright e2e: NOT VERIFIED
- [ ] Mobile visual pass of every page: NOT VERIFIED

---

## Appendix A — Git preservation

At audit start and during the audit, branch `main` was at `aeee96e9`. Existing untracked files listed in the initial Git status were left untouched. This report is an additional documentation file only.

## Appendix B — Tests executed

- Backend: `php artisan test` → 311 passed.
- Frontend: `node --experimental-strip-types --test tests/unit/*.test.ts` → 49 passed.
- `pnpm` was not on PATH in this environment; unit tests were run with Node directly.

## Appendix C — What this audit did not do

- No source fixes
- No database writes or migrations
- No production deploys
- No admin login
- No customer account creation
- No newsletter subscribe
- No Fageriya access
