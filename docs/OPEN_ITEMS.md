# Open Items & Policy Placeholders

These items are intentionally implemented as configurable settings, interfaces, or documented placeholders pending confirmation from the CvSU University Registrar or ICT office:

1. **Enrollment Data Source Format:** Currently supported via staff CSV upload (`CsvEnrollmentImportService`). Exact column headers from the live university SIS export must be confirmed before production cutover.
2. **Official Card Template Confirmation:** `card_templates` v1 is seeded from the `id-card-preview.blade.php` baseline with `official_confirmed = false`. Registrar sign-off is required before marking `official_confirmed = true`.
3. **Reschedule Limit:** Currently seeded as a placeholder (`reschedule_limit = 1`) in `settings` (`SettingsSeeder`).
4. **Certificate of Registration (COR) Requirement:** Implemented as a configurable setting (`cor_required.enabled = false` by default per client feedback).
5. **Email vs. SMS Notifications:** Email notifications are queued via `NotificationLog`; SMS is abstracted behind a log-only placeholder until an SMS gateway is approved.
6. **Spoiled Card & Walk-In Policy:** `PrintJobService::markSpoiled()` logs spoiled cards and reasons for the waste report; walk-in capacity rules and spoiled-card replacement limits await Registrar policy confirmation.
7. **Data Sharing & Retention Approvals:** RA 10173 (Data Privacy Act of 2012) encryption at rest is enabled on sensitive fields; formal retention schedules and data-sharing sign-off remain pending.
8. **PHP JPEG GD Support on Windows:** The local PHP 8.5.13 GD build has PNG enabled and JPEG disabled (`gd_info()['JPEG Support'] === false`). Confirm whether production PHP enables `libjpeg` in GD for server-side JPEG EXIF re-encoding.
