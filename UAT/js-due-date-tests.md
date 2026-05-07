# JavaScript Due Date Tests — MOHT

The due date preview logic is tested by the existing browser-run test file:

- `moht/assets/js/dueDateService.test.js`

## How to Run (Browser)

1) Open this URL in your browser:

- `http://localhost/mental-health-outreach-tracker/moht/assets/js/dueDateService.test.js`

2) Open DevTools → Console.

Expected
- The console prints PASS/FAIL lines.
- Month-end clamping cases (e.g., Jan 31 → Feb 28/29) should PASS.

## How to Validate in the UI

1) Open Log Visit:
- `/moht/visits/add.php?patient_id=1`

2) Change:
- Visit date
- Frequency (Monthly / Bi-weekly / Tri-weekly)

Expected
- “Next Due Date (Auto-calculated)” updates immediately before saving.
