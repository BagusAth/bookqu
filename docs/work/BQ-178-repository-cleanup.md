---
id: BQ-178
title: Make the repository small, grouped and easy to navigate
type: refactor
status: in-progress
priority: P1
phase: 7
domain: staged-modules
requirements: []
invariants: []
lane: heavy
approval: tech-lead
decision:
launch-blocker: false
depends-on: []
---

# BQ-178: Repository cleanup

Approved by the Tech Lead on 22 Dec 2026.

## Problem

- `docs/` holds 273 files; 206 of them are finished work items, prototypes, audits and session plans. The 67 current documents are hard to find between them.
- `README.md` and `ROADMAP.md` describe a state that is months old.
- JavaScript lives in two places (`resources/js` through Vite and `public/js` by hand), vouchers and add-ons skip the Actions pattern, a few classes are too large, and three views are unused.

## Plan

Two PRs, each reversible on its own:

1. **Documentation.** Archive tag `archive/docs-2026-12`; finished items become rows in `docs/work/done.md`; the rest is grouped into `product/`, `technical/`, `operations/` and `work/`; `docs/README.md` and `docs/technical/peta-kode.md` are the entry points.
2. **Code.** Remove unused views, move voucher and add-on operations into Actions, serve all JavaScript through Vite, split the largest classes. No behaviour change. It is merged after the deploy fix for public assets.

## Invariants at risk

None changes. Voucher totals and booking queries keep their rules in `BookingPricing` and `BookingRules`.

## Tests

`DocumentationIntegrityTest` checks links and IDs in the new structure. The full suite, PHPStan and Pint must pass for both PRs; pages whose JavaScript moves are opened in a browser.

## Docs to update

`AGENTS.md`, `docs/operations/workflow.md`, `.ai/rules/documentation.md`, `.ai/rules/frontend.md`, ADR-0003 (amended), `README.md`, `docs/work/ROADMAP.md`.

## Evidence (fill when done)
