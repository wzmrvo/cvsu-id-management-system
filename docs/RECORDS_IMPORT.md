# Official Student Records & CSV Import Guide

## 1. What the CSV Contains & What It Cannot Tell Us
The current CvSU CSV master export contains identity and ID-card fields:
- **Required:** `student_number`, `last_name`, `first_name`, `program`
- **Optional:** `middle_name`, `sex`, `blood_type`, `guardian_name`, `guardian_contact`, plus optional mapped fields (`academic_year`, `semester`, `year_level`, `section`, `email`, `address`).

**Important limitation:** Because the CSV does **not** carry current-term enrollment status, graduation status, or withdrawal status, the system treats it as an **identity/master list**, never as proof that a student is currently enrolled. Academic status (`Enrolled`, `Graduated`, `Withdrawn`, `Inactive`) is managed by the Registrar/Admin via the **Remove** CSV operation or the **Student Accounts** page.

## 2. Saved Column Mapping
On your first upload, map each CSV header to the matching system field (header aliases such as `student_no`, `surname`, `course` are auto-suggested) and tick **Save as default column mapping profile**. Later uploads reuse the saved default profile automatically.

## 3. Four Operations (Keyed by Normalized Student Number)
1. **Add new (`add_new`):** Creates records only for student numbers not yet in `enrollment_records`; existing numbers are skipped.
2. **Update (`update`):** Updates only existing records field-by-field; unknown student numbers are skipped ("not found").
3. **Sync (`sync`):** Adds new records, updates existing ones, and counts records missing from the uploaded file. Missing records are **never deleted**; they are flagged for review. Sync requires typing `SYNC` and blocks if missing records exceed `records.sync_missing_block_percent` (default 30%) unless explicitly overridden with a reason.
4. **Remove (`remove`):** Upload a single-column CSV of `student_number` values, choose the target `academic_status` (`graduated`, `withdrawn`, or `inactive`) and a reason. Students with open applications or active claiming schedules are skipped until resolved.

## 4. Normalization Rules
- Whitespace trimmed and collapsed; blank trailing lines dropped; UTF-8 BOM stripped; comma or semicolon delimiters supported.
- Lone middle initials (`R` and `R.`) compare equal.
- Sex normalized to `Male`, `Female`, or `null`.
- Blood types uppercased and validated against `A+`, `A-`, `B+`, `B-`, `AB+`, `AB-`, `O+`, `O-`.
- Phones (`0917-123-4567`, `+639171234567`, `09171234567`) stored as digits (`09171234567`), displayed formatted, and masked in previews (`09*****4567`).
- Student numbers strip spaces/dashes, reject scientific notation (`2.024E+08`), and warn (without failing) if unrecognized by `enrollment.student_number_patterns`.

## 5. Preview, Manual Edits, Conflicts & Undo
- Uploads are stored on the private `local` disk and staged in 500-row chunks (`StageEnrollmentImportJob`). **Nothing is saved until you confirm the preview.**
- Error CSV downloads contain `row_number`, `field`, and `message` only—no sensitive personal values.
- Manual edits in the UI mark `source = manual` and track edited fields in `manual_fields`. Later CSVs that disagree appear as **Conflicts** in the preview (`keep_mine` default or `use_csv`).
- **Roll back:** Restores `before` values and deletes created records for the latest completed import only, and refuses if any affected student already has an application.

## 6. Freshness & Registrar Responsibilities
- Every verification, claiming, records, and student accounts page shows **"Official records as of ..."** and warns if older than `records.stale_after_days` (default 30 days, placeholder).
- **Registrar card-material rule:** Never approve or print an ID for a graduated, withdrawn, or inactive student without clearing their status or recording an authorized override reason.
