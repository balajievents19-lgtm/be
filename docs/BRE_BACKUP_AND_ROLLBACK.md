# Backup and rollback — Balaji Royal Events

Production deploys run `deploy/deploy.sh` only. The script never edits Fageriya, port 3001, Nginx site files, DNS, or SSL, and it never overwrites `backend/.env`.

## Backup before migrate

Each deploy writes:

- `/var/www/balajiroyalevents/backups/db-YYYYMMDDTHHMMSSZ.sql`
- `/var/www/balajiroyalevents/backups/media-YYYYMMDDTHHMMSSZ.tgz`

The deploy stops if either file is missing or empty. `BACKUP_OK` is logged with byte counts.

## Safe rollback

1. Keep the previous Git SHA.
2. Restore that SHA on `/var/www/balajiroyalevents/current`.
3. Re-run `deploy/deploy.sh`.
4. Confirm `/up`, homepage, `/api/home`, sitemap, robots, and unauthenticated `/api/room-events` = 401.
5. If a migration must be reversed, restore the matching database dump. Do not run `migrate:fresh`, `db:wipe`, or truncate production tables.
6. Do not import the local database into production.
