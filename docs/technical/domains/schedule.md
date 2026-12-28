# Schedule & availability

Owns bookable time slots, blocked dates, slot pricing, and the definition of "available".

## Entry points

| Route | Controller |
|---|---|
| `owner.schedule`, `owner.schedule.bulk-store`, `owner.schedule.slots.destroy`, `owner.schedule.default-pricing`, `owner.schedule.availability`, `owner.schedule.blocked-dates.delete` | `Owner/OwnerScheduleController` |
| Storefront date/time steps | `Customer/BookingController::showDateSelection`, `selectDate`, `showTimeSelection`, `selectTime` |
| Owner reschedule slots | `Owner/OwnerBookingController::getAvailableSlots` → `App\Actions\Booking\ListOwnerRescheduleSlots` |
| Customer reschedule slots | `Customer/BookingManageController::showReschedule`, `getTimeSlots` |

## Operations

`Actions/Schedule/BulkCreateSchedules` (`execute`, `preview`, `openDays`), `OpenAutomaticSlots`, `SaveOpeningHours`, `SavePriceRules`, `SimulateSlotPrices`, `ApplyBasePriceToOpenSlots`, `GetSlotRunway`, `PriceSlots`, `DeleteSchedule`, `UpdateScheduleAvailability`, `DeleteBlockedDate`, `GetAvailableSchedules` (`getDateAvailability`, `countAvailableSlotsOnDate`, `getTimeSlots`, `getSlotsForReschedule`, `getCustomerRescheduleSlots`).

Automatic slots (FR-SCHEDULE-015, BQ-162, BQ-191): `OpenAutomaticSlots` runs every night for every tenant (`slots:open-automatic`, 01:00) and right after `SaveOpeningHours` and after a service is created, switched on or reactivated with automatic opening (`afterSaving`, outside the transaction of the save; a failure is reported and left to the nightly run). Every plan includes it, also Basic after a paid plan ends. For each active service with `services.auto_open_slots` it calls `BulkCreateSchedules::openDays` once: one tenant lock, one read of the existing slots and batched inserts for all days, with the service duration as interval, from tomorrow up to min(30, `slot_open_days_ahead`, the maximum days ahead). Closed dates are compared by day, existing slots are kept, and closed slots are not reopened.

`SimulateSlotPrices` answers `status` (`open`, `closed`, `closed_date`, `no_hours`), `message` and `hours` (FR-SCHEDULE-012); a closed weekday lists only open slots that really exist.

## Rules (authoritative)

| Class | Owns |
|---|---|
| `App\Domain\Schedule\AvailabilityRules` | Slot status `AVAILABLE` / `BOOKED` / `BLOCKED` / `UNAVAILABLE`; blocked dates; past slots |
| `App\Domain\Schedule\ScheduleConflictRules` | Overlap detection, deletability |
| `App\Domain\Schedule\SlotPricing` (with `PriceRules`) | A slot's price: override, else special-date price, else base with the weekend rule; plus matching peak-hour extras; whole rupiah (FR-SCHEDULE-012) |
| `SlotPricing::starting`, read through `Actions/Schedule/GetStartingPrices` | The lowest price of a service and whether a slot can cost more, for public pages before a day is chosen; counts the prices set on single future slots |
| `App\Domain\Booking\BookingRules::isSlotOccupied` | Occupancy (see `booking.md`, INV-BOOK-03) |
| `App\Domain\Booking\BookingRules::hasRoomFor` / `hasRoomSql` / `unitBusyRanges` | Room for the participants against `services.kapasitas`, and unit conflicts; listings show `seats_left` (ADR-0017 decision 7) |

## Data

`schedules`: `idtenant`, `idlayanan`, `tanggal`, `jam_mulai`, `jam_selesai`, `harga_override`, `status` (`tersedia` / `tidak_tersedia`). `owner_blocked_dates`: `idtenant`, `tanggal`, `alasan`. `opening_hours`: `idtenant`, `day_of_week` (ISO), `opens_at`, `closes_at` (several rows per day = breaks). `peak_hour_rules` (+ `peak_hour_rule_service`; no services = all), `special_date_prices` (unique per tenant, service and date). `tenants.slot_open_days_ahead` caps bulk creation; `tenants.weekend_price_*` holds the weekend rule. `harga_override` is only an explicit per-slot price: bulk creation no longer writes the weekend price into it. Times are `Asia/Jakarta` (also `config('app.timezone')`).

BQ-194: a closing time may be 24.00 (stored as `24:00`) or earlier than the opening time, which means the next day; `App\Domain\Schedule\ShiftHours` is the one reading of these times, also for staff hours. A slot belongs to the date on which it starts. One checkout cannot cross midnight. Evidence: `Schedule/LateNightSlotsTest`.

## Cache

None. Free slots depend on the clock and on holds that expire by themselves, so every read queries the database (ADR-0005 decision 8, BQ-075). A cached copy was no faster than the query.

## Invariants

