# Balaji Royal Events — Complete A-to-Z Audit

Date: 25 December 2026 (Asia/Kolkata)  
Live site: https://www.balajiroyalevents.com/  
Repository: `balajievents19-lgtm/be`  
Production SHA after this cycle: `f6238ca66ef75c83ce8a0562243efda98718bc79`  
Previous live baseline at cycle start: `1c210edc30b83e55f6926b4456895d0698dc3b57`  
Prompt baseline `6581dcb9` was older than live and was not used as the deploy target.

Business lock preserved: Balaji Royal Events, Jhunjhunu, Rajasthan, India; +91 9672155556; balajievents19@gmail.com; Instagram https://www.instagram.com/balajieventjjn/; GA4 `G-Z7BBNY3S93`; Search Console token unchanged. Fageriya and port 3001 were not modified.

## Scope and method

Live production was inspected first: homepage, about, services, wedding planning, gallery, packages, contact, FAQ, robots, sitemap, health, admin login wall, redirects, NAP, schema, and mobile layouts. Repository code, Laravel tests, frontend lint/typecheck/unit/build, and live Playwright were then used to confirm remaining genuine defects.

This cycle implemented code-level fixes, deployed through GitHub Actions `Deploy production`, and re-verified the live site. Admin CRM screens, Search Console, GA4 console, VPS backup listing, and isolated restore were not opened because authorized credentials/SSH were unavailable.

## What was already in place

- Public pages render with one H1, canonical www URLs, robots.txt, and sitemap.xml.
- NAP, Instagram, Google review summary 4.9 / 26, and package enquiry links are live.
- Estimate → Convert to Bill → unlimited payments → optional UTR/cheque fields → cheque pending/clear/bounce → one receipt per payment → Customer Ledger already existed from `1c210edc`.
- Billing PDFs and admin billing routes remain behind admin authentication.
- Analytics storage remains UTC; display/filters use Asia/Kolkata.

## Genuine deficiencies found and fixed in this cycle

1. Public enquiry was login-gated on homepage, contact, and service forms. Guests saw “Login Required” and `POST /api/contact` returned 401 `customer_auth_required`.
2. Share Your Story required a guest contact POST that failed for the same reason, and email was optional while the API required it.
3. GA4 `page_view` was sent on first load only; Nuxt client navigations were not guaranteed a page_view.
4. Invoice/receipt/estimate numbering used the application clock year rather than Asia/Kolkata.
5. Cancelled invoices could still appear in unpaid/partial/paid lists, billing dashboard totals, and customer ledger.
6. Invoice PDF used a TAX INVOICE label without a published GSTIN.
7. Payment attachment paths were not strictly confined to `billing-attachments/`.
8. Invoice view lacked deposited-cheque action, receipt download, and IST audit history.
9. Contact form used `isExactTenDigitMobile` without importing it.

Logged-in unverified customers remain blocked until verification. Honeypot, throttle, CSRF/Sanctum, and 10-digit mobile validation remain in place.

## Live verification after deploy `f6238ca6`

- `/up` reports Application up.
- Homepage shows **Send Enquiry** and no Login Required banner.
- Contact form is usable without login; empty submit shows field errors.
- Service inquiry name/email/phone fields are editable for guests.
- Guest `POST /api/contact` with an invalid mobile returns 422, not 401. A successful production lead was not created, to avoid adding uncleared live CRM rows.
- GA4 measurement ID `G-Z7BBNY3S93` loads; SPA navigation from a service page to `/about` emitted `page_view` for `/about`. Phone and WhatsApp conversion tests passed on live Playwright.
- `/admin/login` is the sign-in wall. `/admin/billing`, `/admin/billing/invoices`, and `/admin/billing/customer-ledger` redirect to `/admin/login`.
- Sitemap and robots remain reachable. Search Console token remains in homepage HTML.
- Viewports 320, 360, 390, 430, and 768 showed no horizontal overflow on the inspected pages.
- HTTP apex still 301s to HTTPS apex, then HTTPS apex 301s to www. Nginx was not changed.

## Remaining dependencies

| Item | Status | Needed |
| --- | --- | --- |
| Admin billing Convert to Bill, payments, receipts, ledger on live | ACCESS_REQUIRED | Authorized admin session |
| Live labelled enquiry save and `generate_lead` after success | ACCESS_REQUIRED | Authorized cleanup path or owner-approved labelled test lead |
| Search Console coverage/indexing | EXTERNAL_PLATFORM_DEPENDENCY | Search Console access |
| GA4 DebugView / conversion confirmation | EXTERNAL_PLATFORM_DEPENDENCY | GA4 property access |
| Google Business Profile edits | ACCESS_REQUIRED | GBP account access; no street address or hours were invented |
| VPS backup listing, checksum, isolated restore | ACCESS_REQUIRED | Production shell |
| HTTP apex one-hop redirect | ACCESS_REQUIRED | Nginx backup, `nginx -t`, authorized reload |
| Founder photograph | OWNER_DEPENDENCY | Owner-supplied genuine photo; About remains text-led with initials |
| Google review texts | EXTERNAL_PLATFORM_DEPENDENCY | Places API currently returns rating/count only |
| Empty gallery categories | OWNER_DEPENDENCY | Genuine photographs; live copy correctly says Real Photos Coming Soon |

## Acceptance notes

Code-level defects identified in this cycle were fixed, tested, and deployed. Public enquiry UI is live. Billing workflow remains implemented and covered by Laravel tests; live admin execution is unverified without login. Ranking, indexing, and GBP changes are not claimed.
