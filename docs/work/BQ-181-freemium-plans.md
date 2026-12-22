---
id: BQ-181
title: Replace the plans with Basic, Basic+ and Premium
type: product-change
status: approved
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

Umbrella item for [D-032](../product/product-decisions.md). The decision text is the specification; this item orders the work. Parts 1 to 10 are built on `agathan-paket-baru`; what is left is listed under "Before release".

## Problem

D-032 replaces D-017 and changes D-002, D-011, D-019, D-021 and D-026. It touches plans, entitlement, payment fees, team roles, the public booking page and existing subscribers, so it cannot land as one change.

## Plan

Each part becomes its own work item and PR into one branch, `agathan-paket-baru`. That branch enters `integration` once, when parts 1 to 10 are complete, so no half-built plan is ever deployed.

1. **Requirements first.** Update `docs/product/requirements.md`, `docs/product/product.md` §7 and an ADR for fees and downgrade.
2. **Plans and entitlement.** `plans` table, `config/plans.php`, `EntitlementRules`: limits, feature mapping (points 2 to 6 and 10), free Basic without payment.
3. **Downgrade to Basic** when a trial or paid plan ends, with reminders at 7, 3 and 1 days (point 12).
4. **Booking quota** of 50 online bookings on Basic (point 16) and the "Dibuat dengan BookQu" badge.
5. **Bookable staff** the customer can choose, and roles per plan (points 9 and 13).
6. **Reports per staff member** on Premium (points 6 and 14). Needs part 5.
7. **Payment at the business and reminders** on every plan: mark a booking "Lunas" for cash or direct transfer, never while an online payment is waiting, and "Kirim pengingat", which opens the owner's own WhatsApp (point 3).
8. **Fees:** SingaPay fee and platform fee deducted from the owner's balance with a breakdown for the owner, and who pays on a refund (points 8 and 18).
9. **Early access trial** of 30 days and promo codes for trials, managed in the admin panel (points 11 and 19).
10. **Existing subscribers** move to the new plans after a 30-day notice (point 15), and **prices** on the landing page, registration and checkout, with "Segera hadir" labels (points 7 and 14).

Done apart from this branch: early access closes by itself on 31 January 2027 (point 19, BQ-185).

Second release: deposit payments (point 17). Later: branches, white-label, automation, automatic WhatsApp reminders.

## Decided details

- **Prices follow the tables of D-032, written by the Product Lead.** Existing Medium subscribers pay Rp299.000 for 12 months, then Rp349.000 (point 15).
- The three features marked "ragu" (reviews, automatic completion with weekly summary, units) go to Basic+, by the rule "kalau ragu, masuk Basic+" (point 10).
- Existing subscribers keep every staff member they already have; the limit applies to new ones (point 15).

## Before release

- Part 9 must be live in production before the first invitations are sent, because an invited person has 14 days to create the account.
- Booking payments are credited at a 0% fee in production today (D-004). Existing owners must be told before part 8 goes live.
- `php artisan plans:announce-change --dry-run` lists the businesses that would be told about the move. The Product Lead picks the day; running it without `--dry-run` sends the notice, and the move follows by itself 30 days later.
- Questions for the Product Lead: a booking that is paid at the business (today every pending booking has an online payment, so "Lunas" rarely applies); who covers a balance that a refund leaves negative by the fees; whether "Pendapatan bersih" in Laporan should also subtract the fees.

## Invariants at risk

Plan checks stay in `EntitlementRules` only (INV-SUB-01). Fees must be credited once per payment, also for repeated provider events (INV-PAY-03). The quota must not change what counts as an occupied slot (INV-BOOK-03).

## Tests

Per part: entitlement per plan, downgrade and upgrade without data loss, quota at 40 and 50, fee and refund arithmetic, migration of each old plan.

Evidence: `Subscription/FreemiumPlansTest`, `Subscription/BasicPlanRefusesPaidRoutesTest`, `Payment/BookingFeesTest`, `Owner/SettleAndRemindTest`, `BookableStaffTest`, `ChooseStaffTest`, `StaffPageTest`, `StaffReportTest`. Checked in a browser at 375 and 1280 px.

## Docs to update

`docs/product/product.md` §7, `docs/product/requirements.md`, `docs/technical/domains/subscription.md`, `balance-payout.md`, `booking.md`, `public-site.md`.
