# Payment & refund

Owns money movement for booking and subscription payments through the unified gateway (SingaPay default, Midtrans alternative), status synchronization, expiry and refunds. Rationale: ADR-0001.

## Entry points

| Kind | Where |
|---|---|
| SingaPay webhook | `POST /api/webhooks/singapay/transaction` (`singapay.webhook.transaction`) → `Webhook/SingaPayWebhookController` → `Actions/Payment/ProcessSingaPayWebhook` (timestamp + HMAC) → `PaymentOutcomeIntake::receive` |
| Midtrans webhook | `POST /midtrans/webhook` (`midtrans.webhook`) → `Webhook/MidtransWebhookController` → `Actions/Payment/ProcessMidtransWebhook` (SHA-512 signature with the payment's key) → `PaymentOutcomeIntake::receive` |
| Customer status poll / callback | `Customer/BookingPaymentController::checkPaymentStatus`, `handleCallback` → `PaymentOutcomeIntake::check` |
| Owner subscription status | `Owner/OwnerCheckoutController::checkPaymentStatus`, `handleCallback` → `PaymentOutcomeIntake::check`; the browser's payload is ignored (BQ-070) |
| Expiry | `bookings:expire-payments` every minute, booking and subscription payments past `expired_at` + margin (`Console/Commands/ExpireBookingPayments`) → `PaymentOutcomeIntake::check` (provider first, then `Expired`; no clear answer keeps the payment pending) and `recheck` for closed payments whose `provider_check_at` is due (ADR-0027); GET pages only display stored state |

CSRF is disabled only for the webhook paths (`bootstrap/app.php`).

## Operations

**Payment lifecycle module** (`Actions/Payment/PaymentLifecycle`, ADR-0004) is the only writer of `payments.status` and of refunds:

- `transition(payment, PaymentTransition, method)` → `PaymentTransitionResult` (`changed`, `already-final`, `rejected` + reason, `refund-owed`). Reasons: `ProviderSucceeded`, `ProviderFailed`, `Expired`, `CancelledByPayer`, `InitiationFailed`, `SettledByOwner`. One transaction (joins the caller's), tenant row locked first, then the payment; transitions validated by `PaymentState`; idempotent.
- `SettledByOwner` stores the method the team chose (`cash` or `transfer`) and `provider = manual`, so this money is never credited or refunded by BookQu.
- `recordSettled(attributes)` for payments settled at creation (free `gratis`, walk-in).
- `refundCancelledBooking(booking)` — at most one refund per payment, only when the payment succeeded.
- `RefundCause` (`refunds.cause`) decides who pays the fees of a refunded payment (D-032 point 18): `business_cancel` and `customer_request` leave them with the owner; `late_success` and `double-payment` are caused by BookQu and return them.
- Consequences go through an internal seam: `Lifecycle/BookingGroupConsequences` (whole group paid or cancelled, customer-access delivery intent, owner notification + invoice for provider success) and `Lifecycle/SubscriptionConsequences` (activate the plan).
- A provider success for a payment already `gagal`, or for a group with a cancelled booking, records one refund owed, keeps the bookings cancelled, notifies the owner (`PaymentRefundOwedOwnerNotification`) and the customer (`LatePaymentMail`), and logs `critical`.
- `SaveRefundAccount` stores the bank account of the customer for a pending refund without a request, once, as an accepted `refund_requests` row (FR-REFUND-008). A payer who returns to a closed payment with a refund goes on to the management page.
- Payer cancel, expiry and owner settlement request gateway cancellation after commit (`PaymentGatewayInterface::cancel`). Midtrans expires the Snap transaction; SingaPay has no cancel call and does nothing. A failure is logged and never reverses the local decision.

Subscription order ids come from `PaymentRules::generateSubscriptionOrderId()`: `BQ-YYYYMMDD-` plus 10 random characters (SEC-7). An earlier version took the next number of the day, so two checkouts at the same moment could collide on the unique `order_id` index and an id revealed its neighbours. Booking order ids come from `PaymentRules::generateOrderId()`: `BKG-` or `FREE-`, the tenant id, `YYYYMMDD-` and the same random suffix.

Callers: `PaymentOutcomeIntake` (provider outcomes), `CreateBookingPayment` (free / pending payment + gateway initialization), `CreateSubscriptionPayment`, `UpdateBookingStatus` (owner settlement), `CancelBooking` (refund), `EvictStalePendingBookings` and the payment pages (expiry, payer cancel).

**Outcome intake** (`Actions/Payment/PaymentOutcomeIntake`, ADR-0007) validates every provider outcome once and hands `sukses`/`gagal` to the lifecycle. It never writes state.

- `receive(ProviderOutcome)` checks, in order:
  - the payment is found by its references (order id, then provider id);
  - the reporting provider equals `PaymentRules::providerOf()`, the only ownership rule;
  - the tenant exists;
  - a success carries an amount and a currency;
  - the currency is IDR;
  - the amount equals the stored amount to the rupiah (`PaymentRules::amountMatches`).

  A rejection logs `critical` and changes nothing. `pending` and `unknown` change nothing.
- `refresh(payment)` asks the payment's own provider (`queryOutcome`) and applies the answer. Successful and manual payments are not sent to a provider.
- `check(payment)` runs `refresh`, then expiry if the payment is still pending past `expired_at`.
- Webhook responses come from `WebhookResponse`; a payment of another provider answers like a missing one. Before the Midtrans signature is verified, an unknown order, another provider's payment and a wrong signature all get the same `403 Invalid signature` (`forUnverified`, SEC-6), so an unsigned request cannot probe which order ids exist. Fields that are not plain values get that answer before the lookup, and every notification is refused while no Midtrans server key is configured (logged as an error).
- Both webhook routes are throttled at 120 requests per minute per IP (`throttle:120,1,payment-webhook`); providers retry a notification answered with 429.

Payer cancellation (BQ-002) runs through CustomerAccess/CancelCheckoutPayment: a matching Checkout/Management grant is revalidated under the tenant lock. Only pending payments with a known future deadline can be cancelled; exact deadline, terminal state or a rejected lifecycle result yields a sanitized 422. The entire pending group is cancelled once, with no initial refund. Model expiry/payability delegates to PaymentRules (expired at now >= expired_at); settlement margin remains a separate occupancy/reclaim rule.

## Infrastructure boundary

`App\Contracts\Payments\PaymentGatewayInterface` (`createBookingPayment`, `createSubscriptionPayment`, `queryOutcome` → `ProviderOutcome`, `cancel`) implemented by `Infrastructure/Payments/SingaPay/SingaPayPaymentGateway` (+ `SingaPayClient`, `SingaPayWebhookVerifier`: HMAC signature over the sorted payload + `X-TIMESTAMP` tolerance `SINGAPAY_WEBHOOK_TOLERANCE_SECONDS`) and `Infrastructure/Payments/Midtrans/MidtransPaymentGateway` (Snap, SHA-512 signature, status API, `expire` for cancel).

- Each adapter translates its notifications with `outcomeFromNotification()`, so provider status words stay in the adapters.
- SingaPay's `queryOutcome` (BQ-074) reads the payment link stored in `external_id`. Once the link's `current_usage` is at least 1, it looks up the paid entry of that link in the merchant's payment-link history (newest first, up to 500 entries) and reports `sukses` with the paid amount. A link that was never used is `pending`, so the deadline closes it. Any other or unreadable answer is `unknown`: SingaPay never reports `gagal` through a query. An unpaid answer is reused for 10 seconds per payment, so status pages that poll do not call SingaPay on every request.
- `payments.provider_check_at` is the next time the sweep asks the provider about a payment without a final answer (ADR-0027). `PaymentLifecycle::fail` sets it for a payment closed while its link could still be paid, and `PaymentOutcomeIntake` moves it on: 5 minutes at first, at most 2 hours, until 24 hours after the deadline. Then one critical log entry names the payment. A success found on a closed payment records one refund (BR-PAY-001).
- SingaPay payment links are created with `required_customer_detail = false` (booking and subscription), so the hosted page does not ask again for the name, phone and email already entered in BookQu (Tech Lead 2026-11-08). The page still shows the amount and the payment-method choice. SingaPay offers no documented field to prefill those details.
- All provider settings live in `config/payment.php`; `config/midtrans.php` was removed.

`PaymentGatewayManager::driver()` picks `config('payment.default')` (`PAYMENT_GATEWAY_DRIVER`); `forPayment()` picks the payment's own `provider`.

## Rules

`App\Domain\Payment\PaymentState` (states, transitions, provider status mapping) · `App\Domain\Payment\PaymentRules` (one payment deadline per purpose and settlement margin — `deadlineFor`, `isReclaimable` — provider ownership, exact amount, expiry, Midtrans signature, order id, subscription price) · `App\Domain\Payment\ProviderOutcome`.

## Data

`payments`: `idtenant`, `tipe` (`booking` / `subscription`), `idplan`, `idbooking` (unused since BQ-201, dropped by BQ-203; `bookings.idpayment` is the link, ADR-0026), `jumlah`, `status`, `metode`, `provider`, `order_id`, `external_id`, `manage_token`, `snap_token`, `payment_url`, `expired_at`, `provider_check_at`, payer fields. `refunds`: `booking_id` (nullable: a late subscription payment has no booking), `payment_id`, `jumlah`, `status`, `refund_reference`. `price_breakdown` (JSON, BQ-148): the frozen breakdown of a booking group (lines per slot, base subtotal, add-ons, promo, total); `jumlah` equals its total. Null for subscription payments and bookings placed before BQ-148. `provider_fee`, `platform_fee` and `net_amount` (BQ-181) are written once, when the payment is credited ([balance-payout.md](balance-payout.md)); `jumlah` stays what the customer paid.

## Invariants

- **INV-PAY-01** — payment state is separate from booking state.
- **INV-PAY-02** — status ∈ `pending`, `sukses`, `gagal`; `sukses` and `gagal` are terminal; expiry ⇒ `gagal`.
- **INV-PAY-03** — duplicate provider events change nothing twice.
- **INV-PAY-04** — success only from a verified webhook or a server-side status query.
- **INV-PAY-05** — an existing payment always uses its own provider.
- **INV-PAY-06** — at most one refund per payment; refund state is separate.

A provider success that arrives after the deadline plus margin, before the sweep closed the payment, is delivered only while the group can still take its slots (`AvailabilityRules::canStillHold`: slot and date open, room left, no unit in use elsewhere). Otherwise the group is cancelled and one refund is owed, as in BR-PAY-001.

A verified failure, or a Midtrans refund or chargeback status, for a payment that is already `sukses` changes nothing. `PaymentOutcomeIntake` logs one critical event per payment and result, which the operations alert mails; reversing the balance credit is a manual decision.

## Evidence

`tests/Feature/Payment/PaymentLifecycleTest.php` (module interface), `BookingFeesTest.php` (fees per plan, repeated events, refunds per cause, reconciliation), `tests/Feature/Actions/Payment/PaymentLifecycleLockingTest.php` (tenant-first and payment locks, MySQL/MariaDB), `tests/Feature/Payment/PaymentActionTest.php`, `PaymentGatewayDriverTest.php`, `SingaPayIntegrationTest.php` (65 tests), `SingaPayStatusQueryTest.php` (status query from recorded sandbox responses), `Owner/CheckoutMidtransTest.php`, `Customer/PaymentGroupManagementTest.php`, `tests/Unit/Domain/PaymentStateTest.php`, `PaymentRulesTest.php`.

Additional payer-cancel evidence: tests/Feature/Customer/CancelCheckoutPaymentTest.php and tests/Feature/Actions/CustomerAccess/CancelCheckoutPaymentTransactionTest.php (real commit visibility, released tenant mutex and rollback suppression on MySQL).

BQ-005: subscription checkout returns a generic payment failure to the owner; the failed payment still uses InitiationFailed. Midtrans/SingaPay initiation, status and cancellation diagnostics retain payment/order identifiers, exception type or HTTP status, without raw remote response bodies/messages. `tests/Feature/Customer/SafeOperationErrorsTest.php` covers both gateway layers and user-facing responses. BQ-077: `bookings:expire-payments` reports a failed expiry with the payment and tenant ids and the exception type/location, in the log and on the console, and continues with the next payment. It never writes the exception message. Evidence: `tests/Feature/Console/RedactedOperationalDiagnosticsTest.php`.

BQ-157 (D-011, D-016): every payment uses the platform gateway keys. `MidtransPaymentGateway` no longer reads tenant keys, the owner payment mode and its settings action are removed, and a migration erases the stored `tenants.midtrans_*` keys.

**Payment at the business (FR-SUB-017, BQ-181).** Pemilik, Manajer and Kasir hold `bookings.settle`. The booking panel offers "Lunas, tunai" and "Lunas, transfer bank" only for a pending payment without a provider link (`PaymentRules::canSettleAtBusiness`); `PATCH owner.bookings.status` with `status = paid` and `metode` applies the same rule through `UpdateBookingStatus`, and the booking history names the actor and the method. Checkout always creates a payment of the active provider and cancels the booking when that payment ends, so today only older or imported payments reach this state. A customer who pays on site after an online payment ended is recorded as a walk-in (ADR-0023); the panel says so. A late online success of the closed payment ends in one `late_success` refund. Evidence: `Owner/SettleAndRemindTest`.

## Status

Functional: Implemented · Verification: Verified (partial) · Architecture: Target (lifecycle module, outcome intake, one payment deadline)

## Known gaps

| Gap | Item |
|---|---|
| The SingaPay status query uses endpoints confirmed against the sandbox API and a community SDK, not official vendor documentation. Its history list ignores filters, so a payment older than the newest 500 link payments of the merchant stays `unknown` | BQ-074 |
| `payments.provider` is backfilled but still nullable | BQ-074 |
| SingaPay payment links are not cancelled at the gateway (SingaPay has no such call, ADR-0007; a late success is refunded) | — |
| Production credentials and webhook URLs not yet verified | BQ-022 |

Implemented decisions: [ADR-0004](../adr/ADR-0004-payment-lifecycle-module.md) (one lifecycle module, implemented by BQ-067), [ADR-0007](../adr/ADR-0007-provider-outcome-intake.md) (provider outcomes through one intake, BQ-032; late success BQ-003; owner callback BQ-070; gateway cancel BQ-002/BQ-049) and [ADR-0009](../adr/ADR-0009-pending-payment-lifetime.md) (one payment deadline, provider-first sweep for booking and subscription payments, BQ-071).

BQ-087 (ADR-0023): owner status changes wait for the existing online hold. Owner settlement is limited to unlinked payments, and cancellation after the hold expires the payment in the same transaction. A verified provider success after a historical cash settlement records one double-payment refund and alerts the owner.

BQ-138 backend: Management grants can submit one open refund request per payment group when the tenant policy allows it. Bank data is encrypted and omitted from model serialization. The lifecycle records the agreed amount and debits credited balance once. Admin transfer details are exposed only for pending refunds, through a CSRF-protected request with no-store response.

Bundle C (ADR-0019): checkout stores promo and add-on lines in the frozen breakdown. The payment total equals the quote. Tenant-locked reservations hold promo quota and finite item stock until the payment succeeds or fails. Success consumes them once, failure releases them, and late success does not reserve again. Free bookings and walk-ins consume applicable reservations within placement.
