---
id: BQ-200
title: Let the database refuse duplicate slots and duplicate reviews
type: improvement
status: approved
priority: P1
phase: 5
domain: schedule
requirements: []
invariants: [INV-BOOK-04]
lane: heavy
approval: tech-lead
decision:
launch-blocker: true
depends-on: [BQ-199]
---

## Problem

The code refuses overlapping slots, but the database allows two slots of a service at the same date and time, and two reviews of one booking. Local data holds three such pairs, two of them with bookings on both slots. All three came from the random history of `BramaStudioSeeder`, not from the application.

## Plan

1. `data:find-duplicates` lists the pairs and changes nothing. Production does not have it before the release, so the Tech Lead runs the two queries of `operations.md` there first.
2. `--remove-empty` removes duplicates without bookings or money records. A pair with bookings on both slots waits for the Tech Lead; no booking is moved automatically.
3. Unique indexes on `schedules (idlayanan, tanggal, jam_mulai)` and `reviews (idbooking)`. The migration stops before changing anything while duplicates are left. Every writer already checks under the tenant lock, so no request reaches the index error.

## Invariants at risk

None is weakened; the indexes add a second guard.

## Tests

The indexes on MySQL and MariaDB, the command, and the messages.

## Docs to update

`schedule.md`, `operations.md`.
