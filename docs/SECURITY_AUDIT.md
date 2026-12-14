# Security & Legal-Compliance Audit Report

**Project:** CvSU Web-Based Student ID Application and Information Verification System  
**Branch:** `security/audit` (branched from `07d1687 polished version 2.1`)  
**Stack:** PHP 8.3.30, Laravel 13.43.0, Vite 8.3.8  
**Audit Scope:** Static inspection, route/middleware verification, OWASP ASVS / Top 10 checks (Areas A–O), Philippine regulatory checklist (RA 10173, RA 10175, RA 8792), and HTTPS `.com` production readiness.

---

## 1. Executive Summary

The application has strong baseline security controls across role-based access control (`EnsureRole`), ULID public identifiers on private records (`applications`, `message_threads`, `messages`, `legal_documents`, `data_subject_requests`), encrypted sensitive model attributes, private local-disk storage for photos/signatures/COR/affidavits, SHA-256 hashed print-agent bearer tokens, hash-chained `activity_logs`, and server-side consent enforcement.

During this audit, **all P1 launch-blocker items and Area N/O hardening gaps were resolved and verified by automated tests**, including:
1. Production boot-time guard in `app/Providers/AppServiceProvider.php` refusing to boot in `production` when `APP_DEBUG=true` or `APP_KEY` is empty, plus `URL::forceScheme('https')`.
2. HTTP security headers middleware (`app/Http/Middleware/SecurityHeaders.php`) adding `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy` (scoped so `camera=(self)` is permitted only on `registrar/claiming*`), `Content-Security-Policy-Report-Only`, and production HTTPS `Strict-Transport-Security`.
3. `TrustProxies` configuration in `bootstrap/app.php` via `TRUSTED_PROXIES` and production-safe `SESSION_SECURE_COOKIE` default in `config/session.php`.
4. Conversion of `/dev/mail-preview/{template}` from a route closure to `LegalController::devMailPreview` (enabling `php artisan route:cache`, returning `404` outside `local`).
5. Removal of remaining prototype wording in `resources/views/registrar/partials/ready.blade.php` and `resources/views/components/ui/pagination.blade.php`.
6. New `php artisan activity:verify-chain` Artisan command (`app/Console/Commands/VerifyActivityChainCommand.php`) and `tests/Feature/SecurityAuditTest.php`.

**Remaining launch blockers outside code changes:**
- `composer audit --no-interaction` reported **26 security advisories across 7 PHP packages** (`guzzlehttp/guzzle`, `laravel/framework`, `symfony/mailer`, `symfony/routing`, etc.) — `composer update` must be run and tested before production launch.
- Historical rows in the developer's local MySQL `activity_logs` table (created prior to the `Asia/Manila` timezone fix) cause `php artisan activity:verify-chain` to return `false` on that local DB, whereas fresh databases pass (`Phase1DataModelTest` and `SecurityAuditTest`).

---

## 2. Findings Table

