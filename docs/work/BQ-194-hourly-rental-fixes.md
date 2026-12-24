---
id: BQ-194
title: Make hourly rentals (courts, studios) work without workarounds
type: product-change
status: in-progress
priority: P1
phase: 4
domain: booking
requirements: [FR-SERVICE-002, FR-SCHEDULE-011, FR-SCHEDULE-014, FR-SCHEDULE-015, FR-BOOKING-010, FR-BOOKING-011, FR-BOOKING-012, FR-BOOKING-021]
invariants: [INV-BOOK-03, INV-BOOK-04, INV-BOOK-06, INV-SCH-01, INV-TEN-01]
lane: heavy
approval: product-lead
decision: D-037
launch-blocker: false
depends-on: []
---

## Problem

Found in the review of court rentals on 2026-12-24. The Tech Lead approved building it on a branch; the Product Lead's decision (D-037) is still needed before the merge.

1. "Kapasitas per slot" has no explanation, so a court with capacity 10 can be booked by strangers together and is priced per person.
2. A slot cannot end at 24.00 or later.
3. A booking of several hours cannot be moved, not even by the owner.
4. A walk-in records one slot only.
5. There is no weekly repeat.

Down payments and the Basic quota are out of scope.

## Plan

1. `services.booking_mode`, chosen by the owner: `private` (one party per slot) or `shared` (price per person). A service with capacity above 1 keeps `null` and works as before until the owner chooses.
2. Closing time 24.00 or on the next day. A slot belongs to the date on which it starts.
3. Reschedule moves the whole payment group, for the owner and the customer.
4. A walk-in takes several contiguous slots with one payment.
5. Weekly repeat, 2 to 12 meetings, recorded by the business only. Conflicts are shown before saving. Each meeting has its own payment.

## Invariants at risk

- INV-BOOK-03/04: occupancy stays in `BookingRules`; a private service stores capacity 1, or its parallel staff count.
- INV-BOOK-06: a group moves completely or not at all, in one transaction under the tenant lock.
- INV-TEN-01: every slot id is resolved inside the tenant.

## Tests

`Owner/ServiceBookingModeTest`, `Schedule/LateNightSlotsTest`, `Owner/WalkInMultiSlotTest`, `Owner/RecurringBookingTest`, `Booking/RescheduleGroupTest`.

## Docs to update

`docs/technical/domains/booking.md`, `schedule.md` and `catalog.md`; `docs/product/requirements.md` after the Product Lead's decision.

## Evidence (fill when done)

- 2026-12-24: whole suite on SQLite, 1,428 tests passed (PHP 8.4.25); PHPStan clean; the five new test files and the booking lock tests passed on MySQL 8.4.
- Browser check on a temporary database: service form, slots until 24.00, two-hour walk-in, weekly booking, and moving 19.00–21.00 to 20.00–22.00. The customer's reschedule page was covered by tests only.
- Known limits: one checkout cannot cross midnight; peak-price rules still end at 23.59; a mistyped closing time earlier than the opening time is read as the next day.
- 2026-12-24, after merging `agathan` (BQ-191 to BQ-193): whole suite 1,510 tests passed, PHPStan clean. The two-hour walk-in, weekly booking, slots past midnight and the group move were checked again in the browser on the redesigned pages.
