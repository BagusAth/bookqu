---
id: BQ-199
title: Index the business lists and rewrite the queries that read whole tables
type: improvement
status: approved
priority: P1
phase: 5
domain: booking
requirements: [NFR-PERF-001, NFR-PERF-004]
invariants: [INV-BOOK-03, INV-TEN-01]
lane: heavy
approval: tech-lead
decision:
launch-blocker: true
depends-on: []
---

## Problem

Measured on 2026-12-27 with 860,000 bookings, one business holding 50,000: owner pages took 1 to 5 seconds and the admin dashboard 5.5 seconds. `bookings` and `payments` had only a single index on `idtenant`; `whereDate()` hides the column from any index; "Perlu tindakan" checked every booking of the business on every page; the unit conflict query read the slots of all businesses; the membership was read up to 10 times per page.

## Plan

1. Composite indexes that start with the business, plus the ones for the minute sweep, the webhook lookup and the admin dashboard.
2. `DateIs` replaces `whereDate()`; a guardrail test keeps it out.
3. "Perlu tindakan" as id lists, the unit conflict query limited to the business, reports limited to the payments of the period.
4. `RequestMemo` remembers the membership, the plan and the slot runway while one page is built.

## Invariants at risk

The occupancy rule stays in `BookingRules`; only a business filter was added. The memo works for page views only: writes, commands and jobs always read again.

## Tests

`OwnerPageQueriesTest`, `DateIsTest`, the guardrail, and the whole suite on SQLite, MySQL and MariaDB.

## Docs to update

`architecture.md`, `booking.md`, `.ai/rules/data.md`.
