---
id: BQ-195
title: Put the landing page on the own domain and booking on /booking
type: product-change
status: in-progress
priority: P1
phase: 8
domain: tenancy
requirements: [FR-TENANT-007, FR-PUBLIC-007]
invariants: [INV-TEN-01, INV-TEN-02, INV-TEN-03, INV-TEN-04]
lane: heavy
approval: product-lead
decision: D-035
launch-blocker: false
depends-on: []
---

## Problem

The landing page (BQ-154) was drawn on top of the service list, on the same address. A customer who only wants to book passes through it, and a business with its own domain has no home of its own. `TenantMiddleware` also resolved a slug before the host, so `<own-domain>/<other-business-slug>` opened another business's page.

## Plan

1. On a connected own domain, `/` is the landing page and `/booking` is the booking page. Without a published landing page or without the plan capability, `/` answers a temporary redirect (302) to `/booking`.
2. `/{slug}` on the platform is only the booking page, for every plan.
3. `customer.booking.program` stays the name of the booking page, so every "back to choosing a service" link follows. The landing page is `customer.booking.landing`.
4. Storefront slugs and `/early-access` answer 404 on an own domain.
5. The landing page has its own view and footer; the owner preview uses the same view. The three templates and the saved data stay as they are.
6. Halaman Booking → Halaman depan shows whether customers can see the page, and where.

New templates and further customisation follow in BQ-196.

## Invariants at risk

- INV-TEN-01/02: on an own domain the business comes only from the host; a slug is refused before any lookup.
- INV-TEN-03: the paths that were blocked on own domains stay blocked.
- Customer access (ADR-0006) keeps using the platform origin only.

## Tests

`Customer/OwnDomainLandingPageTest` (new), `Customer/CustomDomainBookingTest`, `Customer/StorefrontErrorBrandingTest`, `Owner/LandingPageAndDomainTest`.

## Docs to update

`product-decisions.md` (D-035), `requirements.md` (FR-TENANT-007, FR-PUBLIC-007), `owner-portal.md` §8.9, `domains/tenancy.md`, `domains/public-site.md`, `peta-kode.md`.

## Evidence (fill when done)

- 2026-12-24: whole suite on SQLite, 1,544 tests passed (PHP 8.4.25); PHPStan clean, Pint clean, `npm run build` done.
- 2026-12-25: landing page and owner preview checked in the browser with BQ-196. Still open: a look at a real connected domain.
