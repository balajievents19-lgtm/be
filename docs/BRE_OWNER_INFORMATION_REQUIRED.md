# Balaji Royal Events — Owner Information Required

**Date:** 22 December 2026  
**Purpose:** One consolidated request after remediation. Safe public fallbacks are already live.

Confirmed and already in use:

- Business name: Balaji Royal Events
- Official phone: +91 9672155556
- Primary location published while the street address is unconfirmed: Jhunjhunu, Rajasthan, India
- Public email currently published: balajievents19@gmail.com
- GA4 ID currently published: G-Z7BBNY3S93
- Search Console verification meta is present on the homepage

## 1. Official street address

**Required value:** The single official street address. Settings still store `Golai Mod, Road No.3, Near JM Bajaj Bike Agency, Jhunjhunu, ( Rajasthan )`. The office record still stores `Ward No.22, Near Jm Bajaj Bike Agency`, pincode 333001.  
**Why:** Customers, maps, and LocalBusiness schema need one NAP.  
**Where used:** Contact page, footer, about contact block, office API, JSON-LD.  
**Current public fallback:** `Jhunjhunu, Rajasthan, India`. Conflicting street values are not published.  
**Blocks launch:** No.

## 2. Official social profile URLs

**Required value:** Exact Facebook, Instagram, YouTube, LinkedIn, and/or X profile URLs, only if they exist. Example: a full profile URL, not `https://instagram.com`.  
**Why:** Live settings social fields are null. Generic homepage URLs are rejected.  
**Where used:** Footer, settings, schema `sameAs`.  
**Current public fallback:** Social icons stay omitted.  
**Blocks launch:** No.

## 3. Approved package prices

**Required value:** Approved public price for each package.

- Royal Wedding Package (Alsisar): previously showed `Starting ₹13,99,999` while stored amount was `499999.00`
- Heritage Wedding Package – Mandawa: previously showed `Starting ₹10,49,999` with an empty stored amount
- Wedding & Event Package – Jhunjhunu: no price published

**Why:** Displayed prices must match the business offer.  
**Where used:** `/packages`, package enquiry links.  
**Current public fallback:** Enquire for Pricing. Enquiry links still work.  
**Blocks launch:** No.

## 4. Genuine photographs for empty gallery categories

**Required value:** Original or authorized photographs for SFX Effects, Photography, Catering, Hospitality, Makeup, Corporate Event, and Invites & Gifts.  
**Why:** Those categories show Real Photos Coming Soon. Stock, AI, competitor, or fabricated event photos must not be added.  
**Where used:** Gallery category pages. Homepage gallery lists only categories that already have photos.  
**Current public fallback:** Coming Soon. Categories were not deleted.  
**Blocks launch:** No.

## 5. Founder / team photograph

**Required value:** Authorized photograph of the published team member, currently Vikas Sharma, Founder & Event Director.  
**Why:** The team record photo is null.  
**Where used:** `/about`.  
**Current public fallback:** Text-led card with initials.  
**Blocks launch:** No.

## 6. Optional About photograph

**Required value:** Genuine About image, if the owner wants one.  
**Why:** `about.image` is null.  
**Where used:** `/about`.  
**Current public fallback:** Text-led layout.  
**Blocks launch:** No.

## 7. Verified business statistics

**Required value:** Confirmation or replacement of 2000+ Weddings Planned, 120+ Destination Events, 1200+ Happy Families, 8+ Years of Experience.  
**Why:** These figures were published without recorded confirmation.  
**Where used:** Homepage stats.  
**Current public fallback:** Numeric claims are unpublished. The homepage shows non-numeric planning copy. Set `PUBLIC_STATISTICS_VERIFIED=true` only after confirmation.  
**Blocks launch:** No.

## 8. Service-area confirmation for Jaipur

**Required value:** Whether Balaji Royal Events serves Jaipur.  
**Why:** The contact FAQ previously mentioned Jaipur.  
**Where used:** `/faq/how-can-i-contact-balaji-events`.  
**Current public fallback:** The FAQ now lists Jhunjhunu, Mandawa, Alsisar, Khetri and nearby areas.  
**Blocks launch:** No.

## 9. Google Places review texts

**Required value:** Confirmation that the Places integration should return review texts, or acceptance that only rating and count will show.  
**Why:** Live API returns rating 4.9, 26 reviews, and an empty `reviews` array. Review quotes must not be invented.  
**Where used:** Homepage Google Reviews section.  
**Current public fallback:** Rating, count, and Maps link. No empty quote cards.  
**Blocks launch:** No.  
**External access:** Google Places / Business account if a configuration change is needed.

## 10. Captcha keys and enablement decision

**Required value:** Whether production captcha should be enabled, plus Turnstile site key and secret if yes.  
**Why:** Backend support exists and is disabled. The frontend has no widget.  
**Where used:** Registration, login, and other protected public forms if enabled.  
**Current public fallback:** Captcha stays off.  
**Blocks launch:** No.

## 11. Analytics and Search Console account confirmation

**Required value:** Confirmation from the GA4 property that page views and SPA navigations are recorded once, and confirmation that the Search Console property is verified.  
**Why:** The GA4 ID and verification meta are published. Private account data was not opened.  
**Where used:** Analytics reporting and indexing operations.  
**Current public fallback:** Existing integration remains. Do not request indexing for every URL.  
**Blocks launch:** No.

## 12. Staging admin access and production operations evidence

**Required value:** Staging or production admin credentials for a later live CRUD check, plus backup schedule, last successful backup, restore-test evidence, and monitoring/log access.  
**Why:** Filament was inventoried from source. Production shell, backups, restore, and logs were not inspected.  
**Where used:** Admin audit and infrastructure audit.  
**Current public fallback:** Source-level checks only. Live CRUD and recovery remain unverified.  
**Blocks launch:** No.

## Not requested

- Official phone: already confirmed and live.
- Business name and Jhunjhunu location: already confirmed.
- Invented testimonials, ratings, team identities, or package inclusions.
- Fageriya information of any kind.
