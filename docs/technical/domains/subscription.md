# Subscription & billing

Owns plans, the tenant's subscription state, trials and promo codes, feature entitlement, usage limits, and subscription checkout. Decisions: D-032, [ADR-0025](../adr/ADR-0025-freemium-plans-fees-and-downgrade.md).

## Entry points

| Kind | Where |
|---|---|
| Overview | `owner.subscription` → `Owner/OwnerSubscriptionController` → `Actions/Subscription/GetSubscriptionOverview` |
| Checkout | `owner.checkout*` → `Owner/OwnerCheckoutController` → `Actions/Payment/CreateSubscriptionPayment`; activation via `PaymentLifecycle` → `Lifecycle/SubscriptionConsequences` → `ActivateSubscription` |
| New account | Registration → `Actions/Subscription/StartAccountPlan`: Basic, or a Premium trial for an eligible early-access email |
| Existing account with early access | `owner.subscription.early-access` → `StartEarlyAccessTrial`, once, also for a Basic account that never had a trial (BQ-204) |
| Promo code | `owner.subscription.trial-code` → `RedeemTrialCode`; managed at `admin.trial-codes` |
| Feature gate | middleware `subscription:<feature>` (`CheckSubscription`) on routes; `Actions/Subscription/TenantHasFeature` inside other actions |
| Booking quota notice | `Actions/Subscription/NotifyBookingQuota`, after an online booking is confirmed |
| Daily sweep | `app:check-expired-subscriptions`: reminders at 7, 3 and 1 days, then ended periods |
| Former subscribers | `plans:announce-change` (by hand, once, supports `--dry-run`) and `plans:apply-change` (daily) → `MoveRetiredPlans` |

## Rules (authoritative)

| Class | Owns |
|---|---|
| `App\Domain\Subscription\EntitlementRules` | The plan that counts now (`planKey`), features, and every limit: services, staff, team per role, bookings, platform fee |
| `App\Domain\Subscription\PlanCapability` | Which plan has which feature, and labels, read from `config/plans.php` |
| `App\Domain\Subscription\PlanPricing` | The price a business pays, including the 12-month price of former Medium subscribers |
| `App\Domain\Subscription\SubscriptionState` | States, expiry, paid period, transitions |
| `App\Domain\Subscription\SubscriptionUsage` | Counting services and online bookings of the month |

## Data

- `plans`: name and price. Services, features, labels and limits of every plan are in `config/plans.php`; only the retired plans read their service and booking limits from the table.
- `subscriptions`: the latest row is the current one. **No row, or a period that ended, means Basic.** No plan row exists for a business on Basic that never paid.
- `trial_codes`: code, length, maximum uses, uses, expiry. `early_access_signups.invited_at`: start of the 14 days in which an invited person gets the trial.
- `tenants.premium_price`, `premium_price_until`: the promised price of a former Medium subscriber.
- `sent_notices`: one row per message already sent to a business (`App\Support\SentNotice`), for quota messages, subscription reminders (BQ-202) and session reminders to customers (BQ-207). `plan_changes`: one row per moved business.

## Invariants

- **INV-SUB-01**: feature access and limits are decided by `EntitlementRules`.
- Ending or buying a plan changes no other row. Content outside the plan is refused where it is used, and stays stored.
- A Premium trial is given once per account, by early access or by a code. The trial of a former plan does not count against early access (D-038).
- An active row ends on `langganan_berakhir`, else on `trial_berakhir` (`SubscriptionState::periodEnd`). A row with neither is logged by the daily sweep and decided by a person (BQ-204).
- A renewal is recorded once per payment under the tenant lock. The same plan, or the plan that replaces a retired one, extends the paid-through date; another plan starts at payment.

## How the parts behave

- **Quota.** Online bookings created in the current calendar month (WIB) that are paid, completed or no-show. While a customer books, held pending bookings count too. Walk-ins never count.
- **Team.** Each role has its own limit; the oldest accepted accounts are active, the others are paused on read and return with the plan. Retired plans share one total.
- **Bill.** The provider fee (`payment.provider_fee_percent`, rounded up) is added to a subscription bill. The invoice shows only the paid amount.
- **Early access** closes by date through `EarlyAccessWindow` (BQ-185).

## Evidence

`tests/Feature/Subscription/PlanPeriodTest.php` (end dates, early access for existing accounts), `FreemiumPlansTest.php` (quota, badge, paused accounts, trials, codes, former subscribers, fee), `SubscriptionActionTest`, `SubscriptionRulesAndMechanismsTest`, `ExpiredEntitlementTest`, `Owner/CheckoutMidtransTest`, `Owner/SubscriptionNotificationsAndHelpTest`, `tests/Unit/Domain/EntitlementRulesTest`, `PlanCapabilityTest`, `SubscriptionStateTest`.

## Status

Functional: Implemented · Verification: Verified (automated) · Architecture: Target.
