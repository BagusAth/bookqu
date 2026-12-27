# Domains

One file per domain. Each file says **what the domain owns, where its code lives, which invariants it protects, what proves them, and how healthy it is**. Read only the domain you are working on.

This is the descriptive map of the current system. The normative rules live in `docs/technical/architecture.md` and `.ai/rules/`; required behaviour lives in `docs/product/requirements.md`.

## Index

| Domain | File | Functional | Verification | Architecture |
|---|---|---|---|---|
| Tenancy & business profile | [tenancy.md](tenancy.md) | Implemented | Needs Verification | Target (gaps noted) |
| Authentication & accounts | [auth.md](auth.md) | Implemented | Verified (partial) | Needs Refactor |
| Catalog (services, categories) | [catalog.md](catalog.md) | Implemented | Verified | Target |
| Schedule & availability | [schedule.md](schedule.md) | Implemented | Verified | Needs Refactor |
| Booking | [booking.md](booking.md) | Implemented | Verified | Needs Refactor |
| Customer access (access links) | [customer-access.md](customer-access.md) | Implemented | Verified | Target |
| Payment & refund | [payment.md](payment.md) | Implemented | Verified (partial) | Target |
| Subscription & billing | [subscription.md](subscription.md) | Implemented | Verified (partial) | Target (gaps noted) |
| Platform balance & payouts | [balance-payout.md](balance-payout.md) | Implemented | Verified | Target |
| Customers CRM & reviews | [customers-reviews.md](customers-reviews.md) | Implemented | Verified | Target |
| Notifications & mail | [notifications.md](notifications.md) | Implemented | Needs Verification | Needs Refactor |
| Insights (dashboard, calendar, analytics, reports) | [insights.md](insights.md) | Implemented | Needs Verification | Needs Refactor |
| Owner integrations (Google Calendar, API, webhooks) | [integrations.md](integrations.md) | Implemented | Verified | Target |
| Module registry & owner shell | [staged-modules.md](staged-modules.md) | Implemented | Verified | Target |
| Platform admin | [admin.md](admin.md) | Implemented | Verified | Target |
| Public site (landing, pricing, legal, sitemap) | [public-site.md](public-site.md) | Implemented | Verified | Target |

## Status vocabulary

| Column | Values |
|---|---|
| Functional | `Implemented` · `Partial` · `Planned` · `Deprecated` |
| Verification | `Verified` (automated evidence covers the critical behaviour) · `Verified (partial)` · `Needs Verification` |
| Architecture | `Target` (follows `architecture.md`) · `Needs Refactor` · `Not Evaluated` |

Status changes only with evidence (test, command output, recorded manual check). Work to change a status is a `BQ-*` item in `docs/work/`.

## Invariant index

Invariants are the rules that must hold at all times. Each one has a home domain.

| ID | Invariant | Home |
|---|---|---|
| INV-TEN-01 | A tenant never reads or changes another tenant's data. Tenant-owned models apply `TenantScope`; an empty tenant context returns no rows. | tenancy |
| INV-TEN-02 | Tenant context comes from `TenantMiddleware` (route slug, custom domain, or the membership of the signed-in user), never from client input. | tenancy |
| INV-TEN-03 | A business's own domain serves its storefront only; sign-in, owner and admin pages answer 404 there. | tenancy |
| INV-TEN-04 | On an own domain the business comes only from the host; a storefront slug there answers 404. | tenancy |
| INV-SCH-01 | A schedule is bookable only if it is `tersedia`, in the future, not on a blocked date, its service is active, it has room for the participants, and no shared unit or needed staff member is busy at that time. | schedule |
| INV-SCH-02 | Deleting a slot never erases payment, refund or refund-request history. | schedule |
| INV-SCH-03 | A service has at most one slot per date and start time; the database refuses a second. | schedule |
| INV-BOOK-01 | Booking status is one of `pending`, `paid`, `cancelled`, `completed`, `no_show`. | booking |
| INV-BOOK-02 | Booking status changes only through `BookingState::canTransition`: pending→paid/cancelled/completed, paid→completed/cancelled/no_show; `cancelled`, `completed` and `no_show` are terminal. | booking |
| INV-BOOK-03 | A booking occupies its schedule when `paid`, `completed`, `no_show`, or `pending` while its payment is within its deadline (`payments.expired_at`) plus the settlement margin (ADR-0009). Defined only in `BookingRules`. | booking |
| INV-BOOK-04 | The participants of occupying bookings never exceed the service capacity, and a unit or staff member is never booked twice at overlapping times: tenant lock plus the unique seat index on `booking_seats`. | booking |
| INV-BOOK-05 | Stale pending bookings are evicted inside the booking transaction before a new booking claims the slot. | booking |
| INV-BOOK-06 | A multi-slot booking is contiguous, all-or-nothing, and shares one payment. | booking |
| INV-BOOK-07 | A booking is not completed or marked no-show while a refund or cancellation request of its payment is undecided. | booking |
| INV-BOOK-08 | A run of hours of one payment takes one outcome: `completed` and `no_show` also apply to its other eligible sessions. | booking |
| INV-PAY-01 | Payment state is separate from booking state. | payment |
| INV-PAY-02 | Payment status is `pending`, `sukses` or `gagal`; `sukses` and `gagal` are terminal; expiry sets `gagal`. | payment |
| INV-PAY-03 | Repeated provider events produce no duplicate state change, refund, notification or booking side effect. | payment |
| INV-PAY-04 | Payment success comes only from trusted provider evidence (verified webhook or server-side status query). | payment |
| INV-PAY-05 | An existing payment always resolves its own provider (`PaymentGatewayManager::forPayment`). | payment |
| INV-PAY-06 | Refunds have their own lifecycle; at most one refund per payment. | payment |
| INV-TOK-01 | A customer access grant authorizes only its exact booking/payment group and only its profile's operations (ADR-0006). | customer-access |
| INV-SUB-01 | Feature access and limits are decided by `EntitlementRules`. | subscription |
