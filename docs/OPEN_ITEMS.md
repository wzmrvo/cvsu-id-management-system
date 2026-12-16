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

---

## Records Import, Student Types & Eligibility (Prompt 1 & 2 Open Questions)
1. **Real Staff / Employee ID Format:** Confirm official CvSU employee ID pattern (replaced invented `EMP-2026-001` placeholder with neutral prompt).
2. **Real CSV Export Format & Extra Columns:** Confirm final CSV headers from Registrar and whether `academic_year`, `semester`, `year_level`, `section`, `email`, or `academic_status` will be included.
3. **Full List vs. Incremental Exports:** Confirm whether Registrar CSV exports are full snapshots (`Sync`) or incremental batches (`Add new` / `Update`).
4. **Student Number Batch Patterns:** Confirm exact length/format for new batches (e.g. `26-------` vs `202400059`, currently seeded as placeholders in `enrollment.student_number_patterns`).
5. **Regular / Irregular Classification Rule:** Confirm the owner's reading of New / Regular / Irregular and Irregular reasons (`Shiftee`, `Transferee`, `Returning after a stop`, `Not sure`) with the University Registrar.
6. **Program Durations (`program_durations`):** Populate official years for each CvSU degree program and mark `is_confirmed = true`.
7. **Reprint Limit & Override Authority:** Confirm `printing.max_reprints_per_student` (currently `1` placeholder), who may override a blocked print, and card cost per unit for waste reporting.
8. **Stopped / Withdrawn Replacement IDs:** Confirm whether stopped students may apply for replacement IDs or remain blocked.
9. **Freshness & Retention Thresholds:** Confirm `records.stale_after_days` (default 30), `records.sync_missing_block_percent` (default 30%), `records.import_file_retention_days`, and `academic.undo_window_hours` (default 24h).

## Data Management & Retention (Prompt 3)
- Confirm official CvSU retention periods for `retention_floor_days` (currently placeholder defaults: 90d accounts/applications/records, 365d data subject requests, 30d messages/notifications/photos/activity_log).
- Confirm `trash.hold_days` (default 30d) and `trash.hold_days_activity_log` (default 7d).
- Decide whether `data.db_limit_mb` (512 MB) should trigger automated email alerts at 70%/90% thresholds.