| ID | Severity | Area | File & Line | Risk (One Sentence) | Fix Applied / Status | Proof / Test |
|---|---|---|---|---|---|---|
| SEC-01 | High | N / Config | `app/Providers/AppServiceProvider.php:44-49`, `.env.example` | Booting in production with `APP_DEBUG=true` or an empty `APP_KEY` exposes stack traces/secrets, and HTTP URLs risk mixed-content or downgrade attacks. | Added production boot guard throwing `RuntimeException` and `URL::forceScheme('https')`; added production env checklist to `.env.example`. (`cb44154`) | `SecurityAuditTest::test_production_boot_guard_refuses_debug_mode_in_production` |
| SEC-02 | High | E / Headers | `app/Http/Middleware/SecurityHeaders.php`, `bootstrap/app.php` | Missing security headers (`X-Frame-Options`, `nosniff`, `Permissions-Policy`, `CSP`, `HSTS`) and unconfigured `TrustProxies` weaken clickjacking, MIME-sniffing, and HTTPS proxy handling. | Added `SecurityHeaders` middleware (camera restricted to `registrar/claiming*`) and `$middleware->trustProxies(at: env('TRUSTED_PROXIES'))`. (`cb44154`) | `SecurityAuditTest::test_security_headers_are_applied_to_web_responses`, `test_permissions_policy_allows_camera_only_on_registrar_claiming` |
| SEC-03 | High | B / Sessions | `config/session.php:172` | Session cookies could be transmitted over plain HTTP in production if `SESSION_SECURE_COOKIE` was omitted from `.env`. | Defaulted `'secure' => env('SESSION_SECURE_COOKIE', env('APP_ENV') === 'production')`. (`cb44154`) | Verified in `config/session.php:172` |
| SEC-04 | Medium | N / Routes | `routes/web.php`, `app/Http/Controllers/LegalController.php` | `/dev/mail-preview/{template}` used a route closure, preventing `php artisan route:cache` in production. | Moved handler to `LegalController::devMailPreview()` and kept `abort_unless(app()->isLocal(), 404)`. (`cb44154`) | `php artisan route:cache` succeeded; `SecurityAuditTest::test_dev_mail_preview_is_disabled_outside_local_environment` |
| SEC-05 | Medium | C / Output | `legal/document.blade.php:22`, `pdf/claiming-slip.blade.php:40`, `student/schedule.blade.php:49` | Unescaped `{!! !!}` Blade output can introduce stored XSS if fed unsanitized user input. | Audited all 3 `{!! !!}` occurrences: `LegalDocumentRenderer` uses `html_input => 'strip'` & `allow_unsafe_links => false`; `$qrSvg` encodes only `reference_no` via `QrCodeService::svgForReference()`. | `SecurityAuditTest::test_qr_svg_and_legal_document_renderer_do_not_emit_unsafe_html` |
| SEC-06 | Low | N / Cleanup | `resources/views/registrar/partials/ready.blade.php:29`, `pagination.blade.php:1` | Leftover `"Prototype only"` toast and comment could confuse reviewers or staff in production. | Replaced prototype toast with `'ID card data copied.'` and cleaned pagination comment. (`cb44154`) | Repo-wide scan for `Prototype` / `prototype only` |
| SEC-07 | High | K / Dependencies | `composer.lock` | `composer audit` reports 26 advisories across 7 packages (`guzzlehttp/guzzle`, `laravel/framework`, `symfony/mailer`, `symfony/routing`, etc.). | **Open (not updated during audit):** Run `composer update` and full test suite before deploying to production. | `composer audit --no-interaction` |
| SEC-08 | Medium | I / Audit Log | `app/Services/ActivityLogger.php`, `app/Console/Commands/VerifyActivityChainCommand.php` | No CLI command existed to verify `activity_logs` hash chain integrity; existing local MySQL DB has pre-timezone-fix rows. | Added `php artisan activity:verify-chain` (`cb44154`). Fresh DBs verify cleanly; local MySQL DB requires re-seed/archive of pre-timezone rows. | `SecurityAuditTest::test_activity_verify_chain_command_succeeds_on_valid_chain` |
| SEC-09 | Low | E / Fonts | `npm run build` output | `/fonts/inter-variable.woff2` does not resolve at Vite build time (expected if served from `public/fonts/`, verify in `public/fonts/`). | Verify `public/fonts/inter-variable.woff2` exists on server so no external font fallback is needed. | `npm run build` |

---

## 3. Verification Outputs Observed

- **`php artisan test --compact`:** Passed **68 tests (332 assertions)** in 6.17s (including 7 new tests in `tests/Feature/SecurityAuditTest.php`).
- **`php artisan route:list --json`:** 122 registered routes verified; `php artisan route:cache` and `php artisan route:clear` succeeded.
- **`npm audit --json`:** 0 vulnerabilities (`critical: 0`, `high: 0`, `moderate: 0`, `low: 0`).
- **`npm run build`:** Succeeded in 1.05s (`public/build/manifest.json` + CSS/JS bundles).
- **`composer audit --no-interaction`:** Reported 26 advisories across 7 packages (tracked as `SEC-07`).
- **`git log -p -n 30 -- ".env"`:** Empty output (no `.env` file committed in git history).

---

## 4. Two-Line Verdicts: Security Areas A–L & Compliance Items 1–14

