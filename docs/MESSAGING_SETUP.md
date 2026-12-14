# CvSU Messaging Module Setup & Operations Guide

## 1. Current Mode (Pre-Domain Cutover)
Because the production `@cvsu.edu.ph` sender mailbox is not live yet, messaging runs fully in-system and with `MAIL_MAILER=log` (or `MAIL_DEV_REDIRECT` in safe dev testing). Switching to production requires **only `.env` and Admin Settings changes — no code changes**.

## 2. Settings Keys & Defaults (`settings` table)
- `messaging.enabled`: `true`
- `messaging.student_daily_limit`: `5`
- `messaging.student_thread_limit_open`: `3`
- `messaging.max_body_chars`: `2000`
- `messaging.announcement_confirm_threshold`: `50`
- `messaging.subject_in_email`: `false` (direct emails send only a pointer, no subject/body)
- `messaging.allow_external_links`: `false`
- `mail.allowed_domains`: `cvsu.edu.ph`
- `messaging.inbound_enabled`: `false` (disabled by default)
- `messaging.retention_days`: `[TO BE CONFIRMED BY THE UNIVERSITY]`

## 3. Switching On When the Production CvSU Domain Is Live
1. University IT creates the dedicated sender mailbox (e.g., `id-desk@cvsu.edu.ph`).
2. Configure DNS **SPF**, **DKIM**, and **DMARC** for `cvsu.edu.ph`.
3. Update `.env`:
   - `MAIL_MAILER=smtp`, `MAIL_HOST=smtp.gmail.com` (or `smtp-relay.gmail.com`), `MAIL_PORT=587`, `MAIL_SCHEME=tls`
   - `MAIL_USERNAME` & `MAIL_PASSWORD` (never committed to git)
   - `MAIL_FROM_ADDRESS="id-desk@cvsu.edu.ph"`
   - `APP_URL=https://<production-domain>`
4. Test safely in staging with `MAIL_ALLOW_REAL=true` and `MAIL_DEV_REDIRECT=<your-test@cvsu.edu.ph>`, then deploy to production (`APP_ENV=production`).
5. Run queue workers for both priorities:
   ```bash
   php artisan queue:work --queue=notifications-high,notifications-low,default --tries=3
   ```

## 4. Inbound Email Replies (Disabled by Default)
**Why inbound is disabled by default:** Inbound email `From` headers are easily spoofed unless the mail provider enforces and passes **SPF, DKIM, and DMARC** authentication results to the webhook/poller.
- If the university wants students to reply from their own mailbox:
  1. Provision a dedicated reply-to mailbox (e.g., `id-replies@cvsu.edu.ph`).
  2. Implement a concrete `App\Services\Messaging\Inbound\InboundMailHandler` (IMAP or Gmail API) and bind it in `AppServiceProvider`.
  3. Set `messaging.inbound_enabled` to `true` and schedule `php artisan messaging:poll-inbound`.
  4. `InboundEmailProcessor` will accept replies **only** when SPF/DKIM/DMARC passes, the sender matches an active approved account, and the signed thread token matches an existing thread.
