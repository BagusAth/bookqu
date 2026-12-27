# Architecture

How BookQu must be structured. This document is **normative**: it describes the target rules. The current state of each domain, including where it deviates, is in `docs/technical/domains/`; work to close the gaps is in `docs/work/`. Significant decisions are explained in `docs/technical/adr/`.

## 1. Technology baseline

| Layer | Choice |
|---|---|
| Runtime | PHP 8.3+ (`composer.json`); CI runs 8.3, local Laragon runs 8.5 — code must work on 8.3. Laravel 13 |
| Frontend | Blade, Alpine.js, Tailwind CSS v4, Vite |
| Database | MariaDB 11.4 in production, MySQL locally; the test suite runs on in-memory SQLite, MySQL 8 and MariaDB 11.4 |
| Session, cache, queue | Database drivers |
| Payments | SingaPay (default) and Midtrans behind one gateway interface (ADR-0001) |
| Hosting | HostData shared hosting, deployed by GitHub Actions on push to `main` (`docs/operations/operations.md`); target environments, gated deploy and release: ADR-0015 |
| Tests | PHPUnit 12 |

## 2. Principles

1. **Requirements drive architecture.** Structure serves accepted behaviour; it never adds product behaviour on its own.
2. **One responsibility per component.** A class that does unrelated things gets split.
3. **Every critical rule has exactly one home** (occupancy, availability, state transitions, payment handling, entitlement, token authorization).
4. **Tenant isolation is a boundary**, not a feature. Code that works but can leak across tenants is incomplete.
5. **Integrity over convenience.** Booking, availability, payment, refund and subscription changes are transactional.
6. **Infrastructure is replaceable.** Providers sit behind interfaces; business code never calls them directly.
7. **Abstractions need a reason.** A new folder, interface or service must name the responsibility it owns and the invariant it protects — no "architecture by folder".
8. **Evolve incrementally.** Understand → characterize → extract → test → replace → verify. No rewrites from scratch.

## 3. Layers and directories

```text
Presentation   app/Http/Controllers, app/Http/Requests, app/Http/Middleware, resources/views, routes/
      ↓
Application    app/Actions/<Area>/            one class per operation, owns the transaction
      ↓
Domain         app/Domain/<Area>/             pure business rules: states, transitions, calculations, policies
      ↓
Persistence    app/Models (+ Scopes), database/migrations
Infrastructure app/Infrastructure/<Area>, app/Contracts/<Area>   external providers behind interfaces
Support        app/Support, app/Traits                           cross-cutting helpers with a named responsibility
```

**Dependency rule:** dependencies point downward. Domain code does not use requests, sessions, views or providers. Controllers do not call infrastructure directly. Views never query.

| Component | Must | Must not |
|---|---|---|
| Controller | validate (Form Request), authorize, call one Action, build the response | hold business rules, multi-step workflows, provider calls, raw domain queries |
| Form Request | validate fields and formats, request-level authorization | decide business rules (occupied slot, quota) |
| Action | perform one meaningful operation; open the transaction; lock what it changes; call domain rules; trigger side effects after commit | be generic ("Manager", "Helper"); call external services inside the transaction |
| Domain rule | be the single source for a business rule; be unit-testable | depend on HTTP, views, providers |
| Model | relationships, casts, scopes, small helpers | contain workflows |
| Repository | exist only if it isolates real persistence complexity | be created per model by default |
| Route | declare method, URI, controller, middleware, name (`area.resource.action`) | contain logic in closures |
| Blade / Alpine | present data, manage UI state, prepare requests | query, mutate, authorize, compute prices or availability |

Validation is layered and every layer stays: client hints → Form Request → domain rule → database constraint.

## 4. Tenancy

