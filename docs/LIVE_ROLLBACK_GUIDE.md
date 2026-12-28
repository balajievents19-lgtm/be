# Balaji Royal Events — Live rollback guide

**Date:** 28 December 2026  
**Known good deployed commit:** `81ec8055c62a987f9a90fe476fd26dfd0ac6e24f`  
**Previous application commit:** `1998588f7dff1fb1807fad8cade8a6d508f84a1e`  
**Deploy path:** GitHub `Deploy production` → `/var/www/balajiroyalevents/current/deploy/deploy.sh`

Fageriya, port 3001, DNS, and SSL are out of scope. Do not run `migrate:fresh`, `db:wipe`, or import a local database into production.

## If a later deploy must be reversed

1. Keep the previous Git SHA. The current known good SHA is `81ec8055c62a987f9a90fe476fd26dfd0ac6e24f`. The previous application SHA is `1998588f7dff1fb1807fad8cade8a6d508f84a1e`.
2. Restore that SHA on `main`.
3. Allow `Deploy production` to run `deploy/deploy.sh`.
4. Confirm `/up`, homepage, `/api/home`, sitemap, robots, and unauthenticated `/api/room-events` = 401.
5. If a migration must be reversed, restore the matching database dump from `/var/www/balajiroyalevents/backups`. Do not truncate production tables.
6. Do not overwrite production `.env`, customer data, uploaded media, or admin accounts.

## Backup files created by deploy

Each successful deploy is designed to write:

- `/var/www/balajiroyalevents/backups/db-YYYYMMDDTHHMMSSZ.sql`
- `/var/www/balajiroyalevents/backups/media-YYYYMMDDTHHMMSSZ.tgz`

This cycle could not list those files because SSH authentication was denied.

## This cycle

A docs-only deploy of `81ec8055` succeeded and public health checks passed. No rollback is required unless a later change fails.
