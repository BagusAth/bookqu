# Platform balance & payouts

Under the platform escrow model, customer payments are collected with BookQu's own gateway credentials; the tenant's share is meant to accumulate in a platform balance that the owner withdraws as payouts.

## Entry points

| Route | Code |
|---|---|
| `owner.payments` (Pembayaran page, BQ-141: tabs Ringkasan, Transaksi, Saldo & Pencairan, Rekening, Cara kerja); `owner.settings.balance` answers 301 to Saldo | `Owner/OwnerBalanceController` → `Actions/Payout/GetPaymentsPage`, `GetBalanceLedger` |
| `owner.payouts.proof` (own tenant only) | `OwnerBalanceController::proof` |
| `owner.payout-accounts.*` (CRUD saved payout accounts) | `Owner/OwnerPayoutAccountController` → `Actions/Owner/*TenantPayoutAccount` |
| `admin.payouts*` (`role:admin`) | `Admin/AdminPayoutController` → `Actions/Admin/ProcessOwnerPayout` |
| `owner.payouts.request` | `Owner/OwnerBalanceController::store` → `Actions/Payout/RequestOwnerPayout` |

`RequestOwnerPayout` locks the tenant row, verifies account standing and withdrawal limits via `Domain/Payout/PayoutEligibility` (email verification, complete business profile, platform payment mode, positive balance, `max_open`, saved accounts, and daily caps), holds (debits) the amount and creates an `owner_payouts` row with the chosen saved bank account snapshot in one transaction. `TenantBalanceLedger` credits a booking payment after fees on provider success and debits a refund of a credited payment (see Fees). `ProcessOwnerPayout` applies `Domain/Payout/PayoutState` transitions under the tenant lock; `rejected` and `failed` return the amount; owners get a database notification.

The minimum payout is decided by `Domain/Payout/PayoutMinimum`: `payouts.min_amount`, or the whole balance when less than that is left (D-041). The request rule, `RequestOwnerPayout` (under the lock) and the balance form use it. Adding, editing and deleting a payout account share the middleware `LimitPayoutAccountChanges` behind `throttle:current-password`: three successful changes and three wrong passwords per 10 minutes per user, other form mistakes not counted, requests of one user one at a time, and a message on the accounts tab instead of a 429 page (BQ-191); switching the primary account has its own `throttle:20,10,payout-account-default` (BQ-127).

## Fees

ADR-0025 decisions 6 and 7, D-032 points 8 and 18 (BQ-181). The customer always pays the service price.

- **Credit.** `PaymentRules::bookingFees` takes the provider fee (0.7%, rounded up to whole rupiah) and the platform fee of the plan at that moment (`EntitlementRules::platformFee`: Rp1.000 on Basic, once per payment). `creditPaidBooking` writes `balance_credited_at`, `provider_fee`, `platform_fee` and `net_amount` in one update that only matches a payment not credited yet, and only then adds `net_amount` to the balance, inside the lifecycle's tenant-locked transaction. Repeated webhooks, status queries and late events therefore change nothing.
- **Very small payments.** The provider fee is taken first, then as much of the platform fee as is left; the net amount is never negative.
- **No fee:** free bookings, walk-ins and payments marked "Lunas". Payments credited before BQ-181 keep fee 0 and a null `net_amount`, which means the full amount; nothing is recalculated.
- **Refund.** `debitRefund` takes the full refunded amount from the balance and writes `refunds.fees_returned` in the same guarded way. The value is 0 for `business_cancel` and `customer_request`, and both fees for `late_success` and `double-payment`. Refunds of these two causes belong to money that was never credited, so today they move no balance at all; the rule covers a credited payment as well. A failed or reopened transfer does not touch the balance.
- **What the owner reads.** Net: the balance, the ledger and "Masuk saldo". Gross, what customers paid: "Dibayar pelanggan" on Pembayaran, "Dibayar" on the booking panel and lists, the revenue of Beranda and "Pendapatan kotor" of Laporan. "Pendapatan bersih" of Laporan is after fees and refunds (D-040). `Support/PaymentFeeLines` prepares the breakdown for Pembayaran and, for the Pemilik only, the booking panel.

## Data

`tenants.saldo_platform`; `tenant_payout_accounts`: `idtenant`, `bank_kode`, `bank_nama`, `nomor_rekening`, `nama_pemilik_rekening`, `is_default`, `changed_at` (at most `payouts.max_accounts` live accounts per tenant, default 3, BQ-123; the unique `idtenant`+`bank_kode`+`nomor_rekening` index includes soft-deleted rows, so re-adding a deleted account restores its row and a live duplicate is refused, BQ-127); `payments.balance_credited_at`; `owner_payouts`: `idtenant`, `request_key` (UUID), `payout_account_id`, `bank_kode`, amount, snapshot bank account, `status` (`pending`, `approved`, `success`, `failed`, `rejected`), `approved_at`, `approved_by` (foreign key to `users.id`, `nullOnDelete`, BQ-127), `processed_at`, `processed_by` (nullable foreign key to `users.id` with `nullOnDelete`, BQ-170), `rejection_reason`, `transfer_reference`, `proof_path` (private `local` disk). `DeleteOwnerAccount` refuses account deletion when `saldo_platform != 0`, when in-flight payouts (`pending`, `approved`) exist (BQ-122), or while a refund request is open or a refund is not `processed`. It checks inside the transaction, on the locked tenant row.

BQ-141: the balance ledger has no table. `GetBalanceLedger` reads the records whose writes change `saldo_platform`:

- credited booking payments (`balance_credited_at`), as money in after fees;
- refunds of credited payments, minus the fees BookQu returned, as money out;
- payout holds at request, as money out;
- rejected or failed payouts at processing, as money back in.

Its total therefore equals the balance (AC-PAY-02). Booking codes are looked up only for the page being shown, never inside the union: joining them there made the page unusable from about 3,000 payments (BQ-197). A balance written directly, as the local `DatabaseSeeder` does, shows up as a difference. The page is Pemilik only through `payouts.manage` (AC-PAY-01) and stays open when the subscription has ended (D-002). The owner gateway form is removed (D-016, AC-PAY-05). Evidence: `Owner/PaymentsPageTest`.

## Evidence

`tests/Feature/Payment/BookingFeesTest.php`, `tests/Feature/Payout/OwnerPayoutFlowTest.php`, `tests/Feature/Payout/TenantPayoutAccountTest.php`, `tests/Feature/Payout/PayoutEligibilityTest.php`, `tests/Feature/Payout/PayoutDialogAndNotificationTest.php`, `tests/Feature/Actions/OwnerApplicationActionsTest.php`, `tests/Feature/Owner/SettingsTest.php`, `tests/Feature/Owner/DeleteAccountWithOpenFundsTest.php`.

## Status

Functional: Implemented (BQ-015, BQ-103, BQ-122, BQ-123, BQ-124, BQ-125) · Verification: Verified (`OwnerPayoutFlowTest`, `TenantPayoutAccountTest`, `PayoutEligibilityTest`, `PayoutDialogAndNotificationTest`) · Architecture: Target

## Known gaps

| Gap | Item |
|---|---|
| Transfers are manual (no disbursement API); the admin records the reference and proof | — (v1 decision) |
| A refund can drive the balance below zero when the owner has already withdrawn, and always by the fees that stay with the owner when nothing else is in the balance; the next bookings of the business cover it, no payout is possible meanwhile, and BookQu carries what is left when the business stops (D-040) | — (decided) |

BQ-138: an accepted partial refund debits the recorded refund amount. Admin failure and retry change transfer status and leave the existing debit in place.
