# Data Inventory — CvSU Student ID Application & Verification System

> **Notice:** This inventory supports drafting privacy notices under Republic Act 10173 (Data Privacy Act of 2012). Retention periods, DPO details, and third-party provider confirmations marked `[TO BE CONFIRMED BY THE UNIVERSITY]` must be confirmed by Cavite State University before launch.

## 1. Personal Data Fields Inventory

| Table | Column(s) | Purpose | Who Can Read | Encrypted | Retained How Long | Shared With | Consent / Notice |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `users` | `name`, `email`, `student_number`, `employee_id`, `password`, `email_verified_at`, `email_bounced_at`, `last_login_at` | Account authentication, role access, CvSU email notifications | Account owner, Registrar (limited), Admin | Password hashed (`bcrypt`) | `[TO BE CONFIRMED BY THE UNIVERSITY]` (`legal.retention_records_note`) | Hosting provider, Email provider (`legal.email_provider`) | `account_registration`, `email_notifications`, `acceptable_use` (staff) |
| `applications` | `student_number`, `last_name`, `first_name`, `middle_name`, `program`, `sex`, `blood_type` | Identity verification and printing on physical CvSU Student ID | Student (own), Registrar / ID Staff, Admin | No (DB-at-rest if enabled by host) | `[TO BE CONFIRMED BY THE UNIVERSITY]` (`legal.retention_records_note`) | Hosting provider, HID FARGO local print station | `id_application_processing` |
| `applications` | `year_level` | Enrollment sync metadata | Registrar, Admin | No | `[TO BE CONFIRMED BY THE UNIVERSITY]` | None | *Minimization flag:* Not printed on ID card; review for removal if unused. |
| `applications` | `province`, `city_municipality`, `barangay` | Printed on ID back (emergency address) | Student (own), Registrar / ID Staff | No | `[TO BE CONFIRMED BY THE UNIVERSITY]` | HID FARGO local print station | `id_application_processing` |
| `applications` | `street_address` | Printed on ID back (emergency address) | Student (own), Registrar / ID Staff | **Yes** (`encrypted` cast) | `[TO BE CONFIRMED BY THE UNIVERSITY]` | HID FARGO local print station | `id_application_processing` |
| `applications` | `guardian_name`, `guardian_contact` | Emergency contact printed on ID back | Student (own), Registrar / ID Staff | **Yes** (`encrypted` cast) | `[TO BE CONFIRMED BY THE UNIVERSITY]` | HID FARGO local print station | `guardian_information` |
| `applications` | `cashier_or_number` | Record cashier OR number for Lost ID replacement (no payment processed here) | Student (own), Registrar / ID Staff | No | `[TO BE CONFIRMED BY THE UNIVERSITY]` | None | `id_application_processing` |
| `application_documents` | `photo_submitted`, `photo_enhanced`, `photo_face_to_face`, `signature`, `cor`, `affidavit_of_loss` (files on private `local` disk) | Identity verification, ID card printing, Lost ID compliance | Student (own), Registrar / ID Staff | Private disk storage (non-public) | `legal.retention_photos_days` (`[TO BE CONFIRMED BY THE UNIVERSITY]`) | HID FARGO local print station (photo & signature only) | `photo_and_signature_processing`, `claiming_and_printing` |
| `enrollment_records` | `student_number`, `last_name`, `first_name`, `middle_name`, `sex`, `program`, `year_level`, `status` | Verify student-entered data against Registrar CSV import | Registrar, Admin | No | `[TO BE CONFIRMED BY THE UNIVERSITY]` | None | `enrollment_data_verification` |
| `claim_schedules` / `claims` | `reference_no`, `second_verification`, `info_check_passed`, `claimed_at`, `face_document_id`, `signature_document_id` | Claiming appointment management, desk verification, release audit | Student (own schedule), Registrar / ID Staff, Admin | No (linked docs on private disk) | `[TO BE CONFIRMED BY THE UNIVERSITY]` | None | `claiming_and_printing` |
| `sessions` / `activity_logs` / `notification_logs` | `ip_address`, `user_agent`, `action`, `metadata`, `template`, `status` | Security auditing, hash-chained audit trail, email delivery tracking | Admin (audit & delivery logs) | Hash-chained `activity_logs` | `[TO BE CONFIRMED BY THE UNIVERSITY]` | Email provider (`notification_logs` metadata only, no bodies) | `account_registration`, `cookie_policy` |

---

## 2. Cookies & Browser Storage Inventory

| Name | Storage Type | Purpose | Duration | Category |
| :--- | :--- | :--- | :--- | :--- |
| `config('session.cookie')` (default `laravel-session`) | HTTP Cookie | Maintain authenticated user session and CSRF state | `config('session.lifetime')` minutes (120 mins default) | Strictly Necessary |
| `XSRF-TOKEN` | HTTP Cookie | Protect forms against Cross-Site Request Forgery (CSRF) | Session | Strictly Necessary |
| `remember_web_*` | HTTP Cookie | Keep user signed in if "Remember me" is checked | 5 years (or until sign-out) | Strictly Necessary (user-initiated) |
| `cvsu-sidebar` | `localStorage` | Remember collapsed/expanded sidebar preference in portal | Persistent (browser-local) | Functional (UI preference) |
| `cvsu_cookie_notice_dismissed` | `localStorage` | Remember dismissal of the informational cookie notice | Persistent (browser-local) | Strictly Necessary UI state |

*Verified:* Zero analytics, advertising, or third-party tracking cookies are set.

---

## 3. Outbound & External Requests Audit

| Target / Source | Where Found | Purpose | Status / Action |
| :--- | :--- | :--- | :--- |
| Self-hosted Vite CSS/JS & `/fonts/inter-variable.woff2` | `resources/views/components/layouts/*.blade.php`, `resources/css/app.css` | Application UI styling & scripts | Self-hosted locally (no CDN fonts or external scripts). |
| `https://gemini.google.com/app` (user-initiated link) | `resources/views/components/ui/photo-upload.blade.php` | Optional external link for students who choose to edit their photo in Google Gemini | **Special Case:** Not called automatically by server/JS. Add clear notice + separate optional `photo_enhancement_external_tool` acknowledgment before opening/using. |
| Configured SMTP host (`MAIL_HOST`) | `config/mail.php` | Transactional status & claiming emails | Server-side only; forced to `log` outside production unless `MAIL_ALLOW_REAL=true` + `MAIL_DEV_REDIRECT`. |
| `welcome.blade.php` (`laravel.com` links) | `resources/views/welcome.blade.php` | Unused default Laravel welcome view | Not linked or routed by the portal (`/` redirects to `/sign-in` or role dashboard). |
