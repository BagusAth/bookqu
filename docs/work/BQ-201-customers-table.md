---
id: BQ-201
title: Give customers their own table and payments one link to bookings
type: refactor
status: approved
priority: P1
phase: 5
domain: customers-reviews
requirements: []
invariants: [INV-TEN-01]
lane: heavy
approval: tech-lead
decision:
launch-blocker: true
depends-on: [BQ-199]
---

## Problem

The customer list is computed from every booking of the business each time it opens. Payments and bookings point at each other (`payments.idbooking` and `bookings.idpayment`), so every money query handles both.

## Plan

ADR-0026: `customers` with `bookings.idcustomer`, filled by `customers:link`; `bookings.idpayment` becomes the only link.

## Invariants at risk

Customers of one business must never appear in another. Totals stay computed from bookings and payments, so they cannot drift.

## Tests

List, detail, notes, reports, search and API give the same customers; isolation; `customers:link` can run again.

## Docs to update

ADR-0026, glossary, domain files, `product-decisions.md` (Untuk diketahui).
