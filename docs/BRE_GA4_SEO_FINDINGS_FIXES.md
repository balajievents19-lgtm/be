# Balaji Royal Events — GA4 conversion and local SEO findings and fixes

**Date:** 25 December 2026  
**Production:** https://www.balajiroyalevents.com/  
**Start of this cycle:** `3f91f9913b68c6eec657bc13ae06b135db7056dc`  
**Prompt baseline referenced:** `f6238ca6` (guest-enquiry deploy). Older baseline `6581dcb9` was not used.  
**Application commits:** `706a71e54a61ffabc14664f2be2eb8b7c5c2d2e4`, then `f1b6ab234eca9316d6d885f02e51888a41a84548`  
**Current production commit:** `f1b6ab234eca9316d6d885f02e51888a41a84548`  
**GA4 Measurement ID:** `G-Z7BBNY3S93` (unchanged)

Fageriya was not modified. NAP, sitemap, robots.txt, Search Console verification, Instagram, phone, WhatsApp, and existing analytics events were preserved. No production customer enquiry was created. No reviews, hours, street address, rankings, or traffic figures were invented.

## 1. Findings

| ID | Finding | Evidence |
|---|---|---|
| GA4-LEAD-001 | GA4 recorded `page_view` 222, `phone_click` 4, `whatsapp_click` 3, `form_start` 2, `generate_lead` 0, key events 0 | User-supplied GA4 counts. `form_start` is Google enhanced measurement, not site code. |
| GA4-LEAD-002 | Guest enquiry was already live after `f6238ca6`, but `generate_lead` still depended on gtag being ready, used `lead_source`, and had no saved-id dedupe | Source review of `googleAnalytics.ts` and enquiry forms |
| GA4-LEAD-003 | A successful live production enquiry had not been submitted in the previous cycle, so GA4 had no saved-lead conversion to count | Previous audit notes; this cycle still did not create a production lead |
| SEO-JH-001 | Priority pages had weaker Jhunjhunu titles: packages `Packages \| Balaji Royal Events`, contact `Contact Us \| Balaji Royal Events`, tent page focused on Alsisar Mahal | Live HTML before this cycle |
| SEO-JH-002 | Homepage H1 was `Unforgettable Moments` | Previous live snapshot |
| SEO-JH-003 | Service detail “Features” listed other service names rather than useful related-service links | Previous service page review |
| SEO-JH-004 | After the first SEO deploy, homepage and wedding-planning shared the same title | Live HTML after `706a71e5` |
| SCHEMA-001 | LocalBusiness already published name, phone, email, Jhunjhunu/Rajasthan, and areaServed. Service `areaServed` needed the same real coverage cities | `/api/seo/resolve` |
| GSC-001 | Public sitemap and verification meta are live. Search Console coverage, queries, and indexing status were not opened | No GSC account access |
| CWV-001 | Field Core Web Vitals were not available from Search Console. PageSpeed Insights returned 429 | Access / quota |
| REDIR-001 | HTTP apex still 301 to HTTPS apex, then 301 to www. Final URL is correct | Hop-by-hop live check |

## 2. Code-side fixes completed

### GA4 `generate_lead`

- Fire only after `/api/contact` returns a saved enquiry `id`.
- Require a numeric lead id. Reject missing ids.
- Send only `form_type`, `page_path`, and optional `service_category`.
- Never send name, mobile, email, or message text.
- Deduplicate with `sessionStorage` key `bre_ga_generate_lead:{id}`.
- Do not mark a lead tracked unless the measurement id and `gtag` are ready.
- Wired on homepage slider, contact page, service enquiry, and share-story forms.
- Preserved `phone_click` and `whatsapp_click`.

### Local SEO

- Homepage title: `Wedding Planner & Event Management in Jhunjhunu | Balaji Royal Events`
- Homepage H1: `Wedding Planning in Jhunjhunu`
- Unique service titles and descriptions for the six priority services
- Packages title, H1, intro, and internal links
- Contact title, description, and H1
- Service pages: descriptive image alt, related-service links, coverage sentence, packages/gallery/contact links
- Service schema `areaServed`: Jhunjhunu, Mandawa, Alsisar, Khetri, Rajasthan
- Existing URLs unchanged

## 3. What was not claimed

- `generate_lead` is **not** confirmed as a GA4 Key Event. Property admin access was unavailable.
- GA4 DebugView / Realtime were not opened.
- No page is claimed indexed merely because it is in the sitemap.
- No ranking or traffic improvement is claimed.
- Field LCP / INP / CLS were not measured this cycle.
- A labelled production CRM row was not created.

## 4. Related reports

- `docs/BRE_GA4_EVENT_VERIFICATION.md`
- `docs/BRE_SEO_PAGE_BY_PAGE.md`
- `docs/BRE_GA4_SEO_TEST_RESULTS.md`
- `docs/BRE_GA4_SEO_REMEDIATION_REGISTER.csv`
- `docs/BRE_GA4_SEO_DEPLOYMENT.md`
