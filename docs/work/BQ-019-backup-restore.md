---
id: BQ-019
title: Automate backups and prove a restore
type: ops
status: in-progress
priority: P0
phase: 5
domain: —
requirements: [NFR-REL-004, NFR-REL-005]
invariants: []
launch-blocker: true
needs-lead-approval: true
depends-on: [BQ-018]
---

# BQ-019: Automate backups and prove a restore

## Problem

No backup policy exists for the production database or uploads (`storage/app`).

## Plan

Scheduled database + uploads backup with retention, stored outside the web root; run and record a restore test on staging.

## Evidence

2026-11-01: deferred until after launch; waiting for the Tech Lead to set up scheduled backups, uploads and a restore drill. Per-deploy database dumps already exist (operations §3/§6); this does not close scheduled backup/restore work or change its launch-blocker flag.

2026-11-22 (BQ-173): every production deploy now also archives `storage/app` as `db-backups/uploads-<timestamp>.tar.gz` (14 days). Scheduled backups between deploys and the restore drill remain for the Tech Lead.

2026-12-28 (D-040): `scripts/backup.sh` and `scripts/restore-check.sh` are built, copied to the server by the production deploy and proven locally (55 tables, equal row counts; the application's database and a filled database are refused). Left for the Tech Lead: the cron line of `docs/operations/operations.md` §6, one restore check on the server, and a monthly copy outside the server.
