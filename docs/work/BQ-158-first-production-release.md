---
id: BQ-158
title: First production release of the redesigned BookQu
type: ops
status: proposed
priority: P0
phase: 5
domain: staged-modules
requirements: []
invariants: []
lane: heavy
approval: tech-lead
decision: D-018
launch-blocker: true
depends-on: [BQ-017, BQ-019, BQ-020, BQ-021, BQ-022, BQ-157, BQ-199, BQ-200, BQ-201, BQ-202, BQ-203, BQ-204, BQ-205, BQ-206]
---

# BQ-158: First production release of the redesigned BookQu

Epic **E7 · Release** of the owner portal redesign, planned in [BQ-126](done.md). Specification: [`owner-portal.md`](../product/owner-portal.md). Release policy D-018 makes every redesign item a launch blocker.

## Problem

Production runs the code of 2026-11-23. Everything finished since then is in `integration` and waits for this release (D-018).

## Plan

1. Confirm every epic item is done and every launch blocker is closed.
2. Before migrating production, run this read-only check. Any row is an account with several businesses, which ADR-0016 locks out, so the Tech Lead resolves it first: `SELECT iduser, COUNT(*) FROM tenants GROUP BY iduser HAVING COUNT(*) > 1;` Run the duplicate-slot queries of `operations.md` §3 (BQ-200) at the same time.
   List the active subscriptions without an end date as well: `SELECT id, idtenant, idplan, trial_berakhir FROM subscriptions WHERE status = 'active' AND langganan_berakhir IS NULL;` After the release such a business continues on Basic at once when its `trial_berakhir` has passed (BQ-204). Tell the owner first, or record the end date of a period that was paid. With both dates empty the plan does not end and the daily sweep logs it.
   On staging, check with a real Google account: sign in, set the first password, disconnect Google, change the email, accept a team invitation (BQ-205, BQ-206).
3. Check that production sets no `MODULE_*` value: every module is `released` by default (ADR-0024). Run the release steps of ADR-0015 with backup and smoke tests.
4. Check that `APP_URL` names the server's own host, since any other host counts as a business domain, and that the active payment gateway has its server key.
5. Send one booking reminder and one early access confirmation on staging and read them in a real mail client (BQ-207, BQ-208). Both need the scheduler and the queue of BQ-020. Before a rollback, let the queue run empty: the old code would send a waiting reminder as a confirmation.
6. Open the landing page and `/booking` on one real connected domain (BQ-195, BQ-196); so far they were checked locally only.
7. After the first deploy, compare `build/manifest.json` in `public_html/` and `laravel/public/`; a rollback restores both (BQ-179).
8. Product Lead go/no-go (D-018).

## Scope

- **Acceptance criteria owned:** none (infrastructure for other items).
- **New requirements owned:** none.
- **ADRs:** ADR-0015, ADR-0021, ADR-0024.

## Invariants at risk

All.

## Tests

- Full suite on MySQL and MariaDB; production smoke test of booking, payment, refund, payout.

## Docs to update

- `docs/operations/operations.md`
- release notes

## Evidence (fill when done)
