# AJAX Handler Test Examples — MOHT

These examples assume you are logged in and your browser is on any `/moht/*` page.

## Browser Logs (DevTools)

- Console: shows JS errors
- Network: verify status codes + JSON response bodies

Common failure patterns
- `401 Unauthorized`: session expired or not logged in
- `Unexpected token <`: handler returned HTML instead of JSON (often a redirect/login page or a PHP warning)
- `400 Invalid CSRF token`: missing/invalid `X-CSRF-Token` on POST

## Helper: Get CSRF token (from the page)

```js
const csrf = document.querySelector('meta[name="csrf-token"]')?.content || "";
```

## 1) Patient search (JSON, GET)

Request:
```js
fetch("/mental-health-outreach-tracker/moht/ajax/patient_handler.php?action=search&q=F2000", {
  headers: { Accept: "application/json" }
}).then(r => r.json()).then(console.log);
```

Expected response shape:
```json
{ "ok": true, "patients": [ { "id": 1, "full_name": "...", "file_number": "...", "profile_url": "..." } ] }
```

## 2) Patient filter (JSON, GET)

Request:
```js
fetch("/mental-health-outreach-tracker/moht/ajax/patient_handler.php?action=filter&status=due_today&sort=next_due_date_asc", {
  headers: { Accept: "application/json" }
}).then(r => r.json()).then(console.log);
```

Expected
- Returns `patients` array with `next_due_date`

## 3) Notification summary (JSON, GET)

Request:
```js
fetch("/mental-health-outreach-tracker/moht/ajax/notification_handler.php?action=summary", {
  headers: { Accept: "application/json" }
}).then(r => r.json()).then(console.log);
```

Expected
- Includes counts and `unread_notifications`

## 4) Mark notification read (JSON, POST)

Request:
```js
fetch("/mental-health-outreach-tracker/moht/ajax/notification_handler.php?action=mark_read", {
  method: "POST",
  headers: {
    "Content-Type": "application/json",
    "Accept": "application/json",
    "X-CSRF-Token": csrf
  },
  body: JSON.stringify({ notification_id: 1 })
}).then(r => r.json()).then(console.log);
```

Expected
- `{"ok": true}`

## 5) Calendar: monthly due schedule (JSON, GET)

Request:
```js
fetch("/mental-health-outreach-tracker/moht/ajax/calendar_handler.php?action=month&month=2026-05", {
  headers: { Accept: "application/json" }
}).then(r => r.json()).then(console.log);
```

Expected
- Monthly day buckets and counts
