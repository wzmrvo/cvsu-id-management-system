# CvSU Student ID Prototype Design

## Intent

Build a navigable, frontend-only Student ID Application and Verification System for fictional Cavite State University students. The prototype must support complete Student, ID Staff, and Administrator demonstrations without network calls or a backend.

## Approaches

1. **Laravel shell with a React/Tailwind SPA** (selected): React owns the interactive prototype and local state; Laravel serves Blade and Vite assets. This matches the existing project dependencies and the specification.
2. Blade-only prototype: simpler hosting, but significantly harder to maintain shared role state and four-step flows.
3. Separate React app: would duplicate routing and require additional setup without adding prototype value.

## Parts

- The SPA is mounted at `/prototype` and uses the existing green-and-gold CvSU visual system.
- A shared localStorage store holds users, students, applications, settings, audit entries, notifications, imports, and role changes.
- Role selection is available in a persistent demo switcher; route-like application views are role-gated.
- Student flows cover application, photo/signature validation, scheduling, status, correction, reschedule, confirmation, and notifications.
- Staff flows cover review queue, decisions, claiming, missed schedules, and today's summary.
- Administrator flows cover dashboard, users, settings, CSV import, reports, audit log, and role restrictions.
- Every action creates an audit entry. Contact information is masked unless Reveal is used, and Reveal is audited.
- All sample assets, fonts, and icons remain local; no external network calls are used.

## Constraints

- Status transitions are enforced in the UI.
- Settings define lead time, capacity, slots, cutoff, reschedule limits, and reschedule deadline.
- Rejected applications are final; students may start a new application.
- Approved applications can only claim on the selected date or with an audited staff override reason.
- Administrators cannot approve, return, or reject applications.
- Responsive behavior is mobile-first for students and desktop-first for staff/admin.