- `TenantMiddleware` sets `TenantContext` from the route slug, the custom domain, or the authenticated owner. Nothing else sets it from request input.
- Tenant-owned models use `BelongsToTenant` (global `TenantScope`, fail-closed when the context is empty).
- Bypassing the scope (`withoutGlobalScope(s)`) requires a written reason, an explicit tenant/ownership filter, and a test when it guards data.
- Every new tenant-scoped feature answers: who owns the record, how the context is set, how authorization is checked, what happens with a foreign id, and which test proves isolation.
- Authorization follows [ADR-0010](adr/ADR-0010-authorization-and-tenant-scoping.md): owners through Laravel Policies (foreign ids resolve to 404), admins through the `admin` gate, customers through ADR-0006 grants; `TenantScope` stays as fail-closed defence in depth.
- Code without a request (jobs, webhooks, commands) runs inside a tenant-context runner for a trusted tenant, one tenant per transaction. Scope bypasses are allowed only in the four places ADR-0010 lists, each with an explicit filter, a `scope-bypass:` reason and a test.
- **Team accounts (ADR-0016):** a user reaches a tenant through an accepted, non-revoked `tenant_members` row with role `pemilik`, `manajer` or `kasir`; `TenantMiddleware` resolves the tenant from it on every request. Policies check tenant ownership **and** an ability from `App\Domain\Team\TenantPermission`, the only home of the role matrix (FR-TEAM-002). Every mutating Action records its actor.

## 5. Booking and availability

- The Slot bookability contract, transaction participation, tenant-first synchronization across relevant writers, closure policy and cache ownership are decided in [ADR-0005](adr/ADR-0005-slot-bookability-module.md); writes claim slots through `ClaimSlots` (BQ-012). Availability is not cached (BQ-075).
- **Occupancy** (`paid`, `completed`, `no_show`, or `pending` while its payment is within its deadline plus the settlement margin — ADR-0009) is defined only in `BookingRules`. **Availability** is decided only by `AvailabilityRules` / `GetAvailableSchedules`, which every entry point — storefront, owner booking, both reschedule flows, walk-in, calendar, reports — uses.
- The storefront journey has three steps (service → schedule → checkout). Its selection lives in the session; the checkout page carries a fingerprint of service, date, slots and prices, and a stale fingerprint returns the customer to checkout (BQ-083), so the quote shown equals the amount charged. The selection is a typed draft (`CheckoutDraft`, ADR-0008) that authorizes and reserves nothing.
- A booking write is one transaction: lock tenant first → lock and validate owned schedules → request stale-pending group expiry through Payment lifecycle → re-check availability → write → commit → side effects. A rejected operation rolls back its mutations. The unique seat index on `booking_seats` is the final guard.
- Cancellation and rescheduling are operations (`CancelBooking`, `RescheduleBooking`), never raw status updates; state changes go through `BookingState`.
- Multi-slot reservations are validated and persisted as one unit with one payment.
- **Capacity, units, no-show and price (ADR-0017, ADR-0018, ADR-0019):** capacity per service and participants per booking are guarded by `booking_seats` and its unique seat index; unit conflicts across services are checked by `BookingRules` inside the tenant-locked claim; `no_show` is a terminal state reached from `paid` after the session; one pricing rule (`BookingPricing`) produces quote and charge, and the booking group stores a frozen price breakdown. Promo quota and add-on stock are reserved at placement and committed or released by the Payment lifecycle.

## 6. Payments

