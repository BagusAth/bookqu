---
id: BQ-171
title: Finish the audit polish items still open after the redesign
type: improvement
status: proposed
priority: P2
phase: 8
domain: booking
requirements: []
invariants: [INV-BOOK-01, INV-BOOK-02]
lane: heavy              # T5-15 and T5-16 touch booking state and logs; the rest is light-lane polish
approval: tech-lead
decision:
launch-blocker: false
depends-on: []
---

## Problem

The re-triage of [BQ-082](done.md) on 22 Nov 2026 closed 69 of its 85 audit items as fixed, obsolete or not a defect. Nine of the 16 left over were fixed or found done on 22 Dec 2026; these remain. IDs keep their audit names (`BUG-Tn-NN`, details in the closed audit files `done/BQ-061` … `done/BQ-066`).

| Item | Area | Current evidence |
|---|---|---|
| T1-14 | Landing | Anchor scroll snapping not verified in a browser. |
| T1-15 | Landing | Focus-visible ring on header links not verified. |
| T1-18 | Landing | Subtitle contrast not measured since the landing changes. |
| T1-19 | Landing | Theme transition flicker not verified. |
| T2-17 | Services | Duration accepts any minute value; a 5- or 15-minute step is a product choice (Product Lead, `D-NNN` if wanted). |
| T5-12 | Kelola (payment group) | Since BQ-183 a payment group shows one review form after its last session, because the mailed link always opens the group page. One review per session stays a product choice (Product Lead). |
| T5-16 | Booking status | `UpdateBookingStatus` changes one booking; sibling sessions of the same payment are not kept in step. |

## Plan

1. Verify the "not verified" rows in a browser first; close the ones that already hold.
2. Light lane: T1-14, T1-15, T1-18, T1-19, together with the landing page redesign.
3. Heavy lane, Tech Lead first: T5-16 (sibling sessions follow one status change, through `BookingState::canTransition`).
4. Product Lead: T2-17 and T5-12 only if wanted, as `D-NNN` entries.

## Invariants at risk

T5-16 changes booking states (INV-BOOK-01/02): every sibling transition goes through `BookingState::canTransition`. The other items are presentation only.

## Tests

Regression tests for T5-16; render assertions for the view items where meaningful.

## Docs to update

`docs/technical/domains/booking.md` for T5-16.

## Evidence (fill when done)

_Fill in when done._
