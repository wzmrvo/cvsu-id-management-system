# CvSU Student ID Prototype Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build a complete, navigable frontend-only CvSU Student ID prototype with role-based flows, enforced mock rules, local persistence, and audited actions.

**Architecture:** A React SPA mounted in the existing Laravel/Vite prototype route will own all interactive state. A versioned localStorage store will provide shared fictional records, role switching, settings, audit entries, and reset behavior.

**Tech Stack:** Laravel Blade shell, React 19, Tailwind CSS 4, Vite 8, localStorage, local assets.

**Spec:** `docs/superpowers/specs/2026-12-03-cvsu-id-prototype-design.md` and the pasted specification attached as `Pasted text #1.txt`

## Global Constraints

- No network calls or external assets.
- Student number, program, name, and year level are read-only.
- Status transitions and role permissions are enforced in UI.
- Minimum 44 px targets, visible focus, labeled fields, text-and-color badges, loading/empty/error states, and toast feedback.
- Default lead time is 2 days, daily capacity is 180, and service slots run 7:00 AM to 6:00 PM.
- Remark text for Return/Reject is required and at least 10 characters.

## Review Focus

- Slot race: a student must not submit after the selected slot fills; the final capacity check must return the user to scheduling.
- Wrong photo: JPG/PNG, 5 MB, 600 x 600, 1:1, and mock face/background checks must block Next.
- Rescheduling: Missed and eligible Approved applications must enforce remaining reschedules and the configured deadline.
- Claiming: Mark as claimed remains disabled until face comparison is completed.
- Role isolation: Student cannot open Staff/Admin views and Administrator cannot access review decisions.

---

### Task 1: Environment and Prototype Shell

**Files:**
- Modify: `resources/views/prototype.blade.php`
- Create: `resources/js/prototype.jsx`
- Modify: `resources/css/app.css`
- Test: `tests/Feature/ExampleTest.php`

- [ ] **Step 1: Configure PHP and Composer paths and verify Laravel starts**

Run: `C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe -v; C:\laragon\bin\composer\composer.bat -V`

Expected: PHP and Composer versions are printed.

- [ ] **Step 2: Install Laravel Boost if it is not already installed**

Run from the project root: `C:\laragon\bin\composer\composer.bat require laravel/boost --dev`

Expected: Laravel Boost is added to the dev dependencies.

- [ ] **Step 3: Mount an initial React shell that renders a local prototype home page**

Create `resources/js/prototype.jsx` and verify `/prototype` renders it.

- [ ] **Step 4: Run the build and a focused Laravel test**

Run: `npm run build`; run a focused PHP test using Laragon PHP.

Expected: Vite build succeeds and the existing Laravel test suite remains green.

### Task 2: Local Store and Shared Data

**Files:**
- Create: `resources/js/data.js`
- Create: `resources/js/store.js`
- Create: `resources/js/components/Toast.jsx`

- [ ] **Step 1: Define fictional students, applications, staff, admins, settings, audit entries, and notifications**

Create approximately 12 students with one application in each status and 20 audit entries.

- [ ] **Step 2: Implement `loadStore`, `saveStore`, `resetStore`, `setRole`, and `addAuditEntry` helpers**

The store must persist to localStorage and recover cleanly from malformed JSON.

- [ ] **Step 3: Add a reset-demo-data control and toast provider**

Reset must restore the complete fictional dataset and confirm success with a toast.

- [ ] **Step 4: Verify build and role switching**

Expected: switching roles re-renders navigation without leaking role-specific views.

### Task 3: Navigation and Role Shell

**Files:**
- Create: `resources/js/components/AppShell.jsx`
- Create: `resources/js/components/StatusBadge.jsx`
- Create: `resources/js/components/PrivacyModal.jsx`
- Create: `resources/js/components/NoAccess.jsx`

- [ ] **Step 1: Implement role-based navigation for Student, Staff, and Administrator**

Student uses mobile-first navigation; Staff and Administrator use desktop-first sidebars.

