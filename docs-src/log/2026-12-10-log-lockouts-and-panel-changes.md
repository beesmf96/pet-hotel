---
title: Log lockouts and panel changes
description: Rate-limit lockouts and every change made through the Filament panels now leave a log line; closes the two A09 gaps left by the first OWASP check.
date: 2026-12-10
pr: 97
plan: ~
---

# Log lockouts and panel changes

## Asked
"yes go ahead": the two logging gaps left open in
`2026-12-06-owasp-check.md` (A09): lockouts, and admin actions in the
panels.

## Done
- **Lockouts on throttled routes.** A 429 from the `throttle` middleware is
  an HTTP exception, which Laravel never reports, and the middleware fires
  no event. A render callback in `bootstrap/app.php` now logs
  `request.throttled` (warning) with the path, the email tried, user, IP and
  retry time, then lets the normal 429 render. Covers sign-in, register,
  reset, Google, password change and reviews.
- **Lockouts on panel sign-in.** Filament's login rate limit is separate
  and fires no event either. `App\Filament\Pages\Auth\Login` extends
  Filament's page and logs `request.throttled` with the panel id; both
  panels use it.
- **Panel changes.** Users are read-only in the admin panel (no edit, no
  "make admin"), so the admin actions are on hotels, prices, photos,
  policies, facilities, owners, bookings and reviews.
  `App\Observers\PanelAuditObserver` logs `panel.created`, `panel.updated`
  and `panel.deleted` (notice) for those models, but only while a Filament
  panel is serving the request. Each line has the panel, user, IP, model,
  key, the names of the changed fields, and the values of a short safe list
  (`status`, `is_active`, `is_visible`, `role`, `capacity`, `hotel_id`,
  `user_id`). Free text such as guest notes or review comments is never
  copied.
- **Owner attach and detach.** A plain pivot fires no model events, so
  `hotel_owner` now has a pivot model, `App\Models\HotelOwner`, used by
  both sides of the relation. Attach logs `panel.created` and detach
  `panel.deleted` with the hotel and user ids.

## Not done
- **Owners' calendar edits** (`HotelAvailability`) are not logged: a
  30-night range would be 30 lines, and an owner changing their own
  calendar is not a security event. "Reset dates" also deletes with one
  query, which fires no model events.
- **Bulk deletes that skip models** would not be logged; Filament's
  `DeleteBulkAction` deletes model by model today (tested for reviews).
- Logs go to the default channel only. There is no alerting on a run of
  `request.throttled` lines yet.
- "Include administrators" on the branch rules is still off (a GitHub
  setting, left to the user).

## Produced
- ADR: none
- Knowledge: none
- Intake: none

## Verified
- New tests: `tests/Feature/Filament/PanelAuditLogTest.php` (6) and two
  lockout tests in `tests/Feature/Auth/SecurityLogTest.php`. 7 of the 8
  failed before the change; the eighth, "changes outside the panels are not
  logged", guards the other side and passed from the start
- PHPUnit with pcov, as CI: 596 tests pass, lines 99.00% (floor 98)
- `vendor/bin/pint`: pass
