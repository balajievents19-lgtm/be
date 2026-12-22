# Balaji Royal Events — Production deployment report

**Date:** 23 December 2026  
**Current production commit:** `a2ce2a116d9ee2266255c73e14b0ed1702f9c2f9`  
**Current deploy run:** `51153042197`  
**Application deploy that first published Room Allocation:** `4413d7f7` / `51151323820`  
**CI run:** `51153042131`  
**Site:** https://www.balajiroyalevents.com/

## Result

Deploy production succeeded. The live site was rechecked after the workflow finished.

| Job | Result |
|---|---|
| Validate Balaji layout | success |
| Laravel tests | success |
| Frontend checks | success |
| Deploy Balaji VPS | success |

VPS deploy started `2026-12-22T19:39:51Z` and finished `2026-12-22T19:41:20Z`.

## What was deployed

- Completed Room Allocation staff module and additive migrations
- Regression tests, CI gates, and deploy backup step
- CI test `APP_KEY` for Laravel checks
- Root tsconfig correction so a clean checkout can build the frontend

Not deployed: temporary scripts, audit CSV/MD source files that remain untracked, Lighthouse artifacts, local `.env`, local database.

## Safety

- Fageriya was not modified.
- Production `.env` was not overwritten.
- Local database was not imported.
- Existing gallery, packages, reviews, testimonials, GA4, and Search Console token remained live.
- `deploy/deploy.sh` requires a non-empty database dump and media archive before migrate.
- Backup filenames were not read back because GitHub job logs returned 403 without authentication and the production shell was not opened.

## Live confirmation

- Homepage and main public pages returned 200.
- `/api/room-events` returned 401.
- `/admin/room-allocation` redirected to login.
- Packages remained Enquire for Pricing.
- Gallery remained 30 photos across 14 categories.

## Rollback

Follow `docs/BRE_BACKUP_AND_ROLLBACK.md`. Do not run destructive database commands.
