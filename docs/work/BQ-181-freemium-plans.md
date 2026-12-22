---
id: BQ-181
title: Replace the plans with Basic, Basic+ and Premium
type: product-change
status: proposed
priority: P1
phase: 5
domain: subscription
requirements: []
invariants: [INV-SUB-01, INV-PAY-01, INV-PAY-03, INV-BOOK-03]
lane: heavy
approval: tech-lead
decision: D-032
launch-blocker: true
depends-on: []
---

# BQ-181: Freemium plans

Umbrella item for [D-032](../product/product-decisions.md). The decision text is the specification; this item only orders the work. Nothing is built yet: the application still sells Small, Medium and Pro.

## Problem

D-032 replaces D-017 and changes D-002, D-011, D-019, D-021 and D-026. It touches plans, entitlement, payment fees, team roles, the public booking page and existing subscribers, so it cannot land as one change.

## Plan

Each part becomes its own work item and PR, in this order:

1. **Requirements first.** Update `docs/product/requirements.md`, `docs/product/product.md` §7 and an ADR for fees and downgrade.
2. **Plans and entitlement.** `plans` table, `config/plans.php`, `EntitlementRules`: limits, feature mapping (points 2 to 6 and 10), free Basic without payment.
3. **Downgrade to Basic** when a trial or paid plan ends, with reminders at 7, 3 and 1 days (point 12).
4. **Booking quota** of 50 online bookings on Basic (point 16) and the "Dibuat dengan BookQu" badge.
5. **Bookable staff** the customer can choose (points 9 and 13).
6. **Fees:** SingaPay fee and platform fee deducted from the owner's balance, and who pays on a refund (points 8 and 18).
7. **Early access trial** of 30 days and promo codes for trials (points 11 and 19).
8. **Existing subscribers** move to the new plans after a 30-day notice (point 15).
9. **Prices** on the landing page, registration and checkout, with "Segera hadir" labels (points 7 and 14).

Second release: deposit payments (point 17). Later: branches, white-label, automation, automatic WhatsApp reminders.

## To settle before coding

- Point 15 says nobody pays more than today, but Medium goes from Rp299.000 to Rp349.000 after 12 months.
- Point 19 closes early access on 31 January 2027 at 23.59 WIB; part 7 must be live before the first invitations are sent.
- Booking payments are credited at a 0% fee today (D-004). Existing owners must be told before part 6 goes live.
- The plan mapping marks three features as "ragu" (reviews, automatic completion with weekly summary, units).

## Invariants at risk

Plan checks stay in `EntitlementRules` only (INV-SUB-01). Fees must be credited once per payment, also for repeated provider events (INV-PAY-03). The quota must not change what counts as an occupied slot (INV-BOOK-03).

## Tests

Per part: entitlement per plan, downgrade and upgrade without data loss, quota at 40 and 50, fee and refund arithmetic, migration of each old plan.

## Docs to update

`docs/product/product.md` §7, `docs/product/requirements.md`, `docs/technical/domains/subscription.md`, `balance-payout.md`, `booking.md`, `public-site.md`.
