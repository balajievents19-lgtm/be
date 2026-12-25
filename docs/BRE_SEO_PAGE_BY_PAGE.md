# Balaji Royal Events — SEO page-by-page changes

**Date:** 25 December 2026  
**Live commit:** `f1b6ab234eca9316d6d885f02e51888a41a84548`  
**Canonical host:** `https://www.balajiroyalevents.com`

Search Console 28-day figures below are the starting observations supplied for this task. They were not re-exported from Search Console in this cycle. No ranking change is claimed.

| Page | Starting observation | Live title | Live H1 | Canonical |
|---|---|---|---|---|
| `/` | 214 impressions, 7 clicks | Wedding Planner & Event Management in Jhunjhunu \| Balaji Royal Events | Wedding Planning in Jhunjhunu | `https://www.balajiroyalevents.com` |
| `/services/wedding-planning` | 44 impressions, 4 clicks | Wedding Planner in Jhunjhunu \| Balaji Royal Events | Wedding Planning | `https://www.balajiroyalevents.com/services/wedding-planning` |
| `/services/catering-live-counters` | 60 impressions, 2 clicks | Catering Services in Jhunjhunu \| Balaji Royal Events | Catering & Live Counters | `https://www.balajiroyalevents.com/services/catering-live-counters` |
| `/services/dj-sound-entertainment` | 57 impressions, 0 clicks | DJ Sound and Entertainment in Jhunjhunu \| Balaji Royal Events | DJ, Sound & Entertainment | `https://www.balajiroyalevents.com/services/dj-sound-entertainment` |
| `/services/wedding-decor-design` | 28 impressions, 0 clicks | Wedding Decoration in Jhunjhunu \| Balaji Royal Events | Wedding Décor & Design | `https://www.balajiroyalevents.com/services/wedding-decor-design` |
| `/services/stage-lighting-led` | 23 impressions, 0 clicks | Stage Lighting and LED in Jhunjhunu \| Balaji Royal Events | Stage, Lighting & LED | `https://www.balajiroyalevents.com/services/stage-lighting-led` |
| `/packages` | 40 impressions, 1 click | Wedding Packages in Jhunjhunu, Mandawa & Alsisar \| Balaji Royal Events | Wedding Packages in Jhunjhunu | `https://www.balajiroyalevents.com/packages` |
| `/contact` | 18 impressions, 1 click | Wedding Enquiry & Contact in Jhunjhunu \| Balaji Royal Events | Wedding Enquiry & Contact in Jhunjhunu | `https://www.balajiroyalevents.com/contact` |
| `/services/tent-mandap-venue-setup` | priority service page | Tent and Mandap Setup in Jhunjhunu \| Balaji Royal Events | Tent, Mandap & Venue Setup | `https://www.balajiroyalevents.com/services/tent-mandap-venue-setup` |

Homepage and wedding-planning titles are unique after `f1b6ab23`.

## Descriptions now live

- Home: Balaji Royal Events plans weddings and celebrations in Jhunjhunu, Mandawa, Alsisar and nearby Rajasthan, with décor, tent setup, catering and entertainment.
- Wedding planning: Plan a wedding in Jhunjhunu, Mandawa or Alsisar with Balaji Royal Events. Share your dates and venue for planning, décor and event-day coordination.
- Wedding décor: Wedding decoration and royal venue styling in Jhunjhunu, Mandawa and Alsisar, including stage, floral, mandap and reception décor.
- DJ: DJ, sound and wedding entertainment in Jhunjhunu, Mandawa and Alsisar for sangeet, reception and family celebrations.
- Catering: Wedding catering and live counters in Jhunjhunu, Mandawa and Alsisar for weddings and family celebrations.
- Stage lighting: Wedding stage, lighting and LED setup in Jhunjhunu, Mandawa and Alsisar for receptions and celebration venues.
- Tent and mandap: Tent, mandap and venue setup for weddings in Jhunjhunu, Mandawa, Alsisar Mahal and nearby Rajasthan destinations.
- Packages: Compare Balaji Royal Events wedding packages for Jhunjhunu, Mandawa and Alsisar, then enquire for current availability and pricing.
- Contact: Call, WhatsApp or send a wedding enquiry to Balaji Royal Events in Jhunjhunu, Rajasthan. Phone +91 9672155556.

## On-page changes

- Homepage enquiry CTA remains **Send Enquiry** and is available without login.
- Service pages show Jhunjhunu / Mandawa / Alsisar coverage, related-service links, packages, gallery, and contact.
- Service images use alt text `{service} by Balaji Royal Events in Jhunjhunu, Rajasthan`.
- Packages page adds coverage copy and links to services, gallery, and contact. Enquire Now is unchanged. Prices were not invented.
- Contact page keeps phone, WhatsApp, email, and Jhunjhunu address. Guest form remains available without login.
- Existing URLs were preserved. No doorway pages were added.

## Structured data

Live `/api/seo/resolve` still returns Organization, LocalBusiness, WebSite, and BreadcrumbList. Home also returns FAQPage. Service pages return Service.

LocalBusiness:

- name: Balaji Royal Events
- telephone: +91-9672155556
- email: balajievents19@gmail.com
- address: Jhunjhunu, Rajasthan, IN
- areaServed: Jhunjhunu, Mandawa, Alsisar, Rajasthan

No street address, rating, review, or opening hours were invented in schema. Contact page still displays the existing CMS hours already published on the site.

## Search Console and technical checks

Public checks completed:

- `https://www.balajiroyalevents.com/sitemap.xml` returns 200 with 49 URLs, including the priority pages
- `robots.txt` returns 200 and references the sitemap
- `google-site-verification` remains on the homepage
- HTTPS www is the canonical host
- `/about/` 301 to `/about`
- unknown path returns branded 404

Not completed, because Search Console was not opened:

- sitemap submission / processing status
- indexed vs excluded URLs
- query report after this deploy
- coverage errors

A URL in the sitemap is not treated as proof of indexing.
