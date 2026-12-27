---
id: BQ-171
title: Finish the audit polish items still open after the redesign
type: improvement
status: proposed
priority: P2
phase: 8
domain: booking
requirements: []
invariants: []
lane: light
approval: product-lead
decision:
launch-blocker: false
depends-on: []
---

## Problem

The re-triage of [BQ-082](done.md) on 22 Nov 2026 closed 69 of its 85 audit items as fixed, obsolete or not a defect. Nine of the 16 left over were fixed or found done on 22 Dec 2026; these remain. IDs keep their audit names (`BUG-Tn-NN`, details in the closed audit files `done/BQ-061` … `done/BQ-066`).

| Item | Area | Current evidence |
|---|---|---|
| T2-17 | Services | Duration accepts any minute value; a 5- or 15-minute step is a product choice (Product Lead, `D-NNN` if wanted). |
| T5-12 | Kelola (payment group) | Since BQ-183 a payment group shows one review form after its last session, because the mailed link always opens the group page. One review per session stays a product choice (Product Lead). |

Closed on 28 Dec 2026: T1-14 (menu links stop at their section, no snapping), T1-15 (3 px focus ring on every header link), T1-18 (no text below 4.5:1 outside the drawings), T1-19 (the public pages have one theme), and T5-16 (one outcome for a run of consecutive hours, INV-BOOK-08).

## Plan

Product Lead: T2-17 and T5-12 only if wanted, as `D-NNN` entries. Without that wish, close this item.

## Invariants at risk

None while only the two product choices are open.

## Tests

With the choice, when made.

## Docs to update

None until a choice is made.
