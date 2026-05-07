# Responsive Design Checklist — MOHT (Bootstrap 5)

Use Browser DevTools device toolbar and real devices if available.

## Target Breakpoints

- Mobile: ≤ 576px
- Tablet: 577–991px
- Desktop: ≥ 992px

## Pages to Test

- [ ] Login: `/moht/auth/login.php`
- [ ] Dashboard: `/moht/dashboard/index.php`
- [ ] Calendar: `/moht/calendar/monthly.php`
- [ ] Actual Visits Calendar: `/moht/calendar/visits_monthly.php`
- [ ] Patient list: `/moht/patients/index.php`
- [ ] Patient profile: `/moht/patients/profile.php?id=1`
- [ ] Add patient: `/moht/patients/add.php`
- [ ] Log visit: `/moht/visits/add.php?patient_id=1`
- [ ] Notifications: `/moht/notifications/index.php`

## Mobile (Phone)

- [ ] Bottom navigation is visible and does not overlap content
- [ ] Buttons are touch-friendly (no cramped tap targets)
- [ ] Cards stack vertically; no horizontal scroll
- [ ] Tables, if present, are either hidden or scrollable (`.table-responsive`)
- [ ] Forms are readable and fields are full-width
- [ ] Calendar grid remains usable (counts visible, tap targets work)

## Tablet

- [ ] Sidebar can collapse
- [ ] Tables scroll horizontally without breaking layout
- [ ] Cards align in 2 columns where appropriate

## Desktop

- [ ] Sidebar visible, sticky top nav works
- [ ] Content cards align properly (no excessive whitespace)
- [ ] Calendar month grid displays as expected

## Visual Consistency

- [ ] Teal/green accent theme is consistent
- [ ] Status colors are consistent:
  - [ ] Red = overdue / due today
  - [ ] Yellow = due tomorrow
  - [ ] Green = upcoming / completed
- [ ] Typography is consistent and readable

## Browser Compatibility

- [ ] Chrome
- [ ] Edge
- [ ] Firefox
- [ ] Mobile Chrome
- [ ] Mobile Safari (if available)