- Business code depends on `PaymentGatewayInterface` through `PaymentGatewayManager`: `driver()` for new payments, `forPayment()` for existing ones (owner = `payments.provider`). Provider SDKs, configuration and webhooks stay in `app/Infrastructure/Payments/` and webhook controllers. One configuration source: `config/payment.php`.
- Only the Payment lifecycle module changes a payment's status (ADR-0004), under the tenant-first lock (ADR-0005), idempotently.
- Provider evidence enters through the Outcome intake (ADR-0007): adapters authenticate and translate webhooks and status queries into one neutral outcome; the intake checks payment, provider, exact amount, currency and tenant once, then hands over to the lifecycle. A status check always asks the provider; unreachable means `unknown`, never `gagal`.
- Each payment has one deadline (`expired_at`, ADR-0009); slot hold, sweep, links and countdowns derive from it. Reclaim asks the provider first, then expires through the lifecycle and requests gateway cancel after commit.
- Payment, booking and refund states are separate lifecycles. A success that arrives after `gagal` creates a refund owed and an owner alert (BR-PAY-001).
- Adding a provider means implementing the interface and registering it in the manager; no business code changes.
- **Refunds (ADR-0020):** a customer refund is a `refund_requests` row decided by the owner (100%, 50% or reject); accepting cancels the group and asks the Payment lifecycle for one refund of the decided amount; a business cancellation of a booking paid online always asks for a full refund. The admin records the transfer. Tenant gateways do not exist (D-016).
- **Fees (ADR-0025):** the provider fee and the platform fee of the plan are taken from the owner's balance once, when the payment is credited; the customer pays the service price only.

## 7. Customer access

Management without an account follows [ADR-0006](adr/ADR-0006-management-link-module.md): one module issues and resolves explicit access grants and builds permitted links. Management deliberately bundles the named customer operations for one reservation; Checkout, Invoice and operation-specific profiles remain narrower. Opaque random secrets are stored as hashes, exchanged into grant-backed sessions through a canonical first-party bootstrap, and never reconstructed by models or views. TenantMiddleware consumes the verified customer-access context on canonical private routes.

Public identifiers never authorize access (FR-MANAGE-008). Finite expiry, revocation generations, recorded-recipient renewal, delivery intent, subject/membership checks and the prelaunch legacy cutover are defined once in ADR-0006. Authorization is revalidated inside tenant-first write transactions; booking/payment eligibility remains with its existing owners. How it works today: `docs/technical/domains/customer-access.md`.

## 8. Subscription and gating

- Feature access and limits come only from `EntitlementRules`; routes use the `subscription:<feature>` middleware, which fails closed.
- Every module is released (ADR-0024). The registry `config/modules.php` with the `module:<name>` middleware is an emergency switch (ADR-0011): `hidden` → 404, `locked` → lock page only.
- Three gates in order (ADR-0021) — module (`module:<name>`), entitlement (`subscription:<feature>`), permission (`TenantPermission`) — all server-side and fail closed. Plan capabilities and their text come from `config/plans.php`; owner navigation is one definition filtered by the three gates.

## 9. Side effects, async work and the scheduler

- Mail, notifications and cache invalidation run after commit; their failure never undoes the main operation.
- Mail and notifications are queued (`ShouldQueue`, after commit) and jobs carry ids, never credentials (BQ-013).
- On shared hosting (ADR-0013): cron runs `schedule:run` and a short `queue:work --stop-when-empty --max-time=50` every minute; scheduled work runs in-process (`Schedule::call()`/`job()`), because `proc_open` is disabled. Jobs and sweeps are idempotent and process one tenant per transaction.
- **Owner integrations (ADR-0022):** domain events after commit queue one delivery job per connected integration (Google Calendar, signed webhooks); adapters live in `app/Infrastructure/Integrations/` behind `App\Contracts\Integrations\OwnerIntegration`; secrets use encrypted casts; webhook targets are checked against private addresses at save and delivery.
- Scheduled work finds records and delegates to Actions/domain rules; it never re-implements a rule.

## 10. Data, transactions and cache

- Every schema change is a new migration. Critical invariants also live in the database (FKs, unique indexes, NOT NULL).
- Transactions wrap multi-record changes and contain no external calls.
- Lists of a business read through indexes that start with `idtenant`. Filter dates with `App\Support\DateIs`, never `whereDate()`: a function on the column hides it from the index (BQ-199). Collect ids with a union instead of `OR EXISTS`.
- `App\Support\RequestMemo` may remember a lookup while one page is built (membership, plan, slot runway). Writes, commands and jobs always read again.
- Cache is derived state, never the source of truth for bookings, payments, authorization or tenant identity. Keys contain every isolating dimension (`tenant:{id}:service:{id}:…`); availability is never cached (ADR-0005); secrets are never cached.

