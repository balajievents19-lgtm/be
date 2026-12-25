# Balaji Royal Events — GA4 and SEO deployment

**Date:** 25 December 2026  
**Site:** https://www.balajiroyalevents.com/  
**Rollback point before this cycle:** `3f91f9913b68c6eec657bc13ae06b135db7056dc`  
**Current production commit:** `f1b6ab234eca9316d6d885f02e51888a41a84548`

Nginx, DNS, SSL, Fageriya, and production secrets were not modified. `deploy/deploy.sh` still takes backups before `migrate --force`.

## Deploys

| Commit | Purpose | CI | Deploy |
|---|---|---|---|
| `706a71e54a61ffabc14664f2be2eb8b7c5c2d2e4` | `generate_lead` after saved enquiry; Jhunjhunu titles, schema, service links, homepage H1 | https://github.com/balajievents19-lgtm/be/actions/runs/51794076107 | https://github.com/balajievents19-lgtm/be/actions/runs/51794076133 |
| `f1b6ab234eca9316d6d885f02e51888a41a84548` | Unique homepage title; packages and contact H1s | https://github.com/balajievents19-lgtm/be/actions/runs/51795326094 | https://github.com/balajievents19-lgtm/be/actions/runs/51795326226 |

Both CI and Deploy production runs completed successfully.

## Migrations applied on deploy

- `2026_12_25_160000_improve_jhunjhunu_service_seo`
- `2026_12_25_170000_unique_homepage_seo_title`

These update CMS SEO title/description fields and flush content cache. They do not restore previous CMS copy on rollback of the migration `down()` method. Application rollback remains the previous successful SHA plus a normal deploy.

## Live confirmation after `f1b6ab23`

- Homepage title and H1 updated
- Priority service titles updated
- Packages and contact titles and H1s updated
- Guest enquiry forms remain available
- Sitemap and robots remain reachable
- GA4 measurement id unchanged

## Remaining access-dependent tasks

1. Mark `generate_lead` as a GA4 Key Event. See `docs/BRE_GA4_EVENT_VERIFICATION.md`.
2. Confirm the event in GA4 DebugView and Realtime with one owner-approved labelled test enquiry.
3. Open Search Console for sitemap processing, indexing, coverage, and post-deploy queries.
4. Read field Core Web Vitals in Search Console.
5. One-hop HTTP apex redirect still needs authorized Nginx access and a rollback plan.
6. Isolated backup restore still needs production shell access.
7. Admin CRM confirmation of a labelled live lead needs an authorized staff session. This cycle did not create a production enquiry.
