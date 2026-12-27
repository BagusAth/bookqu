# Platform admin

Platform-level oversight for BookQu staff. Separate from owner permissions (FR-ADMIN-004).

## Entry points

| Route | Code |
|---|---|
| `admin.dashboard` (`auth`, `role:admin`) | `Admin/AdminDashboardController::index` — global counts (tenants, owners, subscriptions by status), subscription revenue, latest tenants, waiting payouts and refunds, early access sign-ups |
| `admin.payouts*` | `Admin/AdminPayoutController`: approve, record the transfer with proof, mark failed, or reject with a reason (`balance-payout.md`) |
| `admin.refunds*` | `Admin/AdminRefundController`: list with masked accounts, transfer details of a pending refund, reference, failure reason and retry (`payment.md`) |
| `admin.trial-codes*` | `Admin/AdminTrialCodeController`: create and disable promo codes for a Premium trial (`subscription.md`) |
| `admin.security*` | `Admin/AdminSecurityController`, `AdminTwoFactorController`: optional two-step verification and recovery codes (`auth.md`) |
| `admin.early-access` (`auth`, `role:admin`) | `Admin/AdminEarlyAccessController::index` — early access sign-ups, newest first, search by name, business or email (BQ-175, FR-ADMIN-006); and visits to BookQu's own public pages over the last 30 days (`Actions/Admin/GetPublicVisitSummary`) |
| `admin.early-access.closing`, `admin.early-access.invited` | The closing time of sign-ups, and marking a sign-up as invited (`public-site.md`, `subscription.md`) |

The controller reads across tenants with `withoutGlobalScopes()` (7 calls); this is intended for an admin-only route.

## Data

- `public_page_counts`: one total per `day` (Asia/Jakarta), `event` (`App\Domain\PublicSite\PublicEvent`) and `source` (`VisitSource`), written only by `Actions/PublicSite/CountPublicEvent` through `public.count` (`POST /hitung`). It holds totals only: no IP address, browser, cookie, user, URL or free text, and nothing like that may be added.

## Evidence

`tests/Feature/Admin/AdminDashboardTest.php`, `AdminEarlyAccessTest.php`, `tests/Feature/PublicSite/PublicVisitCountTest.php`.

## Status

Functional: Implemented · Verification: Verified · Architecture: Target

## Known gaps

| Gap | Item |
|---|---|
| Admin work beyond payouts, refunds, trial codes and early access (for example suspending a business) is not decided; postponed on 2026-12-28 | D-003 |
