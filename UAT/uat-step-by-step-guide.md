# UAT Step-by-Step Guide — Mental Health Outreach Tracker (MOHT)

This guide is for executing User Acceptance Testing (UAT) on the local WAMP build using fake seed data only.

## 1) UAT Pre-Requisites

1. Start WAMP services:
   - Apache: running
   - MySQL: running
2. Confirm the project is accessible:
   - `http://localhost/mental-health-outreach-tracker/`
3. Open phpMyAdmin and confirm you can access the MySQL server.

## 2) Reset the UAT Database (Fake Data Only)

1. In phpMyAdmin, select the database:
   - `quantwr6_moht`
2. Import schema:
   - `moht/database/schema.sql`
3. Import seed data:
   - `moht/database/seed.sql`
4. Confirm seed results:
   - `users` has 3 records
   - `patients` has 8 records
   - `visits` has 20 records

## 3) Login (UAT Accounts)

1. Open:
   - `http://localhost/mental-health-outreach-tracker/moht/auth/login.php`
2. Login with any seeded user (password for all):
   - `password`
3. Suggested role-based coverage:
   - Admin: `admin@moht.local`
   - Officer: `officer@moht.local`
   - Supervisor: `supervisor@moht.local`

## 4) Browser-Log Troubleshooting During UAT

Keep DevTools open throughout testing.

1. Open DevTools:
   - Chrome/Edge: F12
2. Console tab:
   - Any red error lines should be recorded in the UAT log (copy/paste)
3. Network tab:
   - Filter by `fetch` / `xhr` / `doc`
   - Confirm responses are `200/201` for successful actions
4. Common symptoms:
   - `SQLSTATE[HY093] Invalid parameter number`: query uses a repeated named parameter; record the file/line shown and report it
   - `Unexpected token <`: HTML returned instead of JSON (often auth redirect or PHP warning); open the Network response body
   - `401 Unauthorized`: session expired or not logged in

## 5) Execute UAT (Recommended Order)

Use these files in the same folder:

1. Start with the checklist:
   - `UAT/testing-checklist.md`
2. Execute detailed cases:
   - `UAT/test-cases.md`
3. Log results as you go:
   - `UAT/manual-test-log-template.md`

### Step A — Smoke Checks

1. Load dashboard:
   - `/moht/dashboard/index.php`
2. Confirm no fatal errors appear.
3. Confirm the navbar renders and Notifications dropdown opens.

### Step B — Patient Workflow

1. Open patient list:
   - `/moht/patients/index.php`
2. Search:
   - Name, file number, address
3. Filters and sorts:
   - Due today / due tomorrow / overdue / upcoming
   - Monthly / bi-weekly / tri-weekly
   - Sort by next due earliest, name A–Z, last visit date
4. Open a profile:
   - verify visit history timeline shows medication/date/next due/officer

### Step C — Visit Workflow

1. Log a visit:
   - `/moht/visits/add.php?patient_id=1`
2. Confirm Next Due Date auto-calculates before saving.
3. Save and confirm:
   - Redirect returns to profile/daily view
   - Visit appears in patient history

### Step D — Calendar Workflow

1. Due Schedule calendar:
   - `/moht/calendar/monthly.php`
2. Click a day → Daily view:
   - `/moht/calendar/daily.php?date=YYYY-MM-DD`
3. Actual Visits calendar:
   - `/moht/calendar/visits_monthly.php`
4. Click a day → Actual Visits daily view:
   - `/moht/calendar/visits_daily.php?date=YYYY-MM-DD`

### Step E — Notifications Workflow

1. Open notifications screen:
   - `/moht/notifications/index.php`
2. Mark a notification read.
3. Confirm navbar badge updates after refresh.
4. Optional: run the daily job (CLI) and confirm no duplicates:
   - `php moht/jobs/notifications_daily.php`

### Step F — Audit Logs Workflow

1. Login as admin or supervisor.
2. Open Audit Logs:
   - `/moht/users/audit.php`
3. Confirm audit records exist for:
   - login/logout
   - patient create/update/deactivate/delete
   - visit create/update
   - notification read

## 6) UAT Evidence and Sign-Off

1. For each failed test:
   - Capture screenshot of the browser error
   - Copy the Console error (if any)
   - Copy the Network request URL + response (if any)
2. Record everything in:
   - `UAT/manual-test-log-template.md`
3. When all critical tests pass:
   - Complete `UAT/pre-deployment-checklist.md`
   - Obtain sign-off from UAT stakeholders
