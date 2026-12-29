# Booking

The central domain: creating, changing and ending reservations, including multi-slot and walk-in bookings.

## Entry points

| Flow | Route → code |
|---|---|
| Storefront booking (3 selection steps: Layanan → Jadwal → Data & Pembayaran; followed by payment/invoice) | `customer.booking[.slug].*` → `Customer/BookingController` (session key `booking`) |
| Combined schedule page / AJAX / selection | GET `booking/schedule`, GET `booking/schedule/slots`, POST `booking/select-schedule` in both slug and custom-domain no-store groups; AJAX is throttled to 60/minute |
| Legacy navigation | GET `booking/date` and `booking/time` redirect to schedule and preserve flash feedback; legacy POST `select-date`/`select-time` remain supported |
| Create booking | `process-checkout` → `Actions/Booking/CreateBooking` |
| Owner list / status / walk-in / reschedule / bulk completion | `owner.bookings`, `owner.bookings.status`, `owner.bookings.walkin`, `owner.bookings.reschedule`, `owner.bookings.complete-many` (ability `bookings.complete`, every role) → `Owner/OwnerBookingController` |
| Customer cancel / reschedule | `booking.manage.cancel`, `booking.manage.reschedule.*` → `Customer/BookingManageController` (see `customer-access.md`) |

## Operations

| Action | Does |
|---|---|
| `GetScheduleSelection` | Builds 31 Indonesian date entries and morning/afternoon/evening slots through `GetAvailableSchedules`; shared by page and AJAX. AJAX service comes only from the tenant-scoped session; closed dates expose no slots, only the reason written by the owner. |
| `ValidateBookingDate` | Shared POST date-window, monthly-quota, owner-closed and availability checks before session mutation. The controller's shared `storeSelectedTime` path validates both new and legacy slot submissions; legacy POST time ignores request-supplied dates. |
| `CreateBooking` | One transaction: lock subscription/tenant row and check monthly quota (`EntitlementRules::canCreateBooking`), lock schedules, evict stale pending, validate tenant/service/date/status/past/occupancy, check contiguity, quote through `BookingPricing::quote` (ADR-0019 decision 1) inside the lock and store it as `payments.price_breakdown`, create one payment + N bookings (`pending`, or `paid` when free). After commit: initialize the gateway payment; on failure mark payment `gagal` and bookings `cancelled`. |
| `CreateWalkInBooking` | Owner booking of one slot or several contiguous slots with one payment (`schedule_ids`): lock tenant and subscription, check the booking quota for the selected slot's month, then lock the slot, evict stale pending and check capacity and unit conflicts before recording a `paid` booking and a successful manual payment. An exhausted quota returns a field error (`quota`) for JSON and form requests before any booking or payment is written. |
| `MarkBookingNoShow` | Under the tenant lock: a `paid` booking becomes `no_show` together with the `paid` sessions of its run (INV-BOOK-08), once the last of them has ended (`BookingRules::sessionHasEnded`); payment, balance and refunds stay untouched (ADR-0018). Every role may do it. |
| `CompleteBookings` | Bulk and automatic completion (FR-BOOKING-024/025, BQ-162): only `paid` bookings whose session has ended (`BookingRules::sessionHasEnded`), without an open refund request or a pending cancellation request; each goes through `UpdateBookingStatus` without the per-booking owner mail and returns `{completed, skipped}`. Selected rows take the ended sessions of their run along (INV-BOOK-08), each counted once; "all ended" and the scheduler judge every session by its own end. The hourly `bookings:complete-ended` command runs it per tenant context for tenants with `auto_complete_bookings` (default on), 6 hours after the session ended (`AUTO_COMPLETE_AFTER_HOURS`); log actor `system`. |
| `UpdateBookingStatus` | Owner status change through `BookingState::canTransition`; completion also requires `BookingRules::sessionHasStarted`, the same check used on Beranda and in the booking panel. Completion takes the started sessions of the run along (INV-BOOK-08) and sends one owner notification; repeating a status changes and sends nothing. `cancelled` delegates to `CancelBooking`, `no_show` to `MarkBookingNoShow`. |
| `CancelBooking` | The business cancels the whole payment group: a booking paid online gets one full refund (D-001). A customer cannot cancel a paid booking directly; the management page submits a refund request (`BookingRules::canRequestRefund`), and an accepted request cancels the group with the decided amount. |
| `RescheduleBooking` | Moves a whole payment group from one chosen start slot (BQ-194). `SlotRun` finds the adjacent slots with the same total duration; every booking moves or none does. The paid amount stays; `price_breakdown.moved_slots` maps the new slots to the frozen session amounts. |
| `PlanRecurringBooking`, `CreateRecurringBooking` | Weekly booking of 2–12 meetings, recorded by the business only (BQ-194). The plan marks each date ready, to be opened or in conflict. Each meeting has its own `WLK-` payment, pending until a week after the meeting (`payUntil`), and shares `bookings.series_id`. The customer's maximum days ahead does not apply. |
| `Actions/Staff/ClaimStaff` | Runs after `ClaimSlots` in the same transaction: gives every slot of one checkout to one free staff member of `StaffRoster` (the chosen person, or the free one with the fewest bookings that day) and closes that person's expired holds at the same time on other slots. |
| `EvictStalePendingBookings` | Inside the caller's transaction: request the stale pending booking's payment expiry from `PaymentLifecycle` and cancel the booking. |
| `LimitVisitorSessions` | Storefront checkout only: counts the sessions of successful checkouts per business and internet address for an hour (FR-BOOKING-026). |

