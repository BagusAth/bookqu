---
id: BQ-179
title: Restore laravel/public/build when a deploy is rolled back
type: ops
status: in-progress
priority: P1
phase: 5
domain: staged-modules
requirements: []
invariants: []
lane: heavy
approval: tech-lead
decision:
launch-blocker: false
depends-on: []
---

# BQ-179: Restore laravel/public/build when a deploy is rolled back

## Problem

A failed deploy restores `public_html/build` from the backup, but not `laravel/public/build` (`.github/workflows/deploy-production.yml`, `rollback()`). The old code then reads the new manifest from `laravel/public/build` and asks for hashed files that are no longer in `public_html/build`, so pages lose their CSS and JavaScript. Found by reading the script on 22 Dec 2026; not reproduced on the server.

## Plan

1. In `rollback()`, also replace `laravel/public/build` with `$BACKUP_DIR/public-build`.
2. Check after a rollback that both manifests are identical.

## Tests

`DeployRollbackBuildTest` runs the rollback block against a copy of the folders with `php` and `composer` stubbed. Open: confirm on staging (BQ-017).
