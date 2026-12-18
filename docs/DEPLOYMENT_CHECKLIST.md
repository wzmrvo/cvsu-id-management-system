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

## 6. EthioDeploy Hosting, Canonical Domain & Google OAuth Portability

- **Current canonical active URL (EthioDeploy)**: `https://cvsu-id-management-system.ethiodeploy.xyz`
- **Original hostname (EthioDeploy)**: `https://cvsu-id-management-system.ethiodeploy.app`
- **Important**: `.app` and `.xyz` are alternate hostnames pointing to the **same** deployed application and database—not separate deployments. Automatic redirection between them is not guaranteed, and hostname availability is controlled by EthioDeploy.
- **Required EthioDeploy environment variables**:
  - `APP_URL=https://cvsu-id-management-system.ethiodeploy.xyz`
  - Leave `GOOGLE_REDIRECT_URI` blank (or set it explicitly to `https://cvsu-id-management-system.ethiodeploy.xyz/auth/google/callback`) so `config/services.php` derives it from `APP_URL`.
  - Keep `SESSION_DOMAIN` unset (`null`/empty) so session cookies stay host-only and work on `.xyz`, `localhost`, or any future domain.
- **Google Cloud Console (OAuth 2.0 Web Client)**:
  - **Authorized JavaScript origins**: `https://cvsu-id-management-system.ethiodeploy.xyz`
  - **Authorized redirect URIs**: `https://cvsu-id-management-system.ethiodeploy.xyz/auth/google/callback`
- **Configuration cache refresh procedure after changing `APP_URL`**:
  - The container entrypoint (`ethiodeploy-start` in `Dockerfile`) runs `php artisan config:cache` on boot. After updating `APP_URL` or `GOOGLE_REDIRECT_URI` in EthioDeploy, **redeploy or restart the service** (or run `php artisan config:clear && php artisan config:cache`) so `bootstrap/cache/config.php` is regenerated with the new canonical URL. Do **not** run destructive database or storage commands.
- **Background workers & migrations on boot (`ethiodeploy-start` in `Dockerfile`)**:
  - Set `RUN_MIGRATIONS_ON_BOOT=true` on staging/production to run `php artisan migrate --force` safely on container boot (never `migrate:fresh`).
  - `RUN_BACKGROUND_WORKERS=true` (default) runs a low-memory `queue:work --sleep=10 --memory=64` loop and a 60-second `schedule:run` loop in the background (logs to stderr) with Nginx in the foreground. Set `RUN_BACKGROUND_WORKERS=false` (with `QUEUE_CONNECTION=sync`) on ultra-low-RAM containers if needed.
  - Monitor worker/scheduler status via `GET /health` (non-PII JSON) or the **Admin → Dashboard → System health** card (includes scheduler heartbeat, queue counts, disk free %, and failed-job retry/clear actions).
- **Persistent storage for uploads (`storage/app/private`)**:
  - Default uses `FILESYSTEM_DISK=local` (`storage/app/private`). On container hosts, mount a persistent volume at `/app/storage/app/private` so uploaded photos, signatures, and print PDFs survive redeploys.
  - To switch to S3 or Cloudflare R2 later without code rewrites: install `composer require league/flysystem-aws-s3-v3`, set `FILESYSTEM_DISK=s3`, `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `AWS_ENDPOINT`, `AWS_USE_PATH_STYLE_ENDPOINT`, and run `php artisan files:migrate-disk local s3 --dry-run` (then without `--dry-run`) to copy and verify SHA-256 checksums.
- **Future migration to an institution-approved CvSU domain (e.g., `https://id.cvsu.edu.ph`, once confirmed and authorized)**:
  1. Update `APP_URL` in the host environment to the approved `https://` domain (and clear/update `GOOGLE_REDIRECT_URI` if explicitly set).
  2. Add the new origin and `/auth/google/callback` URI in Google Cloud Console.
  3. Restart/redeploy to refresh Laravel's config cache (`php artisan config:clear && php artisan config:cache`). No source-code rewrites are required.

### 6.1 Application vs. Infrastructure Error Boundaries & Diagnostics
- **Application-level custom error pages**: Laravel renders unified CvSU-branded templates from `resources/views/errors/*.blade.php` (`400`, `401`, `403`, `404`, `405`, `408`, `419`, `422`, `429`, `500`, `502`, `503`, `504`) backed by `App\Services\Errors\ErrorHandlerService` and `App\Http\Middleware\AttachRequestId`. Every error response includes an `X-Request-Id` header and structured non-PII server-side logs (status, method, path, route name, `Allow` header for `405`, `Retry-After` for `429`, exception class, request ID, timestamp, environment — no secrets, cookies, or student PII).
- **Testing-phase banner & support contact**: Controlled via `APP_TESTING_PHASE` (defaults to `true`) and `APP_SUPPORT_EMAIL` (defaults to `registrar@cvsu.edu.ph`) in `.env`. Set `APP_TESTING_PHASE=false` when transitioning from testing/preview to general production launch.
- **Infrastructure-level limitations (cannot be intercepted by Laravel)**:
  - **DNS resolution failures** (e.g., `DNS_PROBE_FINISHED_NXDOMAIN` if `.app` or another host record is withdrawn by the hosting provider).
  - **Outer proxy / Cloudflare gateway errors** (`502`, `503`, `504`, `524` timed-out responses returned before a request reaches the container's Nginx/PHP-FPM workers).
  - **Container cold-start or sleep wake failures** occurring at the EthioDeploy platform edge prior to PHP execution.
  - **Upstream network/firewall timeouts** between the client, CDN, and origin host.
  These platform-level conditions must be monitored and customized at the EthioDeploy / DNS / CDN proxy layer rather than in Laravel templates alone.