Unexpected checkout/reschedule failures return generic Indonesian messages to customers and owners. Provider initialization failures (Exception or Error) still transition through PaymentLifecycle and release the pending bookings. Explicit slot-refusal messages remain actionable. Related diagnostics log operation identifiers and exception type/location, without raw exception messages, objects or provider response bodies (BQ-005).

## Rules (authoritative)

`App\Domain\Booking\BookingState` (states, transitions, labels) · `App\Domain\Booking\BookingRules` (pending hold from the payment deadline, occupancy condition, room for participants against the service capacity, unit conflicts, contiguity, refund-request and reschedule policy, no-show time condition) · `App\Domain\Booking\StaffRoster` (who can serve a slot: does the service, active, inside the plan limit, at work, free) · `App\Domain\Booking\BookingSeats` (seat rows that follow each booking).

`App\Rules\PhoneNumber` is the one format of a saved WhatsApp or phone number (FR-BOOKING-004).

The `Booking` and `Payment` models save an Indonesian number as `08…` whatever the spelling typed; other countries stay as typed (BQ-211). Searches by phone number compare `PhoneNumber::searchKey`, and every typed search goes through `App\Support\LikePattern`, so `%` and `_` are ordinary characters. A booking of several slots shows, per slot, its share of what was paid (`BookingPricing::paidSlotAmount`): add-ons and the promo are spread over the slots and the shares add up to the payment.

`App\Domain\Booking\CheckoutLimits` owns the numbers and messages of FR-BOOKING-026. `ValidateCheckoutSlots` and `CreateBooking` check the sessions of one checkout; `CreateBooking` counts the unpaid orders of a phone number under the tenant lock, so parallel requests cannot pass it. The hourly limit is per internet address and therefore needs real client addresses (`operations.md` §8).

Every owner page (Booking, its panel, Beranda, Kalender, Pelanggan and the search) labels a pending booking through `GetBookingBadges` or the same two rules, `BookingRules::heldPendingIds` and `StatusBadge::forBooking`: "Menunggu bayar" only while the slot is held, otherwise "Waktu bayar habis", "Pembayaran gagal" or "Dibayar, belum terkonfirmasi". Reading changes no status. Tab counts ignore search and filters; the result has its own count (BQ-191). BQ-214: `GetBookingBadges` also marks a confirmed session that is over as "Belum ditutup". `App\Domain\Booking\LapsedBooking` names the pending bookings that no longer hold their slot and were never paid; Beranda, Kalender and the tab Dibatalkan use it and never repeat the rule. Cancelling a booking that is already cancelled changes nothing, sends no mail and says so; cancelling one with a pending request of a Kasir closes that request too.

