---
id: BQ-203
title: Drop the tables and columns that nothing reads any more
type: refactor
status: approved
priority: P1
phase: 5
domain: staged-modules
requirements: []
invariants: []
lane: heavy
approval: tech-lead
decision:
launch-blocker: true
depends-on: [BQ-200, BQ-201, BQ-202]
---

## Problem

After BQ-199 to BQ-202 several tables and columns are unread. They stay for one release so a rollback works (ADR-0015).

## Plan

One release later, still before the launch (BQ-158), drop: `usage_logs`, `job_batches`, `booking_quota_notices`, `subscription_reminders`, `customer_notes`; `payments.idbooking` and `manage_token`; `bookings.cancellation_token` and `reschedule_token`; the eight `midtrans_*` columns of `tenants`; the columns of BQ-198. Later, when their dates have passed: `plan_changes`, `early_access_signups`, `platform_settings` (Product Lead).

## Invariants at risk

None. Search code, views, seeders and tests again first, and confirm the database backup of that release.

## Tests

The migration up and down on a copy of the data; the whole suite.

## Docs to update

Domain files and the glossary.
