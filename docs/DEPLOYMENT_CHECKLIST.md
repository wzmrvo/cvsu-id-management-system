# Production HTTPS (`.com`) Deployment Checklist

Complete every section in order before pointing public DNS to the production server.

## 1. Pre-Deployment Code & Dependency Gates
- [ ] Run `composer update` on a staging/maintenance branch to resolve the 26 advisories reported by `composer audit --no-interaction`, then re-run `composer audit` and `php artisan test --compact`.
- [ ] Run `npm audit` (currently 0 vulnerabilities) and `npm run build` to generate fresh `public/build/manifest.json` assets.
- [ ] Verify `public/fonts/inter-variable.woff2` is present so no external font CDN is required.
- [ ] Confirm `MAIL_ALLOW_REAL=false` in non-production environments and remove any test/demo seeders from production runs.

## 2. Domain, TLS/HTTPS & Reverse Proxy (Owner / Host Action)
- [ ] Register/configure the `.com` domain and point DNS (`A`/`AAAA`/`CNAME`) to the production host (Laravel Cloud, VPS Nginx/Caddy, or shared hosting).
- [ ] Provision TLS/SSL certificate (Let's Encrypt / Cloudflare / host-managed SSL) and enable HTTP → HTTPS redirect at the web server/proxy.
- [ ] Set `TRUSTED_PROXIES` in `.env` to your reverse proxy / load balancer IP(s) or CIDR (avoid `*` unless behind a dedicated private network/Cloudflare).
- [ ] Verify `AppServiceProvider` boot guard passes:
  - `APP_ENV=production`
  - `APP_DEBUG=false`
  - `APP_KEY=` set (generated via `php artisan key:generate`)
  - `APP_URL=https://your-domain.com`
  - `SESSION_SECURE_COOKIE=true`

## 3. Database, Storage & Queues
- [ ] Back up existing database before running `php artisan migrate --force`.
- [ ] Configure `DB_CONNECTION=mysql` (or managed MySQL/MariaDB) with least-privilege credentials in `.env` (never commit `.env`).
- [ ] Ensure `storage/app/private` (photos, signatures, COR, affidavits) is **not** web-accessible and is included in encrypted daily backups.
- [ ] Run a persistent queue worker (`php artisan queue:work --tries=3 --timeout=60`) via Supervisor, systemd, or Laravel Cloud worker for queued emails and notifications.
- [ ] Configure Laravel Scheduler (`* * * * * php artisan schedule:run >> /dev/null 2>&1`) for claiming reminders and `privacy:purge-expired` (once retention days are confirmed).

## 4. Production Caching & Verification
- [ ] Run:
  - `php artisan config:cache`
  - `php artisan route:cache`
  - `php artisan view:cache`
- [ ] Confirm `/dev/mail-preview/application_approved` returns `404` in production.
- [ ] Inspect HTTP response headers on `https://your-domain.com/sign-in` (`Strict-Transport-Security`, `X-Frame-Options`, `X-Content-Type-Options`, `Permissions-Policy`, `Content-Security-Policy-Report-Only`).
- [ ] Run `php artisan activity:verify-chain` on production and schedule periodic integrity checks.

## 5. Institutional Settings & Print Agent
- [ ] In **Admin → Settings**, confirm all `[TO BE CONFIRMED BY THE UNIVERSITY]` values (`legal.dpo_*`, `legal.controller_name`, `legal.retention_photos_days`, `mail.allowed_domains`, signatory name/image).
- [ ] Once DPO/counsel approve the legal texts, set `legal.reviewed` to `true`.
- [ ] Issue production SHA-256 bearer tokens for campus **HID FARGO HDP6600** print-agent workstations and test one end-to-end card print.
