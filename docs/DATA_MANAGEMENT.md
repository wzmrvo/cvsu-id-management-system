# Data Management, Trash, Restore & Permanent Delete

## Overview
All destructive operations on student/staff data use a two-step **Trash first, Permanent Delete second** workflow under `/admin/data` (Admin role only):

1. **Trash (`deleted_at`, `deleted_by`, `deleted_reason`, `trash_batch_id`)**: Hides records globally via `App\Models\Concerns\Trashable` without destroying audit integrity or reserving student numbers prematurely. Private files are moved to `data-management/trash/{batch_id}/...` via `FileTrashService`.
2. **Restore**: Restores trashed rows and their private files by `trash_batch_id`.
3. **Permanent Delete (`purge`)**: Operates only on already-trashed items and is disabled unless `ALLOW_DATA_HARD_DELETE=true` (and `ALLOW_DESTRUCTIVE_IN_PRODUCTION=true` in production).
4. **Anonymize**: Redacts PII (`name`, `email`, `street_address`, `guardian_name`, `guardian_contact`) while preserving aggregate counts.

## Environment Safeguards
- `ALLOW_DATA_HARD_DELETE=false`
- `ALLOW_DATA_FLOOR_OVERRIDE=false`
- `ALLOW_LOG_CLEAR_ALL=false`
- `ALLOW_DATA_RESET=false` (production boot refuses to start if `true`)
- `ALLOW_DESTRUCTIVE_IN_PRODUCTION=false`

## Console Commands & Schedules
- `php artisan activity:archive-old --days=90 [--dry-run]` — Archives & contiguously purges oldest `activity_logs` and writes an `ActivityLogCheckpoint`.
- `php artisan data:upkeep` — Cleans expired sessions, reset tokens, expired data tokens, old failed jobs, and temp files (scheduled daily at 02:30).
- `php artisan data:auto-purge` — Purges trashed batches past `trash.hold_days` when `trash.auto_purge_enabled` and env flags allow (scheduled daily at 03:00).
