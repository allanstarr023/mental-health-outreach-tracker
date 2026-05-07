# Mental Health Outreach Tracker

Secure, responsive PHP/MySQL web application for mental health outreach officers to manage patients, log home visits, and track medication schedules.

## Features

- Authentication with secure PHP sessions (admin / supervisor / officer roles)
- Patient management (add/edit/profile, risk flag, active/inactive)
- Visit logging (medication administered, frequency, notes, next due date)
- Calendar views:
  - Due Schedule (monthly / weekly / daily)
  - Actual Visits (monthly / weekly / daily)
- Search, filters, sorting, pagination
- Notifications (database-driven list + daily “due tomorrow” generation job)
- Audit logging (who did what and when)

## Tech Stack

- PHP 8+
- MySQL
- PDO prepared statements
- PHP Sessions (no JWT)
- Bootstrap 5 + HTML5 + CSS3
- Vanilla JavaScript + Fetch API (AJAX where appropriate)
- Apache / WAMP

## Folder Structure

**Application root (server-rendered app):**
`moht/`

```
mental-health-outreach-tracker/
  moht/
    api/                # JSON API router (session-authenticated)
    ajax/               # Fetch/AJAX handlers (JSON)
    assets/             # CSS/JS
    auth/               # login/logout/register
    calendar/           # due schedule + actual visit calendars
    config/             # database.php + session.php
    controllers/        # API controllers
    dashboard/          # dashboard page
    database/           # schema.sql + seed.sql (fake only)
    includes/           # header/footer/sidebar/components, csrf/json helpers
    jobs/               # CLI jobs (notifications_daily.php)
    notifications/      # notification screen
    patients/           # patient screens
    routes/             # API route definitions
    services/           # shared services (due date calc)
    settings/           # settings screen
    users/              # user management + audit logs
    visits/             # visit screens
    .htaccess
    index.php
```

## Environment Variables

The app supports environment-style variables for the MySQL connection:

- `DB_HOST` (default: `127.0.0.1`)
- `DB_NAME` (default: `quantwr6_moht`)
- `DB_USER` (default: `root`)
- `DB_PASS` (default: empty)
- `MOHT_SESSION_TIMEOUT` (seconds; default: `1800`)

In local WAMP development, you can also set these directly in `moht/config/database.php` if you prefer.

## MySQL Setup (phpMyAdmin)

1) Create schema:
- Import [schema.sql](file:///c:/wamp64/www/mental-health-outreach-tracker/moht/database/schema.sql)

2) Load fake development seed data:
- Import [seed.sql](file:///c:/wamp64/www/mental-health-outreach-tracker/moht/database/seed.sql)

## Run Locally (WAMP)

- Start Apache + MySQL in WAMP
- Open:
  - `http://localhost/mental-health-outreach-tracker/` (redirects to `/moht/`)
  - or directly: `http://localhost/mental-health-outreach-tracker/moht/`

## Default Seed Users (Development Only)

All seed accounts use password: `password`

- Admin: `admin@moht.local`
- Officer: `officer@moht.local`
- Supervisor: `supervisor@moht.local`

## API Endpoint List (Session Auth)

Base: `/mental-health-outreach-tracker/moht/api`

- `POST /auth/login`
- `POST /auth/register` (admin-only except first-user bootstrap)
- `GET /patients`
- `GET /patients/:id`
- `POST /patients`
- `PUT /patients/:id`
- `DELETE /patients/:id` (soft delete/deactivate)
- `GET /visits`
- `GET /visits/:id`
- `GET /patients/:id/visits`
- `POST /visits`
- `GET /calendar/month`
- `GET /calendar/day`
- `GET /calendar/upcoming`
- `GET /calendar/overdue`

## Security Notes

- Passwords are stored only as hashes (`password_hash` / `password_verify`)
- All DB access uses PDO prepared statements
- CSRF tokens are required for POST forms and AJAX writes
- Role-based access control protects admin/supervisor screens
- Errors returned to users are generic; server logs capture details

## Testing

Use the testing plan/checklists created in:

- [UAT folder](file:///c:/wamp64/www/mental-health-outreach-tracker/UAT/README.md)

## Future Improvements

- Firebase Cloud Messaging (push notifications)
- More granular notification rules (overdue/escalations)
- Automated CI checks + PHPUnit test suite
- Improved reporting/export for supervisors
