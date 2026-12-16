# Compliance & University Open Items

Items below are currently using `[TO BE CONFIRMED BY THE UNIVERSITY]` placeholders and must be confirmed by Cavite State University before production cutover:

1. **Mail Transport & Provider:** Confirm whether `@cvsu.edu.ph` runs on Google Workspace (Gmail) and whether App Password SMTP (`smtp.gmail.com:587`) or Google Workspace SMTP Relay (`smtp-relay.gmail.com:587`) is approved by university IT.
2. **Official Sender Mailbox & Display Name:** Confirm the dedicated institutional sender address (e.g., `id-desk@cvsu.edu.ph`) and who creates/maintains it.
3. **Monitored Reply-To & Office Contact Line:** Confirm the official `Reply-To` email and office contact details shown in email footers (currently `registrar@cvsu.edu.ph [TO BE CONFIRMED BY THE UNIVERSITY]`).
4. **Google Workspace Daily Sending Quota:** Confirm the exact daily per-account send limit for the university's Google Workspace tier so `mail_max_per_day` in Admin Settings matches it.
5. **Bounce & Reply Monitoring:** Confirm who monitors the sender/reply-to mailbox for SMTP bounce notices and uses **Admin → Email delivery** to flag invalid student addresses.
6. **Official Claiming Location & Office Name:** Confirm final wording for `Office of the University Registrar - ID Processing Desk` and claiming location stored in `settings`.
7. **Legal Controller & Office Details (`legal.controller_name`, `legal.office_name`, `legal.address`):** Confirm exact institutional controller name, office unit, and campus address.
8. **Data Protection Officer (`legal.dpo_name`, `legal.dpo_email`, `legal.dpo_phone`):** Appoint or confirm the university DPO and official contact details shown in the Privacy Policy and Data Rights page.
9. **Retention Schedules (`legal.retention_photos_days`, `legal.retention_records_note`):** Confirm exact retention periods for uploaded photos/signatures/COR/affidavits (required before `privacy:purge-expired` can run) and application/claim/audit records.
10. **Hosting & Sub-processors (`legal.hosting_location`, `legal.email_provider`, `legal.sms_provider`):** Confirm campus/cloud hosting location and third-party email/SMS providers.
11. **DPO & Counsel Legal Review (`legal.reviewed`):** Review and approve the draft Privacy Policy, Terms and Conditions, Cookie Policy, minor/guardian consent rules, and Lost ID fee notice (`legal.lost_id_fee_note`), then set `legal.reviewed` to `true` to remove the DRAFT banner.
12. **Data Subject Request SLA (`legal.dsr_due_days`):** Confirm internal response deadline (days) for student privacy requests.
13. **Messaging Allowed Domains (`mail.allowed_domains`):** Confirm exact production university mail domain(s) (default `cvsu.edu.ph`).
14. **Messaging Sender Mailbox Owner & Quotas:** Confirm who owns the institutional sender mailbox and its daily sending quota.
15. **Messaging Operations & Retention (`messaging.retention_days`):** Confirm which Registrar/ID staff answer student inbox threads, how long message threads are retained, and whether students under 18 require guardian rules for messaging.
16. **Production Domain, Host & Proxy IPs (`APP_URL`, `TRUSTED_PROXIES`):** Confirm final `.com` domain, hosting provider, TLS termination, and trusted proxy IPs.
17. **Dependency Security Updates (`composer audit`):** Approve maintenance window to run `composer update` and clear the 26 reported PHP package advisories before go-live.
18. **Staff Remember-Me & MFA Policy:** Confirm whether Registrar/Admin accounts should disable "remember me" or require MFA for production.
19. **72-Hour Breach Notification & DPO Incident SOP:** Confirm internal escalation path and NPC reporting contact for security incidents.
20. **Under-18 Student Consent Rules:** Confirm with DPO/counsel whether minor applicants require additional guardian sign-off beyond emergency contact collection.
21. **Sign-Up Identity Declaration Wording (`legal.declaration_text`):** Confirm exact wording and disciplinary/administrative consequences of false declarations with DPO and counsel.
22. **Retention for Graduates & Stopped Students (`records.import_file_retention_days`, `students:minimize`):** Confirm retention schedules before enabling automated minimization or import file purging.
23. **Registrar Approval of Every New Student Account:** Confirm whether automatic record-matched registration should remain active or require manual Registrar approval.

## Data Retention & Disposal (Prompt 3)
- DPO sign-off required on category retention floors (`retention_floor_days`) and whether `trash.auto_purge_enabled` should be enabled in production.
- DPO sign-off on archive retention period for `.ndjson.gz` activity log and data archives stored on private disk.
