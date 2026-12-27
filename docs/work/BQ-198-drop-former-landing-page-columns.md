---
id: BQ-198
title: Drop the unread columns of tenant_landing_pages
type: refactor
status: proposed
priority: P2
phase: 8
domain: public-site
requirements: [FR-PUBLIC-007]
invariants: []
lane: heavy
approval: tech-lead
decision:
launch-blocker: false
depends-on: [BQ-158]
---

## Problem

BQ-196 moved the landing page design to `draft` and `published`. The former columns `template`, `headline`, `sections` and `banner_asset_id` are unread and stay for one release (ADR-0015), so a rollback still works.

## Plan

1. One release after BQ-196 is in production, drop the four columns in a migration with a working `down()`.
2. Remove the sentence about them from `public-site.md`.

## Invariants at risk

None. No code reads the columns; confirm with a search before the migration.

## Tests

The landing page tests on MySQL and MariaDB.

## Docs to update

`docs/technical/domains/public-site.md`.

## Evidence (fill when done)

_Fill in when done._