## Data

`tenants.auto_completion_started_at` bounds automatic completion under D-027. Existing enabled tenants start at migration time; new tenants start at creation; enabling the setting again records a new boundary. `CompleteBookings::completeEnded` processes at most 200 candidate IDs per batch, while `endedCount` counts in SQL through the shared `BookingTimeRange` end expression. Manual "all ended" processes at most 500 candidates per submission and tells the user to review the remaining list when the limit is reached. The scheduler reports tenant failures and continues (BQ-163).

`BookingLog` writes `created_at` from the application clock and has no `updated_at`. Existing timestamps retain their stored representation because their source time zone is unknown.

`bookings`: `idtenant`, `idlayanan`, `idschedule`, `namapelanggan`, `nomorhp`, `email`, `tanggalbooking`, `jam`, `status`, `idpayment`, `idcustomer` (kept by `CustomerDirectory`, ADR-0026), `catatan`, `booking_code` (unique), `cancellation_token`, `reschedule_token`, `rescheduled_from_*`, `peserta` (participants, default 1), `idstaff` (nullable) with virtual `active_idstaff` and a unique index on (`active_idstaff`, `idschedule`). `booking_seats`: one row per participant (`idbooking`, `idschedule`, `seat_no` below the service capacity, `status` copied from the booking) with virtual `active_idschedule` (pending/paid/completed/no_show) and the unique seat index (`active_idschedule`, `seat_no`) that replaced `unique_active_booking_slot` (BQ-151). `services.kapasitas` is the capacity per slot (default 1); `services.booking_mode` says how it is sold (`BookingMode`, see `catalog.md`). `units` and `service_unit` link services to shared units (BQ-152). `booking_logs` keeps an event trail.

The lists of a business read `bookings` through `(idtenant, status, tanggalbooking, jam)`, `(idtenant, tanggalbooking, jam)` and `(idtenant, created_at)`. `ListOwnerBookings::actionIds` collects the ids behind "Perlu tindakan" as one union, because an `OR EXISTS` checked every booking of the business on every owner page (BQ-199).

## Invariants

- **INV-BOOK-01** — status ∈ `pending`, `paid`, `cancelled`, `completed`, `no_show`.
- **INV-BOOK-02** — transitions only via `BookingState::canTransition`: pending→paid / cancelled / completed; paid→completed / cancelled / no_show (after the session ends). `no_show` is terminal. `pending→completed` is used when the owner completes an unpaid online booking (e.g. paid on site); the online payment stays `pending` until it expires (BQ-014).
- **INV-BOOK-03** — occupying = `paid`, `completed`, `no_show`, or `pending` while its payment is `pending` and `now < payments.expired_at + settlement margin` (ADR-0009). The rule lives only in `BookingRules::applyOccupiesSlotCondition`.
- **INV-BOOK-04** — the participants of occupying bookings of a schedule never exceed the service capacity, and two occupying bookings that use the same active unit never overlap in time (tenant lock + seat index on `booking_seats`).
- **INV-BOOK-04 (staff)** — a staff member never has two occupying bookings that overlap in time, in any service (tenant lock; the unique index on `active_idstaff` and `idschedule` guards one slot). A booking without a staff member, made before the business had staff, counts too: `StaffRoster` keeps a person closed for new bookings while that booking cannot be served by someone else (BQ-190).
- **INV-BOOK-05** — stale pending is evicted inside the booking transaction.
- **INV-BOOK-06** — multi-slot is contiguous, all-or-nothing, one payment; it is cancelled or rescheduled as a whole, never partially.
- **INV-BOOK-07** — a booking is not completed or marked no-show (single, bulk or automatic) while a refund request is open or a cancellation request is pending for it or for any booking of its payment (`BookingRules::hasUndecidedRequest`, checked under the tenant lock).
- **INV-BOOK-08** — an outcome applies to a run of hours, not to one hour of it (BQ-171 T5-16). A run is the bookings of one payment with the same service, staff member, participants and date on adjacent slots, the definition that also decides whether a group can move (BQ-194). Marking one session `completed` or `no_show` marks the other `paid` sessions of its run in the same transaction (`BookingRules::outcomeFollowers`), each with its own history entry and integration event. A session in another state, on another date or after a gap keeps its status and never blocks the action. An hour that has not started is not completed along; it can be completed once it starts. `no_show` waits until the whole run has ended, because the customer may still come for a later hour.

