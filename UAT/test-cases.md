# Test Cases — Mental Health Outreach Tracker (MOHT)

Use this as the detailed manual test plan. All data is fake development-only.

## Legend

- Expected status codes for JSON endpoints: `200/201` success, `400/401/403/404/422` client error, `500` server error.
- For all tests: use Browser DevTools → Network + Console to confirm correct behavior.

## 1) Authentication

### TC-AUTH-01: Login (valid)
- Steps
  1. Open `/moht/auth/login.php`
  2. Login with `admin@moht.local` / `password`
- Expected
  - Redirects to `/moht/dashboard/index.php`
  - `audit_logs` contains an entry: `action=login`, `entity=user`

### TC-AUTH-02: Login (invalid password)
- Steps
  1. Login with `admin@moht.local` / `wrong`
- Expected
  - Shows “Invalid credentials”
  - `audit_logs` contains `action=login_failed` with meta including attempted email (never log passwords)

### TC-AUTH-03: Logout
- Steps
  1. Click Logout
  2. Try to open `/moht/dashboard/index.php` directly
- Expected
  - Redirects to `/moht/auth/login.php`

## 2) Patients

### TC-PAT-01: Create patient (valid)
- Steps
  1. Open `/moht/patients/add.php`
  2. Create a patient with unique file number, address, phone (optional), risk flag (optional)
- Expected
  - Redirects to profile
  - `patients` row created
  - `audit_logs` entry: `action=create`, `entity=patient`

### TC-PAT-02: Create patient (duplicate file number)
- Steps
  1. Create patient using an existing file number (e.g., `F20001`)
- Expected
  - Shows “File number already exists.”
  - No new row inserted

### TC-PAT-03: Edit patient (toggle active)
- Steps
  1. Open patient profile → Edit Patient
  2. Toggle Active off → save
- Expected
  - Patient remains viewable by direct profile URL but list may omit depending on filters
  - `audit_logs` has `update` plus `deactivate` entry for the patient

### TC-PAT-04: Patient list (search + filters + sort)
- Steps
  1. Open `/moht/patients/index.php`
  2. Search by name/file/address
  3. Apply filters: due today/tomorrow/upcoming/overdue, monthly/bi/tri
  4. Sort by next due earliest, name A–Z, last visit date
- Expected
  - Results match filters and sort selection
  - No PHP errors

## 3) Visits

### TC-VIS-01: Log visit (valid)
- Steps
  1. Open `/moht/visits/add.php?patient_id=1`
  2. Pick a visit date and frequency
  3. Confirm next due date auto-populates before saving
  4. Save
- Expected
  - Visit is created
  - Patient `last_visit_date`, `last_medication`, `last_frequency`, `next_due_date` update
  - `audit_logs` entry: `action=create`, `entity=visit`

### TC-VIS-02: Edit visit (admin/supervisor)
- Steps
  1. Login as admin/supervisor
  2. Open `/moht/visits/edit.php?id=<visit_id>`
  3. Change frequency/date and save
- Expected
  - Visit updates
  - If it was the latest visit for that patient, patient “last_*” fields update
  - `audit_logs` entry: `action=update`, `entity=visit`

## 4) Due Date Calculation

### TC-DUE-01: Monthly clamp
- Steps
  1. Log visit with date `2026-01-31` and frequency `monthly`
- Expected
  - Next due date is the last valid day of February (28/29 depending on year)

### TC-DUE-02: Bi-weekly / Tri-weekly
- Steps
  1. Use a known date (e.g., `2026-01-15`)
  2. Choose `bi_weekly` and confirm +14 days
  3. Choose `tri_weekly` and confirm +21 days
- Expected
  - Client preview matches server stored value

## 5) Calendar

### TC-CAL-01: Due Schedule monthly
- Steps
  1. Open `/moht/calendar/monthly.php`
  2. Confirm counts appear on days with due patients
  3. Click a date
- Expected
  - Opens `/moht/calendar/daily.php?date=YYYY-MM-DD`

### TC-CAL-02: Actual Visits monthly
- Steps
  1. Open `/moht/calendar/visits_monthly.php`
  2. Confirm counts appear on days with logged visits
  3. Click a date
- Expected
  - Opens `/moht/calendar/visits_daily.php?date=YYYY-MM-DD`

## 6) Notifications

### TC-NOTIF-01: Notification list
- Steps
  1. Open `/moht/notifications/index.php`
- Expected
  - Shows patient name, medication, due date, address for each notification row

### TC-NOTIF-02: Mark read
- Steps
  1. Click “Mark Read” on an unread notification
- Expected
  - Notification becomes read (moves to “All” only if list is showing “Unread”)
  - `audit_logs` entry: `action=read`, `entity=notification`

## 7) Audit Logs Screen

### TC-AUD-01: View audit logs
- Steps
  1. Login as admin or supervisor
  2. Open `/moht/users/audit.php`
  3. Filter by entity/action/user
  4. Open a Details modal
- Expected
  - Table loads and filters work
  - Details modal shows formatted JSON meta

## 8) AJAX Handlers (JSON)

Run these in DevTools Console after login (example base path shown):

- `/moht/ajax/login_handler.php`
- `/moht/ajax/patient_handler.php`
- `/moht/ajax/visit_handler.php`
- `/moht/ajax/calendar_handler.php`
- `/moht/ajax/notification_handler.php`

Expected
- All responses are JSON
- Unauthorized requests return `401`
- Invalid CSRF for POST returns `400/401/422` with JSON error
