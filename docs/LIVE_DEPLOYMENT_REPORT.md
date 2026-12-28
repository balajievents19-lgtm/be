# Balaji Royal Events — Live deployment report

**Date:** 28 December 2026  
**Application code change this cycle:** none  
**Docs handoff commit deployed:** `81ec8055c62a987f9a90fe476fd26dfd0ac6e24f`  
**Why a deploy ran:** pushing reports to `main` starts the existing `Deploy production` workflow  
**CI:** https://github.com/balajievents19-lgtm/be/actions/runs/52234464853 — success  
**Deploy:** https://github.com/balajievents19-lgtm/be/actions/runs/52234464911 — success  
**Previous production commit:** `1998588f7dff1fb1807fad8cade8a6d508f84a1e`

## What this deploy contained

Documentation only. No application source, migration, Nginx, DNS, SSL, `.env`, customer data, media, or admin-account change was included.

## Live health after deploy `52234464911`

| Check | Result |
|---|---|
| Homepage | 200; title and H1 unchanged |
| Contact / packages | 200 |
| `/up` | 200 |
| `/api/home` | 200 |
| sitemap / robots | 200 |
| `/api/room-events` | 401 |
| `/admin` | 302 to login |
| Guest Send Enquiry | still visible |

No production enquiry was created. Live VPS git SHA was not independently read because SSH from this workstation was denied. Deploy success is based on the GitHub Actions conclusion plus public health checks.

## Backup and rollback

`deploy/deploy.sh` is designed to write a fresh Balaji backup before migrate. This cycle could not list backup files without VPS shell access. Rollback SHA if needed: `1998588f7dff1fb1807fad8cade8a6d508f84a1e`. See `docs/LIVE_ROLLBACK_GUIDE.md`.

## Next deploy gate

Do not start another application repair deploy until ChatGPT review approves the next production change.