## Bookable staff (BQ-181 part 5, D-032 points 5, 9, 13 and 15)

- A service without linked staff needs nobody and behaves as before. A service with linked staff is bookable only while one of them can serve the slot, so capacity stays the ceiling and staff can only lower it: three people working at once need capacity 3.
- A customer chooses a person only on a plan with `choose-staff` (`GetStaffChoices`); otherwise, and for "Siapa saja", the server assigns one. `CreateBooking` checks the choice again under the lock, and the checkout fingerprint contains it.
- The plan limit is read, never written: `StaffRoster::bookable` takes the first active staff in `position` order up to `EntitlementRules::bookableStaff`. Subscribers of retired plans keep everyone.
- A reschedule keeps the staff member, also when that person is no longer offered to new customers, or is refused (`STAFF_BUSY`).
- A staff member with bookings can only be deactivated.
- Evidence: `Booking/BookableStaffTest`, `Customer/ChooseStaffTest`, `Owner/StaffPageTest`.

## Evidence

`tests/Unit/Domain/BookingRulesTest.php`, `BookingStateTest.php`, `tests/Feature/Booking/CoreFlowIntegrationTest.php`, `Customer/BookingFlowTest.php`, `Customer/ProductionLogicSpecificationTest.php`, `Owner/BookingManagementTest.php`. Locks are proven on MySQL and MariaDB by `CreateBookingLockingTest`; SQLite ignores `lockForUpdate`.

`tests/Feature/Customer/SafeOperationErrorsTest.php` verifies generic checkout/session and reschedule/JSON errors, Exception/Error cleanup, preserved slot-refusal messages and redacted diagnostics with fake providers.

BQ-171: `Owner/RunOutcomeTest` covers completion and no-show of a run, other dates and gaps, siblings that cannot follow, tenant isolation, one notification, repeats and the counts of bulk completion.

BQ-162: `Owner/BookingCompletionTest` covers bulk completion with skipped refund and cancellation requests, the scheduler with the 6-hour cutoff and tenant switch, tenant isolation and the role mapping.

BQ-084: `ThreeStepBookingFlowTest` covers the combined flow, AJAX validation/isolation, date refusals without session mutation, session-date authority, old GET redirects, unsafe characters and pinned Alpine. `BookingFlowHardeningTest` retains BQ-083 fingerprints, stale-CSRF feedback, pending banners and payment guards. Legacy date/time views and JS are removed after reference checks; routes keep their names for compatibility. Client JS lives in `resources/js/customer/schedule.js`, rejects gaps inline and ignores stale/aborted AJAX responses.

## Status

Functional: Implemented · Verification: Verified (whole suite on SQLite, MySQL 8 and MariaDB 11.4 in CI; lock tests in `CreateBookingLockingTest`) · Architecture: Needs Refactor

## Known gaps

None open.

Implemented decisions: [ADR-0005](../adr/ADR-0005-slot-bookability-module.md) (slot claims, BQ-012) and [ADR-0009](../adr/ADR-0009-pending-payment-lifetime.md) (pending hold derived from the payment deadline, BQ-071). BQ-029 uses a typed checkout draft and separates catalog, schedule, checkout and payment routes. The session adapter retains the legacy shape, and placement retains the BQ-083 quote fingerprint and transactional slot claim.

