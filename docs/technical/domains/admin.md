# Platform admin

Platform-level oversight for BookQu staff. Separate from owner permissions (FR-ADMIN-004).

## Entry points

| Route | Code |
|---|---|
| `admin.dashboard` (`auth`, `role:admin`) | `Admin/AdminDashboardController::index` — global counts (tenants, owners, subscriptions by status), subscription revenue, latest tenants, waiting payouts and refunds, early access sign-ups |
| `admin.early-access` (`auth`, `role:admin`) | `Admin/AdminEarlyAccessController::index` — early access sign-ups, newest first, search by name, business or email (BQ-175, FR-ADMIN-006); and visits to BookQu's own public pages over the last 30 days (`Actions/Admin/GetPublicVisitSummary`) |

The controller reads across tenants with `withoutGlobalScopes()` (7 calls); this is intended for an admin-only route.

## Data

- `public_page_counts`: one total per `day` (Asia/Jakarta), `event` (`App\Domain\PublicSite\PublicEvent`) and `source` (`VisitSource`), written only by `Actions/PublicSite/CountPublicEvent` through `public.count` (`POST /hitung`). It holds totals only: no IP address, browser, cookie, user, URL or free text, and nothing like that may be added.

## Evidence

`tests/Feature/Admin/AdminDashboardTest.php`, `AdminEarlyAccessTest.php`, `tests/Feature/PublicSite/PublicVisitCountTest.php`.

## Status

Functional: Partial (read-only dashboard; no tenant management, payout approval or refund processing screens) · Verification: Verified (partial) · Architecture: Not Evaluated

## Known gaps

| Gap | Item |
|---|---|
| Admin scope is not defined in requirements beyond FR-ADMIN-001…004 | D-003 |

BQ-138: admin refunds list, masked accounts, pending transfer details, recorded transfer references, failure reasons and retry are available under the admin role.