- [ ] **Step 2: Implement role-gated route-like state**

Cross-role URL-independent access must show No access.

- [ ] **Step 3: Add idle warning and demo role switcher**

The switcher must remain visible and reset the active role immediately.

- [ ] **Step 4: Verify student, staff, and admin navigation at desktop and mobile widths**

Expected: no overlap, accessible labels, visible focus, and no cross-role navigation.

### Task 4: Student Application Flow

**Files:**
- Create: `resources/js/screens/student/Application.jsx`
- Create: `resources/js/screens/student/MyApplication.jsx`
- Create: `resources/js/screens/student/Submitted.jsx`
- Create: `resources/js/screens/student/Notifications.jsx`

- [ ] **Step 1: Build the four-step application progress UI**

Steps must be Information, Photo, E-signature, and Schedule, with Back, Next, Save draft, and review.

- [ ] **Step 2: Implement R4 information confirmation and R5/R6 photo/signature validation**

Wrong-shaped or oversized photos must block Next with plain error text.

- [ ] **Step 3: Implement R1/R2 scheduling, submission, and confirmation slip**

Tomorrow must be disabled for default lead time; full slots must be disabled.

- [ ] **Step 4: Implement status timeline and correction/reschedule actions**

Only transitions permitted by status and reschedule rules may be displayed.

### Task 5: Staff Review and Claiming

**Files:**
- Create: `resources/js/screens/staff/Queue.jsx`
- Create: `resources/js/screens/staff/Review.jsx`
- Create: `resources/js/screens/staff/Claiming.jsx`
- Create: `resources/js/screens/staff/Missed.jsx`

- [ ] **Step 1: Build the sorted review queue and filters**

Nearest claiming date then submission time must determine sort order.

- [ ] **Step 2: Implement Approve, Return, and Reject actions with remark validation**

Remarks must be 10 or more characters for Return and Reject.

- [ ] **Step 3: Implement claiming lookup and R11 sequential steps**

Mark as claimed stays disabled until face comparison is complete.

- [ ] **Step 4: Implement missed reschedule and today's summary**

Missed reason and remaining reschedules must be visible.

### Task 6: Administrator and Audit

**Files:**
- Create: `resources/js/screens/admin/Dashboard.jsx`
- Create: `resources/js/screens/admin/Users.jsx`
- Create: `resources/js/screens/admin/Settings.jsx`
- Create: `resources/js/screens/admin/Import.jsx`
- Create: `resources/js/screens/admin/Reports.jsx`
- Create: `resources/js/screens/admin/Audit.jsx`

- [ ] **Step 1: Build dashboard, users, settings, CSV preview, reports, and audit views**

No Administrator screen may expose application decision controls.

- [ ] **Step 2: Implement settings changes and CSV import summaries**

Setting changes and valid-row imports must create audit entries.

- [ ] **Step 3: Implement filters and audit search**

Audit records must remain read-only.

- [ ] **Step 4: Verify all administrator actions create audit entries**

### Task 7: Interaction, Accessibility, and Final Verification

**Files:**
- Modify: `resources/js/prototype.jsx`
- Modify: `resources/css/app.css`
- Modify: `resources/views/prototype.blade.php`

- [ ] **Step 1: Add loading, empty, error, toast, and confirmation states**

All mutation actions must produce a visible toast and an audit entry.

- [ ] **Step 2: Verify key test scenarios**

Check tomorrow unavailable, full slot unavailable, photo failure blocks Next, correction/resubmission, rejection/new application, both claiming paths, missed reschedule, role isolation, and admin decision absence.

- [ ] **Step 3: Run build and Laravel tests**

Run: `npm run build`; run the PHP tests with Laragon PHP.

Expected: build succeeds and tests pass.

- [ ] **Step 4: Run the Impeccable detector on changed targets**

Run: `C:\Users\Admin\.copilot\skills\impeccable\scripts\impeccable.cmd detect --json resources/js/prototype.jsx resources/css/app.css`

Expected: no blocking findings.