## 11. Errors, logging and security

- Errors are classified (validation, authorization, not found, business rule, concurrency, provider, infrastructure, unexpected). Users see understandable messages, never internals.
- Log booking, payment, refund, webhook, subscription and security events with tenant/booking/payment context; never passwords, secrets, credentials or tokens.
- Third-party credentials stored in the database use encrypted casts. Login and public state-changing endpoints are rate limited.
- Uploads accept images only (`jpg, jpeg, png, webp, gif`, ≤10 MB), stored on the configured disk and tied to the tenant.

## 12. Testing

| Level | Purpose | Location |
|---|---|---|
| Domain rule tests | Prove each rule in isolation | `tests/Unit/Domain/` |
| Action / feature tests | Prove operations, authorization, isolation, HTTP flows | `tests/Feature/` |
| Module-interface tests | Main test surface of each deep module (ADR-0004…0009) | `tests/Feature/<Area>/` |
| Integrity tests on MySQL | CI runs the whole suite on MySQL 8 and on MariaDB 11.4, the production engine (`phpunit.mysql.xml`); tests that need real row locks carry `#[Group('mysql')]` and are skipped on SQLite | `tests/Feature/**` (group `mysql`) |
| Provider contract tests | Recorded payloads per real adapter; fake adapter elsewhere | `tests/Feature/Payment/SingaPay*Test.php` (SingaPay webhook and status query); other adapters remain a target |
| Architecture tests | Enforce ADR-0012 by scanning sources; known violations are counted per file in a shrinking allowlist | `tests/Guardrails/` |

Strategy: [ADR-0014](adr/ADR-0014-testing-strategy.md). Characterize poorly tested behaviour before refactoring it; replace duplicated tests, don't layer them.

## 13. Naming

Canonical English terms (`docs/product/glossary.md`) for all new code, tables and columns. Existing tables, columns, route URIs and views keep their legacy names; any schema rename is a post-launch item with an expand/contract plan ([ADR-0012](adr/ADR-0012-module-boundaries-and-naming.md)).

Each state has one writer (ADR-0012): `payments.status` and refunds — Payment lifecycle; slot claims — Slot bookability; customer grants — Management link; `bookings.status` — booking Actions via `BookingState`; `subscriptions.status` — subscription Actions via `SubscriptionState`.

## 14. Extending BookQu

| Adding… | Do |
|---|---|
| A capability in an existing domain | Requirement → Action in `app/Actions/<Area>` → rules in `app/Domain/<Area>` → thin controller → tests → domain file |
| A new domain/module | Product change → requirements → ADR if it adds a boundary → `app/Actions/<New>`, `app/Domain/<New>`, `app/Http/Controllers/Owner/<New>Controller` → `docs/technical/domains/<new>.md` → `.ai/rules` entry |
| A payment provider | Class implementing `PaymentGatewayInterface` in `app/Infrastructure/Payments/<Provider>/` + registration in `PaymentGatewayManager` + webhook controller + tests |
| A notification channel | New notification/mail class, queued, sent after commit |
| A feature that must stay switched off at first | Add its module to `config/modules.php` as `hidden` with the approval of `docs/product/product.md` §8, and release it with the same approval |

Scalability triggers (documented, not built yet): move from shared hosting to a VPS when a persistent queue worker or long-running processes are needed; Redis for cache/queue/session under load; object storage for uploads when running more than one server.

## 15. Anti-patterns

God controller · god service · generic utility dump · provider calls in business code · business logic in Blade or JavaScript · client-side "security" · the same rule implemented in several places · architecture by folder · editing a test to make it green · hiding a product change inside a refactor.

## 16. Refactoring priority

When several problems compete: tenant/security integrity → booking → payment → schedule/availability → controller decomposition → Blade decomposition → subscription entitlement → naming → routes → general cleanup. A live security or data-integrity issue always goes first.
