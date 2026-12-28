# ADR-0027: Asking the provider again when a payment's outcome is unknown

> **Status:** Accepted
> **Date:** 2026-12-28
> **Decider:** Tech Lead (agathan)
> **Work item:** BQ-211

## Context

ADR-0009 (decision 3) treats an `unknown` answer at the deadline like an unpaid one: the payment becomes `gagal` and is never looked at again. That relies on the provider's webhook to report a late success. When the status query fails and the webhook does not arrive either, the customer has paid while BookQu records nothing: no booking, no refund and no alert.

## Options

1. **Keep failing on `unknown`** and rely on webhooks and manual reconciliation. Simple, but a paid order can stay unnoticed.
2. **Keep the payment pending until the provider answers.** Nothing is missed while the provider is reachable again soon, but a payment closed by the customer, the owner or a claim of the slot is still never checked.
3. **Option 2, and keep asking about closed payments for a limited time.** Chosen.

## Decision

This replaces "`unknown` → expire" in ADR-0009 decision 3. The rest of ADR-0009 stays.

1. **An adapter answers `pending` or `gagal` only when the provider says so.** An unused payment link and a transaction the provider does not know are unpaid. An unreadable, failed or partial answer is `unknown`.
2. **`unknown` never closes a payment.** A payment past its deadline stays `pending` and is asked about again. Its slot is free all the same, because occupancy follows the deadline (INV-BOOK-03), so another customer can book it.
3. **A payment closed without a final answer from the provider keeps being checked.** `payments.provider_check_at` holds the next moment: after 5 minutes at first, growing to at most 2 hours, until 24 hours after the deadline. The rule is `PaymentRules::nextProviderCheck`.
4. **Money found this way follows the existing paths.** A success on a closed payment is a late success with one refund owed (BR-PAY-001). A success on a payment still pending follows the normal success transition, which refunds when the slot is taken.
5. **After 24 hours without an answer** the payment is closed and one critical log entry names it, so a person can compare it with the provider's dashboard.
6. **A payment without a checkout at the provider** (no link, token or external id) has nothing to ask and expires at its deadline as before.

## Consequences

- A webhook that never arrives no longer hides a payment, as long as the provider answers a status query within 24 hours.
- A payment can stay `pending` in the owner's lists after its deadline while the provider is unreachable.
- The sweep makes more status queries. It keeps its limit of 45 seconds per run.
- Enforced by `PaymentOutcomeIntakeTest`, `SingaPayStatusQueryTest` and `CommandsTest`.
