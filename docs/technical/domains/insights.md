# Insights (dashboard, calendar, analytics, reports)

Read-only views that aggregate booking, payment and schedule data for the owner. They must never mutate domain state or define their own business rules.

## Entry points

| Route | Code | Gate |
|---|---|---|
| `owner.dashboard` (Beranda), `owner.dashboard.polling`, `owner.dashboard.link-shared` | `Owner/OwnerDashboardController` → `Actions/Dashboard/GetDashboard` | Every plan; money cards and comparison Basic+ and up |
| `owner.calendar` | `Owner/OwnerCalendarController` → `Actions/Calendar/GetOwnerCalendarData` | Every plan |
| `owner.analytics` (Laporan), `owner.analytics.export` (`subscription:analytics`) | `Owner/OwnerAnalyticsController` → `Actions/Report/GetReport`, `ExportReport`, period `Support/ReportPeriod` | Basic+ and up; Basic sees a sample behind the upgrade prompt |
| `owner.schedule-report`, `owner.schedule-report.export` | 301 to Laporan → Jam ramai (`?tab=okupansi`) and its export | As Laporan |

## Evidence

`tests/Feature/Owner/OwnerDashboardPollingTest.php`, `Owner/AnalyticsAndSubscriptionTest.php`, `Owner/OwnerModulesIntegrationTest.php`, `Owner/OwnerSidebarNavigationTest.php`, `Owner/ReportsPageTest.php`.

BQ-089: the dashboard live refresh clones `<template>` rows and fills them with `textContent`; the polling JSON stays raw data (`OwnerDashboardPollingTest`). `ArchitectureRulesTest::test_views_never_build_inner_html_from_data` (rule `inner-html-data`) fails on any view that assigns non-literal markup to `innerHTML`.

BQ-111: the analytics series come from grouped queries (period computed in a derived table for MariaDB's ONLY_FULL_GROUP_BY); since BQ-147 they are part of `GetReport`. The analytics CSV re-applies the tenant context inside the stream (`TenantMiddleware` clears it before a streamed body runs, which had left the export empty), writes a multi-session transaction's amount once with a `Keterangan Harga` note (no invented per-session amount, BQ-121), and both CSV exports pass every cell through `App\Support\CsvCell` (CWE-1236). Evidence: `Owner/AnalyticsExportAndAggregationTest`.

BQ-136: Beranda (owner-portal.md §8.1, FR-DASH-008) replaces the old dashboard and its charts (AC-BRD-07); trends belong to Laporan (BQ-147). `GetDashboard` prepares:

- one banner by priority (AC-BRD-01): monthly quota used up, plan ended in the last 14 days, trial or paid plan ending within 7 days, monthly bookings at 80% or more (`GetDashboardBanner`);
- today's figures. Waiting for payment uses `BookingRules::applyOccupiesSlotCondition`. Revenue is successful booking payments created today (AC-BRD-02), hidden without `revenue.view` (AC-BRD-03). Occupancy is today's slots holding an occupying booking;
- "Perlu Anda" with counts and links (AC-BRD-04), among them services short of slots (`GetSlotRunway`, `schedule.manage`) and a missing payout account (`payouts.manage`);
- today's schedule with "Sedang berlangsung" (`GetBookingTimeRanges`), tomorrow's summary and the next booking after today;
- the booking link card and the role- and plan-aware quick actions;
- the new owner guide. Its steps come from data. `tenants.booking_link_shared_at` is recorded by `owner.dashboard.link-shared`, and `tenants.owner_guide_completed_at` is set once all steps are true or the business has a booking (`GetDashboardGuide`, T-04), so the guide never returns (AC-BRD-05).

Sections 2–4 refresh every 60 seconds only while the tab is visible (`ownerDashboard` in `resources/js/owner/ui.js`) and render with `x-text` (AC-BRD-06). Evidence: `Owner/DashboardPageTest`, `Owner/OwnerDashboardPollingTest`.

BQ-147: Laporan (owner-portal.md §8.13, FR-ANALYTICS-007) replaces the analytics page and the schedule report. Pemilik and Manajer (`reports.view`); a business on Basic sees the upgrade prompt over a sample, and no figure of the business is read (AC-LAP-03). One period filter (`ReportPeriod`: this month, last month, the last 3, 6 or 12 months, or a custom range of at most 366 days) applies to every tab and the export. `GetReport` holds the definitions, computed once per request so a period shows the same figures on every tab (AC-LAP-04):

- **Booking:** booking rows by service date; the slots of one checkout share a payment and count once (AC-LAP-02).
- **Revenue:** successful booking payments created in the period minus refunds recorded in the period on successful booking payments and minus the fees kept from each online payment, on the day of the payment (AC-LAP-01, D-040, BQ-209). Fees BookQu gave back with a refund count again on the day of the refund. `revenue.fees` holds the amount; Beranda keeps showing what customers paid. Refunds of a double payment are left out (that money was never revenue). Walk-in is `provider = manual`, everything else online. Per service through the payment's booking. A refund whose transfer failed is still owed and still counts, as in the balance (BQ-211).
- **Customers:** `CustomerIdentity`; new when the first booking was made in the period.
- **Occupancy:** participants holding seats (BookingRules::seatsTakenSql) divided by total slot capacity, with a separate free-slot count and heat map of occupied slots. Unit utilisation compares occupied minutes with scheduled minutes across the services currently assigned to each active unit. Overlapping intervals count once.
- **Per staff member (BQ-181 part 6, Premium `staff-reports`):** `GetReportStaff` gives completed bookings by service date, net revenue through the payment's booking, and occupancy: minutes booked over the minutes the person could be booked (open slots of the services they do now, inside their working hours, overlaps counted once). Work without a person is the row "Tanpa staf", so revenue adds up to the other tabs. Below Premium nothing is read and the export redirects to the plan page. Evidence `Owner/StaffReportTest`.
- **Promo usage:** successful booking payments in the period contribute one use and their frozen discount to the customer and code. Pending reservations are reflected after payment succeeds.
- **Previous period (BQ-162):** the preceding calendar month or block of months for presets, or the immediately preceding range of the same length for custom dates. Conclusions come from the figures in `GetReport`.
- **Quietest day and hour (BQ-162, D-026):** on Jam ramai, the day and the hour with the lowest occupancy among days that had slots, with a link that opens a new promo for them (FR-VOUCHER-006).
- **Days booked in advance:** the average calendar days from booking creation to the session date, counted once per checkout, using sessions in the selected period.
- **Belum jadi membayar (BQ-162, C-11):** Pelanggan shows system-closed booking payments (`gagal` and the “Pembayaran ditutup” log) for sessions in the period, newest bookings first. Owner/manager cancellations and customers with a later-created `paid` or `completed` booking in the same tenant are excluded. Identity follows `CustomerIdentity`. The WhatsApp link opens the owner's app, with no automated message.

Charts are CSS bars and a heat-map table, so no chart library loads. Each tab exports its own CSV (`ExportReport`): formula-safe cells, one row per payment in the Pendapatan transactions, tenant context restored inside the stream, refused on Basic by `subscription:analytics`. Evidence: Owner/ReportsPageTest, Owner/AnalyticsExportAndAggregationTest.

## Status

Functional: Implemented · Verification: Needs Verification (metric definitions not specified) · Architecture: Needs Refactor
