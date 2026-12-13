# Phase 0 Reconnaissance Report

- **Date:** 2026-12-13
- **Branch:** `backend/full-build` (created from `main`)
- **Database Backup:** `storage/backups/database-pre-backend-20261213.sqlite`

## 1. Environment & Package Versions
- **PHP:** `8.5.13` (CLI)
- **Laravel Framework:** `v13.43.0` (`^13.17`)
- **Testing & Tooling:** PHPUnit `12.5.44`, Laravel Pint `1.32.3`, Laravel Boost `2.11.1`, Faker `1.24.1`
- **PHP Extensions Confirmed:** `gd`, `mbstring`, `fileinfo`, `pdo_sqlite`, `pdo_mysql`, `zip`, `exif`, `openssl`, `curl`. (*Note: `imagick` and `intl` are not enabled; `gd` will be used for image processing.*)
- **Python Check:** `git ls-files` across `app/`, `routes/`, `resources/`, `database/`, `tests/`, `config/`, `public/`, `bootstrap/` returned **zero** Python files or requirements files. (Only `.agents/skills/` contains third-party AI skill scripts, left untouched.)
- **Authentication:** `laravel/breeze` is **not** installed in `composer.json`. Auth views (`/sign-in`, `/create-account`, `/forgot-password`) currently use `Route::view()` with `resources/views/auth/*.blade.php`.
- **Database & Storage Config:** `.env.example` defaults to `DB_CONNECTION=sqlite`, `SESSION_DRIVER=database`, `QUEUE_CONNECTION=database`, `FILESYSTEM_DISK=local`. Production target is MySQL/MariaDB.

## 2. Current Backend State
- `app/Http/Controllers/`: Only `Controller.php`.
- `app/Models/`: Only `User.php` (`#[Fillable(['name', 'email', 'password'])]`).
- `database/migrations/`: Only starter Laravel migrations (`users`, `cache`, `jobs`).
- `routes/web.php`: 42 `Route::view` / `Route::redirect` entries (including `/prototype`, `/student/*`, `/registrar/*`, `/admin/*`).
- `tests/`: 7 existing PHPUnit tests (`6 passed, 1 failed` — `StudentApplicationTest` failed due to updated heading copy `"Find your official CvSU record"` vs `"Enter your student number"`).

## 3. Views Containing Sample Data or Prototype Toasts
- **Auth:** `auth/register.blade.php` (localStorage `cvsu_pending_staff`), `auth/forgot-password.blade.php` (prototype toast).
- **Student:** `student/dashboard.blade.php` (hardcoded `@php` states, sample student `202406340`), `student/application.blade.php` (sample `defaultRecords`, localStorage CSV/schedule), `student/status.blade.php`, `student/schedule.blade.php`, `student/notifications.blade.php`, `student/profile.blade.php`, `student/submitted.blade.php`.
- **Registrar:** `registrar/overview.blade.php`, `registrar/verification.blade.php` (hardcoded `rows`), `registrar/review.blade.php` (hardcoded student `202406340` + Affidavit modal), `registrar/approved.blade.php`, `registrar/correction-sent.blade.php`, `registrar/rejected.blade.php`, `registrar/claiming.blade.php`, `registrar/claiming-calendar.blade.php` (localStorage `cvsu_schedule_config`), `registrar/claimed.blade.php`, `registrar/no-shows.blade.php`, `registrar/records.blade.php` (localStorage `cvsu_imported_students` + hardcoded table).
- **Admin:** `admin/dashboard.blade.php`, `admin/users.blade.php` (localStorage `cvsu_pending_staff` + hardcoded staff), `admin/user-form.blade.php`, `admin/reports.blade.php`, `admin/activity.blade.php`, `admin/settings.blade.php` (localStorage `cvsu_schedule_config` & `cvsu_registrar_signatory`).
- **Components:** `components/ui/id-card-preview.blade.php` (hardcoded physical CvSU ID layout, reads `cvsu_registrar_signatory` from `localStorage`).

## 4. Discrepancies Requiring Client Alignment Before Phase 1
1. **Requirements & Lost ID:** The backend prompt lists Certificate of Registration (COR) as required and Lost ID replacement as "coming soon", whereas the current client-approved UI removes COR for New ID (auto-verified via `@cvsu.edu.ph` + CSV) and enables **Lost ID Replacement** with **Affidavit of Loss** upload.
2. **Claiming Slot Timing & Capacity:** The prompt states students book slots *after* Registrar approval with `180/day` capacity; the current UI lets students pick `60 AM / 60 PM` slots during Step 5 of the application with a 1-day lead-time rule and staff/admin date-blocking with custom reason labels.
3. **ID Card Template:** The prompt specifies a generic `SAMPLE` JSON template; staff confirmed using the hardcoded physical layout in `id-card-preview.blade.php` with a configurable Registrar signatory.
4. **Staff Sign-Up & Admin User Management:** Current UI includes Student vs. Registrar Staff sign-up with an Admin approval queue and excludes students from Admin User Management.
