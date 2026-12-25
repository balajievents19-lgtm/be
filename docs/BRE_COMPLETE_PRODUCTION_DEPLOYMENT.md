# Balaji Royal Events — Complete Production Deployment

Date: 25 December 2026 (Asia/Kolkata)  
Approved workflow: push to `main` → GitHub Actions `ci` and `Deploy production` → `deploy/deploy.sh` on the Balaji VPS.  
No new deploy mechanism was introduced. Nginx, DNS, SSL, Fageriya, and port 3001 were not modified.

## Release

| Item | Value |
| --- | --- |
| Commit | `f6238ca66ef75c83ce8a0562243efda98718bc79` |
| Message | Allow guest enquiries and close remaining billing IST and audit gaps. |
| Previous live SHA | `1c210edc30b83e55f6926b4456895d0698dc3b57` |
| CI | https://github.com/balajievents19-lgtm/be/actions/runs/51763471759 — success |
| Deploy | https://github.com/balajievents19-lgtm/be/actions/runs/51763471742 — success |
| Deploy jobs | Validate Balaji layout, Laravel tests, Frontend checks, Deploy Balaji VPS — all success |

A later local Playwright selector fix in `frontend/e2e/smoke.spec.ts` was verified against the live site and is not required for the production enquiry UI.

## Pre-deploy checks

- Laravel `php artisan test --compact`: 373 passed.
- Frontend lint, typecheck, unit tests (61), and production build: passed.
- Migrations in this cycle: none. Existing production `.env` and secrets were not edited.
- Destructive database commands were not used.
- Unrelated dirty docs and temporary scripts were not committed.

## Backup and migration safety

`deploy/deploy.sh` takes database and media backups before `migrate --force`. This cycle added no migrations. Independent backup listing, checksums, and isolated restore require VPS shell access and were not performed. Deploy is not claimed to include a verified restore drill.

## Live verification after deploy

| Check | Result |
| --- | --- |
| https://www.balajiroyalevents.com/up | Application up |
| Homepage | Send Enquiry visible; Login Required absent |
| Contact | Form usable without login; validation errors on empty submit |
| Service inquiry | Guest name/email/phone editable |
| Guest API | Invalid mobile returns 422, not 401 |
| SEO | Homepage title, canonical, Search Console token, LocalBusiness schema present |
| Sitemap / robots | 200 / reachable |
| GA4 | `G-Z7BBNY3S93` loads; SPA `page_view` for `/about` observed |
| Phone / WhatsApp | Live Playwright conversion test passed |
| Admin | `/admin/login` sign-in wall; billing URLs redirect to login |
| NAP | Jhunjhunu, Rajasthan, India; +91-9672155556; balajievents19@gmail.com |
| Instagram | https://www.instagram.com/balajieventjjn/ |
| Mobile | 320/360/390/430/768 inspected pages had no horizontal overflow |

A successful production enquiry was not submitted, so a live lead row and live `generate_lead` after save were not created.

## Not verified on live

- Admin Convert to Bill, payments, receipts, ledger, analytics, and permissions beyond the login wall.
- Search Console indexing and ranking.
- GA4 console / DebugView.
- Google Business Profile.
- Backup restore.
- HTTP apex one-hop redirect.

## Rollback

If a rollback is required, use the approved Git workflow to restore `1c210edc` on `main` and allow `Deploy production` to run. Do not use `migrate:fresh`, `db:wipe`, or local database imports.
