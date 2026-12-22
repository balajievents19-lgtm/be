# Balaji Royal Events — Audit Correction Checklist

**Date:** 22 December 2026  
**Source audit:** `docs/BALAJI_ROYAL_EVENTS_COMPLETE_DEEP_AUDIT.md`  
**Scope:** Balaji Royal Events only. Fageriya was not opened, inspected, modified, or deployed.  
**Room Allocation:** Untracked local WIP was left unreleased and is not part of this correction set.

Status values: Fixed · Already fixed · Not reproducible · Blocked by missing owner information/assets · Requires external account access

| ID | Finding | Status | Notes |
|---|---|---|---|
| BRE-SEO-001 | Blog canonicals point to a non-resolving domain | Fixed | Canonical sanitizer rewrites off-site or stale-slug blog canonicals to `https://www.balajiroyalevents.com/blog/{slug}`. Production CMS rows are corrected by migration. |
| BRE-FE-001 | Homepage event cards link to missing services | Fixed | Unpublished `/services/{slug}` links are rewritten to `/services`. Birthday and Corporate pages were not invented. |
| BRE-SEO-002 | Apex host serves a duplicate site | Fixed | Application 301 from `balajiroyalevents.com` to `https://www.balajiroyalevents.com`. Nginx site files were not edited. |
| BRE-CNT-001 | Public phone and address are inconsistent | Fixed / Blocked | Official public phone `+91 9672155556` replaces `9462577065` in public CMS, seeders, fallbacks, and remaining team-member records. Street address remains owner-blocked because Golai Mod and Ward No.22 still conflict. |
| BRE-BE-001 | Newsletter resubmit reactivates any existing subscriber | Fixed | Unsubscribed emails now receive HTTP 409 and stay unsubscribed. |
| BRE-FE-002 | Blog API failure is rendered as 404 | Fixed | 404 is thrown only when the post is genuinely missing. |
| BRE-FE-003 | Gallery category errors use “not found” copy | Fixed | Temporary failures now use load-failure copy. |
| BRE-FE-004 | Hero enquiry validates empty local fields for logged-in customers | Fixed | Logged-in identity is prefilled and used for validation. |
| BRE-FE-005 | Contact form clears locked identity after success | Fixed | Locked name, mobile, and email are restored after submit. |
| BRE-FE-006 | Registration advances to OTP even when email send fails | Fixed | The form stays on the registration step when `verification.sent` is false. |
| BRE-ADM-001 | Service Pricing admin page is a placeholder | Fixed | Pricing page now explains package pricing and links to Packages. |
| BRE-ADM-002 | Featured Gallery admin instructions do not match homepage behaviour | Fixed | Home API now returns homepage-featured images, and the homepage renders them when present. |
| BRE-BE-002 | Home API never returns team members | Fixed | Active visible team members are included. About page shows them only when records exist. No identities were invented. |
| BRE-SEO-004 | Careers, vendor, and invite pages have weaker SEO metadata | Fixed | These pages now use CMS SEO resolve, official canonical host, robots, Open Graph, and sitemap entries. |
| BRE-SEO-005 | 404 pages use default Nuxt error UI | Fixed | Branded `error.vue` added with header, footer, and recovery links. |
| BRE-MED-001 | Three gallery items have empty alt text | Fixed | Empty alt text is filled from existing titles, and the public API falls back to title. |
| BRE-CNT-002 | Social profile URLs are empty | Blocked by missing owner information/assets | Official profile URLs were not invented. Generic fallback social links were removed. |
| BRE-CNT-003 | Google rating is shown without review texts | Fixed / Requires external account access | Homepage now renders Google review texts when the Places payload includes them. Live review texts still depend on the Google Places response. |
| BRE-AN-001 | GA4 does not honor Do Not Track / GPC | Fixed | GA4 now uses the same privacy-signal gate as first-party analytics. |
| BRE-SEC-005 | Staff gallery API accepts a free-form image path | Fixed | Staff image paths are limited to stored `gallery/`, `staff-uploads/`, or `media/` paths. |
| BRE-SEC-001 | Admin email allowlist is bypassed by any role | Fixed | Panel entry now requires the allowlist or a known staff/admin role. Unknown roles cannot enter. |
| BRE-SEC-002 | Staff post edit route binding is unscoped | Fixed | Staff Posts, Gallery Items, Gallery Videos, and External Media now bind records through the same staff scope as the list query. |
| BRE-SEO-003 | Search Console verification is not configured | Blocked by missing owner information/assets | No verification token was invented. |
| BRE-SEC-003 | Captcha is not active in the public frontend | Requires external account access | Captcha keys and the production enablement decision were not available. |
| BRE-SEC-004 | Account change endpoints lack dedicated throttles | Fixed | Change password, mobile, and email now use the customer-login throttle. |
| BRE-SEC-006 | Staff reject notes are unbounded | Fixed | Reject notes are limited to 500 characters. |
| BRE-SEC-007 | No Content-Security-Policy or HSTS | Fixed | HSTS is sent on HTTPS responses. A strict CSP was not added because Nuxt, Filament, Maps, and GA would need a separately verified policy. |
| BRE-SEC-008 | Trusted proxies set to all | Fixed | Laravel now trusts only local reverse-proxy addresses. |
| BRE-ADM-003 | Customers and Newsletter admin are list-only | Fixed | Newsletter list now includes an Unsubscribe action. Customers remain list-only because account records are customer-owned. |
| BRE-ADM-004 | External media reject has no reason | Fixed | External media rejection now requires a reason. |
| BRE-ADM-005 | Hidden Gallery Videos resource still has CRUD routes | Fixed | Legacy Gallery Videos resource access is disabled. |
| BRE-ADM-006 | Three Filament resources share the Testimonial model | Already fixed | Existing type scopes remain in place; no mixed public payload was reproduced. |
| BRE-DB-001 | Missing indexes on inquiry follow-up and source | Fixed | Indexes added for `follow_up_at` and `source`. |
| BRE-PERF-001 | Public list APIs are unbounded | Not reproducible | Current catalogue size is small, and the public frontend still expects full lists. Pagination was not introduced in this release. |
| BRE-PERF-002 | SEO endpoints are uncached | Fixed | SEO show/resolve payloads are cached and invalidated with content cache flushes. |
| BRE-FE-007 | Registration fields lack accessible names | Fixed | Register modal fields now have labels and accessible names. |
| BRE-FE-008 | No Nuxt layouts or route middleware | Already fixed | Account page already gates unauthenticated visitors with a login prompt. A layout refactor was not required. |
| BRE-CNT-004 | Vendor page publishes unfinished-product copy | Fixed | Roadmap language was replaced with the current enquiry process. |
| BRE-CNT-005 | Several gallery categories have no photos | Fixed | Empty categories now show “Real Photos Coming Soon”. No substitute photographs were added. |
| BRE-CNT-006 | FAQ slug still uses “balaji-events” | Already fixed | Existing slug kept so current URLs and sitemap entries stay valid. |
| BRE-SEO-006 | Homepage canonical slash differs from sitemap loc | Fixed | Generated homepage canonicals use the official origin without a trailing slash, matching the sitemap. |
| BRE-SEO-007 | Facebook Pixel setting is unused | Fixed | Unused Pixel field is disabled in admin and is not loaded on the public site. |
| BRE-PROD-001 | Laravel `/up` is not publicly available | Fixed | Nuxt now proxies `/up` to Laravel. Deploy already probes Laravel `/up` on localhost. |
| BRE-WIP-001 | Untracked Room Allocation code is incomplete relative to RBAC | Already fixed | Room Allocation remains untracked and was not deployed. |
| BRE-AN-002 | GA4 SPA tracking depends on enhanced measurement | Requires external account access | GA4 property enhanced-measurement settings could not be opened. The plugin already sends a controlled first page view. |
| BRE-FE-009 | Hardcoded contact fallbacks contain obsolete NAP | Fixed | Fallbacks now use `+91 9672155556` and the confirmed location `Jhunjhunu, Rajasthan, India`. |

## Owner confirmation still required

- Official street address: Golai Mod versus Ward No.22
- Official social profile URLs
- Google Search Console verification token or DNS confirmation
- Captcha provider keys and production enablement
- GA4 enhanced-measurement confirmation
- Genuine photographs for empty gallery categories
- Google Places review texts, if the live API continues to return an empty `reviews` array
