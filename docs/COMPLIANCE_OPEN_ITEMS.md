# Compliance & University Open Items

Items below are currently using `[TO BE CONFIRMED BY THE UNIVERSITY]` placeholders and must be confirmed by Cavite State University before production cutover:

1. **Mail Transport & Provider:** Confirm whether `@cvsu.edu.ph` runs on Google Workspace (Gmail) and whether App Password SMTP (`smtp.gmail.com:587`) or Google Workspace SMTP Relay (`smtp-relay.gmail.com:587`) is approved by university IT.
2. **Official Sender Mailbox & Display Name:** Confirm the dedicated institutional sender address (e.g., `id-desk@cvsu.edu.ph`) and who creates/maintains it.
3. **Monitored Reply-To & Office Contact Line:** Confirm the official `Reply-To` email and office contact details shown in email footers (currently `registrar@cvsu.edu.ph [TO BE CONFIRMED BY THE UNIVERSITY]`).
4. **Google Workspace Daily Sending Quota:** Confirm the exact daily per-account send limit for the university's Google Workspace tier so `mail_max_per_day` in Admin Settings matches it.
5. **Bounce & Reply Monitoring:** Confirm who monitors the sender/reply-to mailbox for SMTP bounce notices and uses **Admin → Email delivery** to flag invalid student addresses.
6. **Official Claiming Location & Office Name:** Confirm final wording for `Office of the University Registrar - ID Processing Desk` and claiming location stored in `settings`.