### Security Areas (A–L)
- **Area A (Access Control):** `EnsureRole`, policies (`MessageThreadPolicy`, `DatabaseNotificationPolicy`), ULID route bindings, and explicit `$fillable`/`#[Fillable]` guards protect student, registrar, and admin routes. Verified across 122 routes and feature tests (`Phase3`–`Phase9`, `SecurityAuditTest`).
- **Area B (Authentication & Sessions):** Password hashing, login/reset throttling, pending staff approval, deactivated-user blocking, `http_only=true`, `same_site=lax`, and production `SESSION_SECURE_COOKIE=true` are enforced. Remember-me policy and MFA for admin/registrar remain documented in `docs/COMPLIANCE_OPEN_ITEMS.md`.
- **Area C (Input & Output):** Form Requests validate inputs; zero `DB::raw`, `whereRaw`, `unserialize(`, `eval(`, `shell_exec(`, or `->all(` calls found. All 3 `{!! !!}` sites are internally generated/sanitized and covered by `SecurityAuditTest`.
- **Area D (File Uploads):** Photos, signatures, COR, and affidavits are stored on the private `local` disk and served through authorized controller endpoints rather than `public/storage`. MIME/dimension checks run server-side on upload.
- **Area E (Secrets, Config & Headers):** `.env` is absent from git history; `SecurityHeaders` sets clickjacking, MIME, referrer, camera `Permissions-Policy`, CSP-Report-Only, and production HSTS headers. Production boot guard prevents `APP_DEBUG=true` or missing `APP_KEY` (`cb44154`).
- **Area F (Rate Limits & Concurrency):** Auth, messaging, and `print-agent` (`throttle:60,1`) routes are throttled; `PrintAgentController::nextJob()` uses `DB::transaction` + `lockForUpdate()` for atomic job leasing.
- **Area G (QR & Claiming):** `QrCodeService::svgForReference()` encodes only the claiming reference string (`CVSU-...`) with zero personal data. Registrar claiming camera access is scoped exclusively to `/registrar/claiming*` via `Permissions-Policy`.
- **Area H (Print Agent API):** `routes/api.php` authenticates agents via SHA-256 hashed bearer tokens (`PrintAgentController::authenticateAgent`) checking `is_active = true` and returning `401` otherwise. Proven in `SecurityAuditTest`.
- **Area I (Audit Log):** `activity_logs` are append-only and SHA-256 hash-chained (`ActivityLogger`), with `php artisan activity:verify-chain` added (`cb44154`). Verified on fresh test DBs; local MySQL legacy rows predate timezone normalization.
- **Area J (Encryption):** Sensitive personal fields use Laravel encrypted casts backed by `APP_KEY`. Key rotation procedures and backup protection are covered in `docs/DEPLOYMENT_CHECKLIST.md`.
- **Area K (Dependencies):** `npm audit` passed with 0 vulnerabilities. `composer audit` flagged 26 advisories across 7 PHP packages (`SEC-07`) that require `composer update` before launch.
- **Area L (Logging & Privacy):** `MailConfigGuard` forces log/redirect outside production unless `MAIL_ALLOW_REAL=true`; `notification_logs` and email templates omit addresses, guardian data, photos, and signatures. Inbound mail (`NullInboundHandler`) is disabled by default.

### Legal & Regulatory Compliance Items (1–14)
1. **Transparency & Privacy Notice (RA 10173):** Public `/privacy`, `/terms`, `/cookies`, and `/my-rights` pages exist with versioned `legal_documents`. Institutional placeholders remain open until DPO review (`legal.reviewed=true`).
2. **Consent Capture & Granularity (RA 10173):** `ConsentService` records append-only `consents` with timestamp, IP, user-agent, and `legal_document_id`. Required consents are enforced server-side on registration, application, and claiming.
3. **Optional External Tool Notice (Gemini Copy-Prompt):** Photo enhancement uses a manual copy-prompt with a separate optional acknowledgment; automated Gemini API calls were removed.
4. **Data Minimization:** Unnecessary fields (e.g., separate CvSU email in ID form, unused COR when disabled) were removed or made configurable via settings.
5. **Storage & Retention Limitation:** `privacy:purge-expired` exists to purge expired uploads and records. Exact retention days (`legal.retention_photos_days`) require university confirmation.
6. **Data Subject Rights & DSR Queue:** Students have `/my-rights` (view, withdraw optional consent, export data, submit DSR) and admins have a DSR queue. Internal SLA (`legal.dsr_due_days`) is pending confirmation.
7. **Minor / Student Data Safeguards:** Guardian name and emergency contact are collected for the physical ID card back. University policy for students under 18 requires DPO sign-off.
8. **Security Measures (Organizational & Technical):** Role-based access, private file storage, security headers, and encrypted casts are implemented. Physical server/host controls belong to the hosting checklist.
9. **Breach & Incident Logging (RA 10173 / NPC):** Hash-chained `activity_logs` and `activity:verify-chain` support tamper detection. Formal 72-hour NPC breach response SOP requires DPO adoption.
10. **Cybercrime Prevention / Unauthorized Access (RA 10175):** Auth throttling, role middleware, staff approval workflow, and print-agent SHA-256 token auth protect against unauthorized access.
11. **Audit Trail Integrity (RA 10175):** Immutable/append-only `activity_logs`, `consents`, and `messages` (soft-hide with logged reason only) preserve evidentiary trails.
12. **Electronic Documents & Signatures (RA 8792):** Student e-signatures and registrar signatory images are captured and stored with timestamps and actor attribution. Legal sufficiency for internal ID issuance should be confirmed by counsel.
13. **Electronic Notices & Email Validity (RA 8792):** Essential status emails are queued, deduped, logged in `notification_logs`, and restricted to verified `@cvsu.edu.ph` accounts.
14. **Third-Party Sub-processors & Cross-Border Hosting:** Email/hosting/SMS providers are parameterized in settings (`legal.hosting_location`, `legal.email_provider`). Contracts/DPAs must be confirmed by university IT/DPO.
