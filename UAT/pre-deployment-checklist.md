# Final Pre-Deployment Checklist — MOHT

This checklist is for a production-like readiness pass. Use fake data only in development.

## Configuration

- [ ] DB connection is configured securely (no credentials committed into public repos)
- [ ] `DB_HOST/DB_NAME/DB_USER/DB_PASS` are set via environment or secure config
- [ ] Session timeout is set appropriately (`MOHT_SESSION_TIMEOUT`)

## Database

- [ ] Schema applied successfully
- [ ] Foreign keys and indexes exist
- [ ] Backups strategy defined (dump/restore procedure)

## Security

- [ ] No plaintext passwords stored
- [ ] CSRF validation enabled for POST + AJAX writes
- [ ] RBAC verified (admin/supervisor/officer)
- [ ] Error pages do not expose stack traces or SQL messages
- [ ] Directory listing disabled

## Core Workflows

- [ ] Login/logout
- [ ] Add/edit patient
- [ ] Log/edit visit + next due date is correct
- [ ] Due schedule calendar drill-down works
- [ ] Actual visits calendar drill-down works
- [ ] Search/filters/sort/pagination work
- [ ] Notifications list works + mark read works
- [ ] Daily notification job runs without duplicates
- [ ] Audit logs show required events and details

## UI/UX + Performance

- [ ] Mobile/tablet/desktop layouts are usable
- [ ] No broken links in nav/sidebars
- [ ] No Console errors
- [ ] No failing Network requests (404/500)

## Verification Commands (Local)

- [ ] PHP lint: `php -l` on modified PHP files
- [ ] Notifications job runs:
  - `php moht/jobs/notifications_daily.php`

## Sign-Off

- [ ] QA approved
- [ ] Stakeholder approved
