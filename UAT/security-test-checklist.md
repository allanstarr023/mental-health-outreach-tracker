# Security Test Checklist — MOHT

All tests must use fake seed data only.

## 1) Authentication + Sessions

- [ ] Passwords are stored as hashes only (`password_hash`)
- [ ] Login uses `password_verify`
- [ ] Session ID regenerates after login
- [ ] Session cookie is HTTP-only
- [ ] Session times out after inactivity
- [ ] Logout destroys session and cookie

## 2) Access Control (RBAC)

- [ ] Unauthenticated users are redirected from protected pages
- [ ] Officer cannot access admin-only pages:
  - `/moht/users/index.php`
  - `/moht/users/audit.php`
- [ ] Supervisor can access Audit Logs
- [ ] Direct URL access is blocked where required (403/redirect)

## 3) CSRF

- [ ] All HTML POST forms include CSRF token
- [ ] Missing token rejects request
- [ ] Invalid token rejects request
- [ ] AJAX POST includes `X-CSRF-Token` and rejects if missing/invalid

## 4) Input Validation + Output Escaping (XSS)

Test input payload:

```text
<script>alert('test')</script>
```

- [ ] Saving payload into a patient/visit field does not execute JavaScript when viewing pages
- [ ] UI displays escaped text instead of running scripts

## 5) SQL Injection

Test input payloads:

```text
' OR '1'='1
```

- [ ] Login does not bypass authentication
- [ ] Search/filter does not return unintended results
- [ ] No SQL error details are shown to the user

## 6) Information Disclosure

- [ ] SQL error messages and stack traces are not shown in production-like mode
- [ ] Database credentials are not echoed to the browser
- [ ] Directory listing is disabled (Apache)

## 7) Path Traversal / Local File Access

Test URL patterns:

```text
../../config/database.php
```

- [ ] App does not expose server-side PHP files as raw text

## 8) Browser Log Review (DevTools)

- [ ] Console has no uncaught errors
- [ ] Network responses do not contain sensitive details on failures
