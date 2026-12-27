---
id: BQ-202
title: Limit the payment sweep and prune data nobody needs
type: improvement
status: approved
priority: P1
phase: 5
domain: payment
requirements: [NFR-PERF-002]
invariants: []
lane: heavy
approval: tech-lead
decision:
launch-blocker: true
depends-on: [BQ-199]
---

## Problem

`bookings:expire-payments` asks the provider about every expired payment in one run, so a slow provider delays the other scheduled work. Expired cache rows, customer links and failed jobs are never removed. Two tables do the same thing: remember that a notice was sent.

## Plan

1. Oldest first, about 45 seconds per run, and a pause for payments that could not be checked.
2. Daily pruning in small parts. Booking history, payments, refunds and activity logs are kept.
3. `sent_notices` replaces `booking_quota_notices` and `subscription_reminders`; `UsageLog::record` is no longer called.

## Invariants at risk

The provider is still asked before a payment expires (ADR-0007).

## Tests

The sweep continues in the next run, pruning keeps valid rows, no notice is sent twice.

## Docs to update

`payment.md`, `subscription.md`, `operations.md`.
