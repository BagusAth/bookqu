---
id: BQ-191
title: Closed days, phone numbers, payout account limit, immediate automatic slots and booking list labels
type: bug-fix
status: in-progress
priority: P1
phase: 8
domain: schedule
requirements: [FR-SCHEDULE-012, FR-SCHEDULE-015, FR-BOOKING-004, FR-BOOKING-010, FR-PAYOUT-002]
invariants: [INV-SCH-01, INV-BOOK-03, INV-TEN-01]
lane: heavy
approval: tech-lead      # approved 24 Dec 2026, points 1-5 as written
decision:
launch-blocker: false
depends-on: []
---

## Problem

1. `SimulateSlotPrices` prices all 24 hours of a weekday without opening hours, so a day off looks open.
2. Walk-in, registration, business profile and account forms check only the length of a phone number, so "abc" is saved. The walk-in form accepts 30 characters for a 20-character column.
3. `throttle:3,10,payout-account-changes` counts every request, so a mistyped account number uses up the limit and the owner sees a bare 429 page.
4. After saving opening hours or switching automatic opening on, slots appear only after the nightly run at 01.00.
5. The owner booking list labels a pending booking whose hold has lapsed "Menunggu bayar", while the tab leaves it out. Tab counts and the summary sentence follow the search, so they drop to 0.

## Plan

1. The simulator answers a status with the hours: `open`, `closed` (weekly day off), `closed_date`, or `no_hours` (the business has not filled in any opening hours; the whole day is priced as before). Open slots that exist on a weekly day off keep showing with their price.
2. One rule `App\Rules\PhoneNumber`: 10-15 digits, optional leading "+", single spaces or dashes. Used by every form that writes `users`, `tenants` or `bookings.nomorhp`: booking, walk-in, registration (also through Google), team invitation, first profile, business profile and account. Saved numbers are checked only when a form is saved.
3. `LimitPayoutAccountChanges` replaces the throttle: 3 successful changes per 10 minutes, and 3 wrong passwords per 10 minutes, per signed-in user. Requests of one user run one at a time, so parallel requests cannot pass the limit. `throttle:current-password` stays in front.
4. `SaveOpeningHours`, `CreateService` and `UpdateService` run `OpenAutomaticSlots` after their own transaction. The action reads and writes per service instead of per day, so a request stays short. A failure is reported and leaves the saved settings alone; the nightly run catches up.
5. The list asks `BookingRules` which pending bookings are still held and labels the rest by what happened. Tab counts ignore the filters; the result of a search has its own count.

## Invariants at risk

- INV-SCH-01, duplicate slots: opening still runs under the tenant lock and re-reads existing slots inside it.
- INV-BOOK-03: the label uses `BookingRules::applyOccupiesSlotCondition`; reading a page changes no status.
- INV-TEN-01: every new query names the tenant; tests cover a second tenant.

## Tests

`PriceRulesAndOpeningHoursTest`, `AutomaticSlotOpeningTest`, `TenantPayoutAccountTest`, `BookingManagementTest`, new `Unit/Rules/PhoneNumberTest` and `Owner/PhoneNumberFormsTest`. Screens at 390 and 1440 px.

## Docs to update

FR-SCHEDULE-012, FR-SCHEDULE-015, a phone number rule in `requirements.md`; `schedule.md`, `balance-payout.md`, `auth.md`, `booking.md`.

## Evidence (fill when done)

- Tests cover each point with its failures and a second tenant: `PriceRulesAndOpeningHoursTest`, `AutomaticSlotOpeningTest`, `TenantPayoutAccountTest`, `BookingManagementTest`, `PhoneNumberTest`, `PhoneNumberFormsTest`.
- One older assertion changed with the approved behaviour: the fourth payout account change on the form returns to the page with a message instead of a 429 page. `ChooseStaffTest` uses a valid number in its walk-in.
- Screens checked at 390 and 1440 px: price simulator, opening hours, booking list with a search.

- Point 5 also covers Beranda, Kalender, the customer panel and the search, through `GetBookingBadges`.
- Full suite run per folder on SQLite, PHPStan and Pint clean. Opening hours saved in a real browser with the unsaved-changes guard on: one request, no browser question. The MySQL lock tests were not run.
