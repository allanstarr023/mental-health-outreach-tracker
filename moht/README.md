# Mental Health Outreach Tracker (MOHT)

Secure, responsive PHP/MySQL web application for Mental Health Officers to manage patients, log home visits, and track IM medication schedules.

## Tech Stack (WAMP)

- PHP 8+
- MySQL
- Apache (WAMP)
- HTML5 + CSS3 + Bootstrap 5
- Vanilla JavaScript

## Local Setup (WAMP)

1) Start WAMP services (Apache + MySQL).

2) Create database + tables:
- Run `moht/database/schema.sql` in phpMyAdmin.
- Run `moht/database/seed.sql` for fake seed data only.

3) Configure database connection:
- Edit `moht/config/database.php` and set your MySQL host/user/password/database.

4) Open in browser:
- `http://localhost/mental-health-outreach-tracker/moht/`

## Default Seed Users (Fake)

All seed accounts use password: `password`
- Admin: `admin@moht.local`
- Officer: `officer@moht.local`
- Supervisor: `supervisor@moht.local`

## Notes

- Authentication uses `password_hash()` / `password_verify()`.
- Sessions use HTTP-only cookies, strict mode, and periodic session ID rotation.
- CSRF protection is enabled for POST forms.
- All database access uses PDO prepared statements.
- No real patient information is included.

## Troubleshooting (Browser Logs)

- Open DevTools:
  - Chrome/Edge: F12 → Console
- If pages fail to load or submit:
  - Check Console for JavaScript errors.
  - Check Network tab for failed requests (should mostly be full page loads and form posts).
- If you see a blank page:
  - Enable PHP error display in WAMP for local development, or check Apache/PHP error logs.
