# Testing Checklist — Mental Health Outreach Tracker (MOHT)

This checklist is written for a local WAMP environment using fake seed data only.

## Test Environment

- WAMP: Apache + MySQL + PHP 8+
- Database tool: phpMyAdmin
- Browser DevTools: Console + Network tabs
- App URL (local):
  - `http://localhost/mental-health-outreach-tracker/moht/`
- Database (local default):
  - `quantwr6_moht`

## Pre-Test Setup

- [ ] Import `moht/database/schema.sql` into `quantwr6_moht`
- [ ] Import `moht/database/seed.sql` into `quantwr6_moht`
- [ ] Confirm you can open `/moht/auth/login.php`
- [ ] Confirm you can log in using seeded account:
  - `admin@moht.local` / `password`

## 1) PHP Modules (Pages)

- [ ] Login: `/moht/auth/login.php`
- [ ] Dashboard: `/moht/dashboard/index.php`
- [ ] Calendar (Due Schedule): `/moht/calendar/monthly.php`
- [ ] Calendar (Actual Visits): `/moht/calendar/visits_monthly.php`
- [ ] Patients: `/moht/patients/index.php`
- [ ] Patient Profile: `/moht/patients/profile.php?id=1`
- [ ] Log Visit: `/moht/visits/add.php?patient_id=1`
- [ ] Notifications: `/moht/notifications/index.php`
- [ ] Audit Logs (admin/supervisor): `/moht/users/audit.php`
- [ ] Settings: `/moht/settings/index.php`

Expected
- [ ] No PHP fatal errors
- [ ] No raw SQL errors shown in the browser

## 2) Database Tests

- [ ] Database exists: `quantwr6_moht`
- [ ] Tables exist:
  - [ ] `users`
  - [ ] `patients`
  - [ ] `visits`
  - [ ] `notifications`
  - [ ] `audit_logs`
- [ ] Foreign keys enforce integrity (try inserting invalid `visits.patient_id`)
- [ ] Indexes exist (from schema.sql)
- [ ] Seed data import has no SQL errors
- [ ] Duplicate patient file numbers are rejected
- [ ] Duplicate user emails are rejected

## 3) Database Connection (PDO)

- [ ] App loads pages and queries data normally (indicates PDO connect works)
- [ ] If DB credentials are invalid, user sees a safe message (no credentials/stack traces)
- [ ] Queries use prepared statements (spot-check by reviewing handlers)

## 4) Authentication

- [ ] Valid login works
- [ ] Invalid password shows “Invalid credentials”
- [ ] Inactive user cannot log in
- [ ] Session stores `user_id`, `full_name`, `role`
- [ ] Logout destroys session and blocks access to protected pages

## 5) Session + Access Control (RBAC)

- [ ] Protected pages redirect unauthenticated users to login
- [ ] Officer cannot open admin-only pages (e.g., Users)
- [ ] Supervisor can view Audit Logs
- [ ] Session expires after inactivity (`MOHT_SESSION_TIMEOUT`)

## 6) CSRF Protection

- [ ] All POST forms include CSRF token
- [ ] Removing CSRF token causes request to be rejected
- [ ] AJAX POST requests include `X-CSRF-Token` header and are rejected if missing

## 7) Forms

- [ ] Add patient (required fields validated)
- [ ] Edit patient (required fields validated)
- [ ] Log visit (required fields validated)
- [ ] Edit visit (required fields validated)

## 8) JavaScript Functions

- [ ] Due date preview updates immediately when visit date/frequency changes
- [ ] Toasts and loading overlay appear for AJAX actions
- [ ] Console shows no uncaught errors

## 9) Calendar Logic

Due Schedule calendar:
- [ ] Monthly view loads
- [ ] Days show counts
- [ ] Clicking a day opens Daily Schedule view

Actual Visits calendar:
- [ ] Monthly view loads
- [ ] Days show counts based on `visits.visit_date`
- [ ] Clicking a day opens Actual Visits daily view

## 10) Due Date Calculation (Server + Client)

- [ ] Monthly (+1 calendar month, month-end safe)
- [ ] Bi-weekly (+14 days)
- [ ] Tri-weekly (+21 days)
- [ ] JavaScript preview matches server result after save

## 11) Search + Filters + Sort

- [ ] Search by name works
- [ ] Search by file number works
- [ ] Search by address works
- [ ] Filters (due today/tomorrow/upcoming/overdue) work
- [ ] Frequency filters work
- [ ] Sort:
  - [ ] Next due date earliest
  - [ ] Patient name A–Z
  - [ ] Last visit date

## 12) Notifications

- [ ] Notifications page loads
- [ ] Notification list shows patient, due date, medication, address
- [ ] Mark as read works
- [ ] Navbar badge updates
- [ ] Daily job can be run manually (CLI) and inserts due-tomorrow notifications without duplicates

## 13) Audit Logs

- [ ] Login creates audit record
- [ ] Patient create/update/deactivate/delete creates audit record
- [ ] Visit create/update creates audit record
- [ ] Notification mark-read creates audit record

## 14) Security Protections

- [ ] SQL injection attempts fail
- [ ] XSS payloads render escaped (no script execution)
- [ ] Sensitive errors are not displayed
- [ ] Directory listing is disabled

## 15) Responsive UI Behavior

- [ ] Mobile layout: bottom nav visible, cards stack cleanly
- [ ] Tablet layout: tables scroll, sidebar collapses
- [ ] Desktop layout: sidebar visible, content cards aligned