BQ-114 (Tech Lead decision 2026-11-04): an existing booking keeps the range of the slots it booked. `Domain/Booking/BookingTimeRange` owns the rule: first slot start to last slot end; a stored end whose length is 4 minutes over a multiple of 5 is inclusive and ends one minute later (14:00–14:59 → 15:00); a booking without a slot shows its start only. `Actions/Booking/GetBookingTimeRanges` prepares `timeRange` and `sessionRanges` for the customer manage, invoice, payment and group pages and the group invoice mail, including the Google Calendar and share text. Contiguity (`BookingRules::validateContiguousSlots`, INV-BOOK-06) requires each slot to start at the previous slot's end instead of comparing with the service's current duration. Evidence: `Unit/Domain/BookingTimeRangeTest`, `Customer/BookingTimeRangeAfterDurationChangeTest`.

Storefront date selection and booking creation read the plan that counts now through `EntitlementRules`, independent of scheduler status cleanup; an ended plan counts as Basic with its monthly quota (FR-PUBLIC-008); existing payment outcomes and access grants are unaffected.

BQ-121: `GetInvoiceAmounts` projects customer invoice and share totals from `payments.jumlah`. Legacy groups show no invented per-session amounts and explicitly identify the whole-transaction total. Catalog and schedule overrides are not historical charge evidence. HTTP regressions: `BookingManageTest`.

BQ-113: owner reschedule forwards an optional expected date to `ClaimSlots` under the existing tenant-first transaction; direct callers omitting it retain compatibility. Owner/customer slot loaders ignore stale success/error/finally responses, and owner modal closure invalidates pending requests. `BookingManagementTest` covers matching and mismatched dates; Edge harness exercised reversed responses and reopening.

BQ-088: storefront checkout POSTs use the framework session lock (120 seconds, released in finally after session persistence). The session stores only its own pending payment ID and quote fingerprint. Matching retries resume that payment through a newly issued Checkout grant; different selections proceed normally. `BookingFlowHardeningTest` covers replay/no duplicate rows, different selection, held lock and exception release. No credential is cached in the session.

BQ-146: a Kasir can record one pending cancellation request per payment group, with a reason. A Pemilik or Manajer may reject it without changing the booking or approve it under the tenant lock. Approval closes a pending payment through PaymentLifecycle. A settled online payment produces one full business-cancellation refund. Booking history snapshots the authenticated member ID and role for team actions.

BQ-087 (ADR-0023): owner status changes wait for the existing online hold. Owner settlement is limited to unlinked payments, and cancellation after the hold expires the payment in the same transaction. A verified provider success after a historical cash settlement records one double-payment refund and alerts the owner.

BQ-138 backend: the management cancellation endpoint submits a request without changing booking state. Owner acceptance or a business cancellation requires a valid transition for the group, then cancels and records the appropriate refund in one tenant-locked transaction.

BQ-144 backend: storefront reads and tenant-locked new booking claims use the same booking policy. Lead time and horizon are measured in WIB. The buffer applies between different slots of the same service, never between participants of one slot (FR-BOOKING-021); adjacent slots in one checkout are still one booking group for this rule. A tenant without explicit limits retains the existing checkout behaviour and 30-day browsing window. A customer reschedule follows the horizon and the buffer (ignoring its own booking) in the slot list and in the claim; the lead time applies to new bookings only, and an owner reschedule is not limited by the window.

Bundle C (ADR-0019): the checkout quote endpoint reads the tenant-scoped draft, validates the requested promo and linked add-ons, and signs the quote. Placement reprices and checks the signature under the tenant lock. Walk-ins use the same add-on pricing without a promo. BQ-140 compares the new slot quote against the frozen slot subtotal (legacy single-slot payment total when no breakdown exists). The slot API omits more expensive customer choices and returns the contact hint. Customer writes re-check under lock. Owner quotes and history expose the difference without changing the payment.
