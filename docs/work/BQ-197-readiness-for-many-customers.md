---
id: BQ-197
title: Keep pages fast and schedules fair when many customers use BookQu
type: improvement
status: done
priority: P1
phase: 5
domain: booking
requirements: [FR-BOOKING-026, FR-SCHEDULE-012, FR-BOOKING-002, FR-AUTH-007, FR-PAYOUT-001]
invariants: [INV-BOOK-03, INV-BOOK-04, INV-TEN-01]
lane: heavy
approval: tech-lead
decision:
launch-blocker: true
depends-on: []
---

## Problem

Found by the audit of 2026-12-25 and approved by the Tech Lead through the developer session:

1. The balance ledger took 10.6 s with 1,000 payments and did not finish with 3,000; the customer list took 4.7 s with 1,000.
2. One visitor could hold a whole schedule with unpaid orders.
3. An owner could delete an account while bookings were coming up or an online payment could still arrive.
4. Public pages named a base price that the chosen hour did not have, and a closed date gave no reason.
5. A checkout lost the typed details when the customer went back; opening it without a time showed an empty order.
6. The forgot-password form told whether an address has an account.

## Plan

1. Look up booking codes for the shown page only; join payments to bookings in two indexed joins.
2. `CheckoutLimits`: 24 sessions per checkout, 3 unpaid orders per phone number, 48 sessions per hour per internet address.
3. Refuse account deletion in those cases.
4. `GetStartingPrices` for "Mulai Rp…", the price of the day or hour on the schedule page, the owner's reason on a closed date.
5. Keep the form in the browser tab until it is sent; send a checkout without a time to the schedule.
6. One answer for every address.

## Invariants at risk

- INV-BOOK-04: the unpaid orders are counted under the tenant lock.
- INV-TEN-01: every new query names the tenant; the limits count one business only.

## Tests

`Customer/CheckoutLimitsTest` (new), `Customer/ThreeStepBookingFlowTest`, `Unit/Domain/SlotPricingTest`, `Owner/PaymentsPageTest`, `Owner/CalendarPageTest`, `DeleteAccountWithOpenFundsTest`, `PasswordResetTest` (two assertions follow the approved neutral answer).

## Docs to update

`requirements.md`, `owner-portal.md` §8.14, `booking.md`, `schedule.md`, `auth.md`, `balance-payout.md`, `customers-reviews.md`, `operations.md` §8.

## Evidence (fill when done)

- Local MySQL, 500 businesses: ledger 0.29 s at 1,000 payments, 0.30 s at 3,000, 1.0 s at 24,000; customer list 0.16 s, 0.2 s and 1.2 s.
- Browser, phone and desktop: starting prices, price per hour, closed date with its reason, details kept after going back, checkout without a time. The last button, "Lanjut ke pembayaran", is covered by tests only.
- 2026-12-25: whole suite on SQLite, 1,588 tests passed (PHP 8.4.25); lock tests (20) and the affected files on MySQL 8.4 passed; PHPStan and Pint clean; `npm run build` done. MariaDB runs in CI.
