---
paths:
  - tests/**
---

# Tests

Context: `docs/operations/workflow.md` §7.

## What to cover
Behaviour changes need tests for the happy path, validation, authorization, tenant isolation and state transitions; booking and payment changes also cover stale pending, concurrency, cross-booking access, duplicate webhooks and driver switching.

## Names describe behaviour
`test_customer_cannot_cancel_with_reschedule_token`, not `test_cancel`.

## Failing tests are evidence
Do not weaken an assertion to make a test pass; decide first whether code, requirement or test is wrong.

## Factories and fakes
Use model factories and their states; fake external services (`Http::fake`, `Mail::fake`, mocked gateway drivers). Never call real payment providers.

## Architecture rules
`tests/Guardrails/ArchitectureRulesTest.php` enforces ADR-0012. Never add or raise an entry in `tests/Guardrails/architecture-allowlist.php` to make it pass; fix the code. When you remove a violation, lower or delete its entry in the same change.

## Know the database
`php artisan test` runs on in-memory SQLite, where `lockForUpdate` does nothing. CI also runs the whole suite on MySQL 8 and on MariaDB 11.4, the production engine (`vendor/bin/phpunit -c phpunit.mysql.xml`, database `bookqu_testing`). Write SQL both engines accept: MariaDB's `ONLY_FULL_GROUP_BY` rejects selecting an expression that is only repeated in `GROUP BY`, so compute it in a derived table and group by that column (example: `Owner/OwnerCustomerController::index`). A test that needs real locks or a second connection gets `#[Group('mysql')]` (excluded on SQLite), uses `DatabaseTruncation` instead of `RefreshDatabase` so other connections see its rows, and cleans up after itself (example: `tests/Feature/Actions/Booking/CreateBookingLockingTest.php`). Prove a lock by asserting which query waited, not only that something timed out. Do not claim concurrency is verified from SQLite results. Keep `phpunit.mysql.xml` in step with `phpunit.xml`.
