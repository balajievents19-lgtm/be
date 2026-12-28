# Balaji Royal Events — Live complete bug audit

**Date:** 28 December 2026 (Asia/Kolkata)  
**Site:** https://www.balajiroyalevents.com/  
**Workspace:** `C:\laragon\www\be`  
**Branch:** `main`  
**Local / GitHub HEAD at start:** `1998588f7dff1fb1807fad8cade8a6d508f84a1e`  
**Report commit:** `c67e40b4d920e5078156d895f29fdccc7ab1c136`  
**Last successful GitHub Deploy production:** https://github.com/balajievents19-lgtm/be/actions/runs/51796018761 (`1998588f`)  
**This cycle production deploy:** docs-only handoff `81ec8055` via https://github.com/balajievents19-lgtm/be/actions/runs/52234464911 — success; live health rechecked  
**Fageriya:** not accessed

This cycle inspected the live public site, public APIs, previous registers, and the local workspace. It did not start a new generic audit-only rewrite of already closed findings. No new confirmed critical or high application defect was reproduced on the live public site.

## Baseline relationship

| Item | Result |
|---|---|
| Local `main` | `1998588f`, tracking `origin/main` |
| GitHub `main` | `1998588f` |
| Last CI | https://github.com/balajievents19-lgtm/be/actions/runs/51796018746 — success |
| Last deploy | https://github.com/balajievents19-lgtm/be/actions/runs/51796018761 — success |
| Live Git SHA on VPS | Not independently read. SSH as `root` and `deploy` with the existing local keys returned `Permission denied (publickey,password)`. |
| Unrelated local dirty files | Preserved. Not committed. |

`deploy/deploy.sh` remains the production deploy path. It updates `/var/www/balajiroyalevents/current`, takes Balaji-only backups, and does not target Fageriya.

## Live public verification

| Check | Result |
|---|---|
| Homepage, contact, packages, gallery, blog, services, about, FAQ, media, login, register, forgot-password, reset-password | HTTP 200 |
| `/up` | HTTP 200 |
| `/sitemap.xml` | 49 URLs, all returned success |
| `/robots.txt` | 200; sitemap referenced; admin/account/auth paths disallowed |
| Unknown path | HTTP 404 |
| `/admin` | 302 to `/admin/login` |
| `/api/home`, `/api/settings`, `/api/services`, `/api/service-packages`, `/api/gallery`, `/api/gallery/categories`, `/api/blog`, `/api/faqs`, `/api/event-overviews`, `/api/google-reviews` | 200 |
| `/api/room-events`, `/api/admin/analytics/overview` | 401 |
| Guest contact form | Usable without login; empty submit showed field errors |
| Invalid `POST /api/contact` | 422, not 401; no enquiry created |
| Package enquire link | `/contact?package=...` prefills package subject |
| Service page | Guest inquiry form present; related links present |
| Login | Login dialog opens with email/password fields |
| Reset password | Email, token, new password, confirm password labels present |
| About founder | Initials fallback; no stock/AI photo added |
| Empty gallery categories | “Real Photos Coming Soon” |
| NAP | Jhunjhunu, Rajasthan, India; +91-9672155556; Instagram `balajieventjjn` |
| GA4 | `G-Z7BBNY3S93` present; `gtag` is a function |
| Live JS | `generate_lead` present in `/_nuxt/KlQ8-4we.js` with `form_type` and `page_path` |
| Homepage title / H1 | `Wedding Planner & Event Management in Jhunjhunu \| Balaji Royal Events` / `Wedding Planning in Jhunjhunu` |
| Contact title / H1 | `Wedding Enquiry & Contact in Jhunjhunu \| Balaji Royal Events` |
| Packages title / H1 | `Wedding Packages in Jhunjhunu, Mandawa & Alsisar \| Balaji Royal Events` / `Wedding Packages in Jhunjhunu` |

A successful production enquiry was not submitted. No fake customer lead was created.

## Findings this cycle

No new confirmed critical or high public-site defect was found.

Previously recorded items that remain open are carried forward in `docs/LIVE_BUG_FIX_REGISTER.csv`. They were rechecked where public evidence was available.

| ID | Recheck |
|---|---|
| REDIR-001 | Still two hops: `http://balajiroyalevents.com/` → `https://balajiroyalevents.com/` → `https://www.balajiroyalevents.com/`. Final URL is correct. Nginx was not edited. |
| LIVE-GA-LEAD | Browser path still verified with mocked Playwright 201/422. GA4 Key Event / DebugView not opened. |
| ENQ-001 | Guest forms remain available. Live CRM row still not created. |
| BRE-ADM-001 | Admin remains login-walled. |
| BRE-INF-001 | Backup listing and restore still need production shell access. |

`GET /api/seo/resolve?path=/contact` returns website fallback SEO because the API is type-based. The Nuxt app calls `type=contact`, and live contact HTML has the unique Jhunjhunu title. This is not a public-page defect.

## Out of scope this cycle

- Production deploy
- Nginx, DNS, SSL, or shared VPS changes
- Admin login
- GA4 / Search Console consoles
- Successful live enquiry save
- Isolated backup restore
- Fageriya

## Related reports

- `docs/LIVE_BUG_FIX_REGISTER.csv`
- `docs/LIVE_TEST_RESULTS.md`
- `docs/LIVE_DEPLOYMENT_REPORT.md`
- `docs/LIVE_ROLLBACK_GUIDE.md`
- `docs/CHATGPT_REVIEW_STATUS.md`
- `docs/CHATGPT_REVIEW_STATUS.json`
