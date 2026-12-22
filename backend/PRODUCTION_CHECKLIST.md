# Production checklist — Balaji Royal Events

Use before go-live and after each production deploy.

## Infrastructure

- [ ] Ubuntu 24.04 LTS provisioned
- [ ] PHP 8.3-FPM + required extensions
- [ ] MySQL 8 database + app user (least privilege)
- [ ] Nginx site enabled; `nginx -t` clean
- [ ] SSL certificates installed (Certbot / Cloudflare Full strict)
- [ ] Supervisor: queue worker + Nuxt process running
- [ ] Cron: `schedule:run` every minute
- [ ] Firewall: 80/443 open; SSH restricted; MySQL not public

## Backend env

- [ ] `.env` from `.env.production.example`
- [ ] `APP_ENV=production`, `APP_DEBUG=false`
- [ ] `APP_KEY` set
- [ ] `APP_URL` = `https://www.balajiroyalevents.com`
- [ ] `SITE_URL` / `FRONTEND_URL` = `https://www.balajiroyalevents.com`
- [ ] `ADMIN_EMAILS` includes all Filament users
- [ ] DB credentials verified
- [ ] Mail SMTP tested
- [ ] Queue + cache drivers chosen (`database` or `redis`)
- [ ] `PUBLIC_STATISTICS_VERIFIED` remains `false` until the owner confirms homepage figures
- [ ] Captcha stays disabled until Turnstile site and secret keys are supplied

## Protected media

Public originals are not served from a world-readable `/storage` symlink.

- Display images are served by Laravel at `/protected-media/...` with signed or gated tokens.
- `deploy/deploy.sh` removes `backend/public/storage` when it is a symlink.
- Do not run `php artisan storage:link` as a public-media step.
- Admin/Filament may still read files through authenticated Laravel routes.
- Gallery downloads of originals require a verified customer session.

## Frontend env / build

- [ ] Browser API calls use same-origin `/api`
- [ ] `pnpm build` succeeds on the server
- [ ] Nuxt process listens on the configured localhost port only
- [ ] Nginx proxies the public host to Nuxt

## Release commands

Follow `deploy/deploy.sh`. Typical sequence:

- [ ] `composer install --no-dev --optimize-autoloader`
- [ ] `php artisan migrate --force`
- [ ] `php artisan optimize:clear` then rebuild caches
- [ ] `php artisan queue:restart`
- [ ] `pnpm install --frozen-lockfile && pnpm build`
- [ ] Restart Nuxt after build

Do not run `migrate:fresh`, `db:wipe`, or truncate production tables.

## Cache invalidation

CMS saves flush `App\Support\ContentCache` keys, including:

- `api.content.home`
- `api.content.settings`
- `api.content.seo.home`
- `api.content.seo.website`
- module keys for gallery, blog, FAQ, packages, and navigation

After a content or SEO change, confirm `/api/seo` and `/api/seo/resolve?type=home` still return distinct titles.

## Functional smoke

- [ ] `GET /up` → 200
- [ ] `GET /api/home` → 200 JSON
- [ ] Homepage, About, Services, Gallery, Blog, FAQ, Contact render
- [ ] Contact form → CRM enquiry
- [ ] Newsletter form → subscriber row
- [ ] Filament CMS edit reflects on site after cache flush
- [ ] `sitemap.xml` + `robots.txt` reachable
- [ ] Trailing-slash URLs 301 to the non-slash canonical path
- [ ] Mobile viewport check on homepage + contact
- [ ] Unauthenticated `/api/room-events` returns 401. Staff use `/admin/room-allocation`.

## Verification commands

```bash
curl -I https://www.balajiroyalevents.com/up
curl -sS https://www.balajiroyalevents.com/api/seo
curl -sS "https://www.balajiroyalevents.com/api/seo/resolve?type=home"
curl -I https://www.balajiroyalevents.com/about/
curl -I https://www.balajiroyalevents.com/api/room-events
# Unauthenticated room-events must return 401. Authenticated staff use /admin/room-allocation.
```

## Rollback

1. Keep the previous release directory or Git SHA.
2. Restore that SHA on the server.
3. Re-run `deploy/deploy.sh` without editing Nginx, DNS, or SSL.
4. Confirm `/up`, homepage, `/api/home`, and unauthenticated `/api/room-events` = 401.
5. If a release must be reversed, restore the previous Git SHA and re-run `deploy/deploy.sh`. Database dumps are in `/var/www/balajiroyalevents/backups`.
6. Do not restore by wiping the production database.

## Ops

- [ ] Log rotation confirmed
- [ ] DB backup scheduled + restore tested
- [ ] Upload disk backup scheduled
- [ ] Monitoring / uptime ping on `/up` and homepage
- [ ] Search Console + Analytics IDs set in admin SEO settings
- [ ] Laravel and PHP-FPM logs reviewed after deploy

## Sign-off

| Role | Name | Date |
|------|------|------|
| Engineering | | |
| Content / Admin | | |
