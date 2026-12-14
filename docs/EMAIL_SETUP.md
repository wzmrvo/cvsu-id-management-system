# CvSU ID Portal — Email & Notification Setup Guide

## 1. Required `.env` Keys (No Credentials Committed)

```env
QUEUE_CONNECTION=database

MAIL_MAILER=log
MAIL_SCHEME=tls
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS="id-desk@cvsu.edu.ph"
MAIL_FROM_NAME="CvSU ID Portal"
MAIL_ALLOW_REAL=false
MAIL_DEV_REDIRECT=
```

- **Local / Development:** Keep `MAIL_MAILER=log` and `MAIL_ALLOW_REAL=false`. The runtime guard forces `log` outside production unless `MAIL_ALLOW_REAL=true` **and** `MAIL_DEV_REDIRECT` is set to a single test inbox.
- **Tests:** `phpunit.xml` uses `MAIL_MAILER=array` and `QUEUE_CONNECTION=sync`.

---

## 2. Google Workspace SMTP Setup (Two Supported Options)

### Option A — Google Workspace SMTP with App Password
1. University IT creates a dedicated institutional sender mailbox (e.g., `id-desk@cvsu.edu.ph` — `[TO BE CONFIRMED BY THE UNIVERSITY]`).
2. Enable 2-Step Verification on that Google Workspace account and generate a 16-character **App Password**.
3. Set in production `.env`:
   - `MAIL_MAILER=smtp`
   - `MAIL_HOST=smtp.gmail.com`
   - `MAIL_PORT=587`
   - `MAIL_SCHEME=tls`
   - `MAIL_USERNAME=<university-sender-address>`
   - `MAIL_PASSWORD=<app-password>`

### Option B — Google Workspace SMTP Relay (`smtp-relay.gmail.com`)
If the university's Google Workspace administrator restricts App Passwords:
1. In Google Admin Console → *Apps → Google Workspace → Gmail → Routing → SMTP relay service*, allow the campus server's static IP address.
2. Set `MAIL_HOST=smtp-relay.gmail.com`, `MAIL_PORT=587`, `MAIL_SCHEME=tls`.

*(Note: Gmail API over OAuth2 is an optional alternative if IT disables SMTP entirely, not implemented unless required.)*

---

## 3. Sender Mailbox Request for University IT

Send this checklist to Cavite State University IT / Google Workspace Admin:
- Dedicated sender mailbox or alias (never a personal Gmail account).
- Preferred `Reply-To` address (or confirm no-reply).
- Confirmation of Google Workspace daily sending limit per account (standard Google Workspace accounts typically allow up to 2,000 messages/day; SMTP relay limits vary by license — verify exact cap with Google Admin).

---

## 4. Deliverability Checklist (SPF, DKIM, DMARC)

- **SPF:** Include `_spf.google.com` in the `cvsu.edu.ph` DNS TXT SPF record.
- **DKIM:** Enable 2048-bit DKIM signing in Google Admin Console for `cvsu.edu.ph` and publish the DNS TXT key.
- **DMARC:** Publish a `_dmarc.cvsu.edu.ph` TXT record (start with `p=none` or `p=quarantine` and monitor aggregate reports).
- **`From` Alignment:** `MAIL_FROM_ADDRESS` must belong to the authenticated `@cvsu.edu.ph` domain.
- **Transactional Only:** Never send marketing/promotional emails; keep bounce and spam complaint rates low.

---

## 5. Running Queue Workers, Scheduler, and Health Check

### Local (Laragon)
```powershell
php artisan queue:work --queue=notifications-high,notifications-low,default --tries=3
php artisan notifications:health
php artisan notifications:send-reminders
```

### Production (Supervisor or Windows Service / Task Scheduler)
- **Queue Worker (always running):**
  ```bash
  php artisan queue:work --queue=notifications-high,notifications-low,default --sleep=3 --tries=3
  ```
- **Scheduler (every minute via cron or Windows Task Scheduler):**
  ```bash
  php artisan schedule:run
  ```

---

## 6. Safe Testing & Troubleshooting

- **Safe Testing:** Set `APP_ENV=local`, `MAIL_ALLOW_REAL=true`, `MAIL_DEV_REDIRECT=your-test@cvsu.edu.ph`, then use **Admin → Settings → Send test email** or `/dev/mail-preview/application_approved`.
- **`535-5.7.8` Username and Password not accepted:** App Password is invalid, 2FA is disabled, or Google Admin blocked less-secure/app-password SMTP. Use an App Password or SMTP Relay.
- **`534-5.7.9` Application-specific password required:** Generate an App Password instead of using the account's regular password.
- **Emails landing in Spam:** Verify SPF, DKIM, DMARC, and `MAIL_FROM_ADDRESS` domain alignment.
- **Throttled / Delayed:** Check `php artisan notifications:health` and **Admin → Email delivery**; adjust `Max emails per minute` / `Max emails per day` in **Admin → Settings** within Google Workspace limits.
