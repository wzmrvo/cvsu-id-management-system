# Legal & Regulatory Compliance Checklist

**Disclaimer:** This checklist is a technical engineering record and **does not constitute legal advice**. University Data Protection Officer (DPO) and legal counsel must review and approve all institutional policies, retention periods, and notices before production launch.

## 1. Regulatory Checklist (RA 10173, RA 10175, RA 8792)

| # | Requirement | Status | Evidence in Code / Docs | Owner / Next Action |
|---|---|---|---|---|
| 1 | Privacy Policy, Terms, Cookie Policy published | Done (Draft) | `routes/web.php` (`/privacy`, `/terms`, `/cookies`), `LegalDocumentSeeder` | DPO/counsel review & set `legal.reviewed = true` |
| 2 | Versioned legal documents (immutable once published) | Done | `legal_documents` table, `LegalDocument` model | Admin publishes new version when text changes |
| 3 | Append-only granular consent capture | Done | `consents` table, `ConsentService`, `LegalConsentTest` | Confirm minor/guardian consent policy |
| 4 | Separate optional acknowledgment for external Gemini copy-prompt | Done | Student application photo step + `photo_enhancement_external_tool` consent | Keep auto-API disabled |
| 5 | Data minimization & private storage of uploads | Done | `docs/DATA_INVENTORY.md`, private `local` disk for photos/COR/affidavits | Confirm COR setting policy |
| 6 | Data Subject Rights (access, withdraw, export, DSR queue) | Done | `/my-rights` (`PrivacyController`), Admin DSR queue | Confirm `legal.dsr_due_days` SLA |
| 7 | Retention & automated purge command | Partial | `privacy:purge-expired` command implemented | University must set `legal.retention_photos_days` |
| 8 | Email minimization & verified-domain restriction | Done | `SendApplicationStatusNotification`, `MailConfigGuard`, `docs/EMAIL_SETUP.md` | Confirm `@cvsu.edu.ph` SMTP & daily cap |
| 9 | Messaging immutability & admin inspect-with-reason audit | Done | `Message`, `MessageThreadPolicy`, `ActivityLogger` | Confirm `messaging.retention_days` |
| 10 | Tamper-evident audit logs (RA 10175) | Done | `activity_logs` hash chain + `php artisan activity:verify-chain` | Schedule periodic chain verification |
| 11 | Electronic signatures & attribution (RA 8792) | Done | Student signature upload + Admin registrar signatory config | Counsel sign-off for ID card issuance |
| 12 | Security headers, HTTPS enforcement & proxy trust | Done | `SecurityHeaders`, `AppServiceProvider`, `bootstrap/app.php` | Configure TLS/SSL & `TRUSTED_PROXIES` on host |
| 13 | Dependency vulnerability remediation | Missing | `composer audit` (26 advisories in 7 packages); `npm audit` (0) | Run `composer update` & re-test pre-launch |
| 14 | 72-hour breach response & DPO contact details | Needs human | `legal.dpo_name`, `legal.dpo_email`, `legal.dpo_phone` placeholders | DPO/IT to finalize incident SOP & settings |

---

## 2. Draft Privacy Impact Assessment (PIA) Outline

1. **System & Purpose:** Web-based Student ID Application, Verification, Claiming Schedule, and HID FARGO HDP6600 Print Queue for Cavite State University.
2. **Personal & Sensitive Personal Information Processed:** Full name, student number, `@cvsu.edu.ph` email, program, home address, sex, blood type, guardian name & contact number, 1x1 photo, e-signature, Certificate of Registration (optional setting), and Affidavit of Loss (for lost ID replacement).
3. **Data Flows:** Student submission → Private local storage → Registrar verification & approval → Provisional/confirmed claiming slot + QR reference → Local/agent print job → Claiming desk release.
4. **Identified Risks & Mitigations:**
   - *Unauthorized access to student files:* Mitigated by role middleware, ULID public IDs, private disk streaming, and staff account approval.
   - *Unintended external email leakage:* Mitigated by `MailConfigGuard` dev redirect/log enforcement and minimal email payloads.
   - *Physical/print workstation exposure:* Mitigated by SHA-256 hashed `PrintAgent` bearer tokens and `throttle:60,1`.
5. **Residual Risks Requiring Human Sign-Off:** Hosting location/DPA (`legal.hosting_location`), SMTP provider (`legal.email_provider`), retention periods, and DPO contact details.

---

## 3. Record of Processing Activities (ROPA Summary)

| Processing Activity | Data Subjects | Categories of Data | Legal Basis / Consent | Recipients / Processors | Retention Setting |
|---|---|---|---|---|---|
| Account Registration & Auth | Students, Registrar Staff, Admins | Name, CvSU email, student number, hashed password, role | Terms + `account_registration` consent; staff admin approval | Hosting server, institutional SMTP | Active account + `legal.retention_records_note` |
| ID Application & Verification | Students | Student & guardian info, address, blood type, sex, photo, signature, COR, affidavit | `id_application_processing`, `photo_and_signature_processing`, `guardian_information`, `enrollment_data_verification` | Registrar/ID Personnel, Print Agent | `legal.retention_photos_days` (uploads) & `legal.retention_records_note` |
| Claiming & Card Printing | Approved Students | Reference ULID/code, slot date/batch, QR reference, print job status | `claiming_and_printing` consent | Registrar Desk, Print Agent (`HDP6600`) | `legal.retention_records_note` |
| Status Emails & In-App Messaging | Students, Staff, Admins | First name, status, claiming date/batch, plain-text thread body | Essential service notice; `email_notifications` for optional notices | Institutional SMTP (`@cvsu.edu.ph`) | `messaging.retention_days` |
| Audit & Privacy Requests | All Users | Actor ID, role, IP, user-agent, action metadata, DSR status | Legal obligation / security integrity (RA 10173 & RA 10175) | Admin / DPO | `legal.retention_records_note` |
