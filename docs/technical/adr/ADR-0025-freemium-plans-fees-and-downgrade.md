# ADR-0025: Freemium plans, booking fees and the downgrade to Basic

> **Status:** Accepted
> **Date:** 2026-12-22
> **Decider:** Tech Lead; the product rules are D-032 (Product Lead)
> **Work item:** BQ-181

## Context

D-032 replaces Small, Medium and Pro with a free Basic plan, Basic+ and Premium. A business whose trial or paid plan ends no longer stops: it continues on Basic, and everything it had returns when it upgrades again. Until now an ended subscription had no plan at all, and every creation was refused (D-002).

## Options

1. **Write the downgrade into the data** when a plan ends: deactivate staff, promos and settings, and restore them on upgrade. Cons: needs a record of what was switched off, and an interrupted run leaves a business half downgraded.
2. **Compute the plan on every read** (chosen). Nothing is changed when a plan ends, so nothing has to be restored.

## Decision

1. **Every business has a plan.** `EntitlementRules::planKey()` answers `premium` during a trial, the paid plan while it runs, and `basic` in every other case, including a business without a subscription row. Basic has no row in `plans`, so it cannot be bought or expire.
2. **`config/plans.php` holds features, limits and labels** of every plan. Paid plans keep their price in `plans`, and the retired plans also their service and booking limits. This replaces ADR-0021 decision 4 for limits.
3. **Small, Medium and Pro stay in the configuration as retired plans**: they cannot be bought, and existing subscribers keep their contents until they are moved (D-032 point 15).
4. **A downgrade changes no data.** A feature outside the plan is refused where it is used, and its content is kept. Records above a limit stay; only adding is refused. For staff and team accounts the plan decides which ones are active on each read.
5. **The booking quota counts online bookings created in the current calendar month (WIB)** that are paid, completed or no-show. Walk-ins never count and are never refused. When a customer books, bookings that are still waiting for payment and hold their slot count too, so two customers paying at once cannot exceed the limit.
6. **Fees are taken from the owner's balance, never added to the customer's price.** The provider fee and the platform fee are frozen on the payment when it is credited, inside the same transaction and under the same once-only guard as the credit (INV-PAY-03).
7. **A refund always returns the full amount to the customer** and debits the balance by that amount. The fees taken at payment are returned to the owner only when BookQu caused the refund (D-032 point 18).

## Consequences

- `subscription-ended` responses, the ended-subscription storefront message and the creation gate disappear; the requirements FR-SUB-012 and FR-PUBLIC-008 are amended.
- A new feature gate needs one entry in `config/plans.php` and one check through `EntitlementRules`.
- Tests prove for each plan what is allowed, that ending and buying a plan changes no other row, and that fees are taken once.
- Updated: `docs/product/product.md` §7, `docs/product/requirements.md`, `docs/product/owner-portal.md` §6, and the domain files for subscription, balance, booking and team.