- **INV-SCH-01** — bookable only if `tersedia`, in the future, not blocked, service active with active fulfillment, with room for the participants, no shared unit busy at that time, and a free staff member when the service has staff (`StaffRoster`).
- **INV-SCH-02** — deleting a slot never erases money history: `DeleteSchedule` (single and bulk) refuses, under the tenant lock and after eviction, a slot with a booking whose payment group has a settled payment, a refund or a refund request (`ScheduleConflictRules::hasRecordsToKeep`). The owner is told to close the slot instead. Slots with only unpaid expired or cancelled bookings stay deletable.
- **INV-SCH-03** — a service has at most one slot per date and start time. Writers check overlaps under the tenant lock; the unique index `schedules_service_start_unique` is the final guard (BQ-200).

## Evidence

`tests/Feature/Schedule/AutomaticSlotOpeningTest.php` (BQ-162), `tests/Unit/Domain/AvailabilityRulesTest.php`, `ScheduleConflictRulesTest.php`, `tests/Feature/Schedule/ScheduleActionTest.php`, `BulkScheduleLimitsAndDeleteOccupancyTest.php`, `BlockedDateActiveBookingConflictTest.php`, `Owner/ScheduleManagementTest.php`.

## Status

Functional: Implemented · Verification: Verified (whole suite on SQLite, MySQL 8 and MariaDB 11.4 in CI; lock tests in `ClaimSlotsLockingTest`) · Architecture: Needs Refactor

## Known gaps

| Gap | Item |
|---|---|
| Slots created before BQ-133 on weekends carry the weekend price as `harga_override`, so they ignore later rule changes until "Terapkan harga dasar" clears them | BQ-133 |

Implemented decisions: [ADR-0005](../adr/ADR-0005-slot-bookability-module.md) (slot claims, BQ-012/BQ-069; no availability cache, BQ-075) and [ADR-0009](../adr/ADR-0009-pending-payment-lifetime.md) (hold derived from the payment deadline, BQ-071).

BQ-107: bulk creation refuses past dates and caps a `rentang` at `BulkCreateSchedules::MAX_RANGE_DAYS` (90) after the start date; slots are inserted in one batch per day after one read of that day's existing slots. Deleting a slot is refused while `BookingRules::isSlotOccupied` holds or INV-SCH-02 applies; stale pending bookings on it expire through the Payment lifecycle (`EvictStalePendingBookings`) before the slot is deleted.

BQ-108 (AC-JBH-03): `UpdateScheduleAvailability` refuses to close a date, and saves nothing, while `ScheduleConflictRules::activeBookingsOnDate` (the occupancy rule applied to the tenant's bookings on that date) returns any booking; the owner sees the count and the affected bookings until each is rescheduled or cancelled.

BQ-114: the storefront slot picker (`GetAvailableSchedules::getTimeSlots`) and the checkout summary show each slot's own end and length (`BookingTimeRange::forSlot`), not the service's current duration; inclusive ends (`subMinute()` in `BulkCreateSchedules`) display one minute later.

BQ-120: reschedule slot selectability now delegates to `AvailabilityRules::isSlotAvailable`, including closed dates, service fulfillment, time and occupancy, with current-booking exclusion. `BookingManagementTest` verifies blocked GET/POST refusal, reopening and successful claim.

BQ-163: owner reschedule and walk-in listings preload occupancy counts, the current-booking flag, closed-date status, and shared-unit ranges once per service/date before calling `AvailabilityRules::refusal`. Locked claims continue to query current data. The nightly command reports tenant failures and continues.

BQ-133 backend (AC-JBH-01, 02, 04, 05): `SlotPricing` is the one price rule; the simulator, storefront slot lists, owner calendar and schedule page, the export, the checkout quote and walk-ins read it. Bulk interval is 5–480 minutes in steps of 5 and may differ from the service duration (FR-SCHEDULE-014; the page defaults it to the duration). `BulkCreateSchedules::preview` counts new and existing slots without saving; writes re-read the day's slots inside the tenant lock. Price-rule writes take the tenant lock. `GetSlotRunway` reads `GetAvailableSchedules::getDateAvailability`. Tests: `SlotPricingTest`, `PriceRulesAndOpeningHoursTest`.

BQ-134: Kalender renders day, week and month from the same booking and slot queries. Slot occupancy and unit conflicts use BookingRules. The calendar reuses the BQ-129 booking panel and walk-in form, and the BQ-133 slot update route. CalendarPageTest covers month boundaries, capacity, and the shared panel targets.

BQ-213: the day has a row for every service with hours (or every active unit) and the week a row per service with a cell per day. Nothing is limited: services without hours are named, and in the unit view bookings without a unit are announced. BQ-214: a slot is `partial` while seats are left (`BookingRules::hasRoomFor`) and `booked` only when it is full. `UpdateAvailabilityRequest` refuses a weekend rule that would make a slot free; an older rule with the value 0 is not applied by `SlotPricing` and reads as no rule (`GetPriceWeek::weekendRule`).

BQ-182: `PeakHourRulePolicy` and `SpecialDatePricePolicy` (`schedule.manage`) let a Pemilik or Manajer change and delete saved price rules. Every model bound to an `owner.*` route needs a policy. Evidence: `Team/PriceRulePermissionTest`.
