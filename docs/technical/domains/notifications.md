# Notifications & mail

Owns owner in-app notifications, dashboard polling, and e-mails to customers and owners.

## Entry points

| Route | Code |
|---|---|
| `owner.notifications`, `.read-all`, `.read`, `.destroy` | `Owner/OwnerNotificationController` (Laravel `notifications` table) |
| `owner.dashboard.polling` | `Owner/OwnerDashboardController::pollingData` |

## What is sent, and from where

| Message | Channel | Sent by |
|---|---|---|
| `NewBookingOwnerNotification` | database + mail | `CreateBooking` (free bookings), Payment lifecycle `BookingGroupConsequences` (provider success) |
| `PaymentRefundOwedOwnerNotification` | database + mail | Payment lifecycle (late success or undeliverable group: refund owed) |
| `BookingStatusChangedOwnerNotification` | database + mail | `CancelBooking`, `UpdateBookingStatus`, `RescheduleBooking` |
| `TrialExpiringNotification` | mail | `CheckExpiredSubscriptions` |
| `BookingGroupInvoiceMail` | mail inside ID-only job | `DeliverManagementAccess`, requested after free booking or provider success |
| `BookingCancelledMail` | queued mail, or inside ID-only job when a refund is owed | `CancelBooking`; not sent when the cancellation answers a refund request |
| `LatePaymentMail` | mail inside ID-only job | `DeliverManagementAccess`, requested by `PaymentConsequences::refundOwed` |
| `RefundRequestedMail` | mail inside ID-only job | `DeliverManagementAccess`, requested by `RequestBookingRefund` |
| `RefundUpdateMail` | mail | `SendRefundCustomerUpdate` (approved, rejected, transferred, transfer failed) |
| `ReviewRequestMail` | mail inside ID-only job | `DeliverManagementAccess`, requested by `AskForReviews` from `bookings:ask-reviews` (BQ-216) |
| `BookingRescheduledMail` | mail inside ID-only job | `DeliverManagementAccess`, requested after reschedule |
| `BookingConfirmedMail` | mail | `DeliverManagementAccess` (management link for a booking without payment) |
| `BookingReminderMail` | mail inside ID-only job | `DeliverManagementAccess`, requested by `RemindTomorrowSessions` from `bookings:remind-tomorrow` (BQ-207, below) |
| `OwnerPayoutStatusChangedNotification` | database + mail (on success/failed/rejected) | `ProcessOwnerPayout` (admin payout review, BQ-015, BQ-125) |
| `NewPayoutRequestNotification` | database | `RequestOwnerPayout` (BQ-125) |
| `PayoutAccountChangedNotification` | mail | `SaveTenantPayoutAccount`, `DeleteTenantPayoutAccount` (BQ-123) |
| `WeeklySummaryNotification` | queued mail | `SendWeeklySummary` from `owners:weekly-summary`, Mondays 07:00, to the business owner account only, with an effective plan and unless its `weekly_summary` preference is off (FR-NOTIFICATION-008, BQ-162, BQ-163). Figures for last Monday–Sunday come from `GetReport`, `GetSlotRunway`, `CompleteBookings::endedCount` and open refund requests. A tenant failure is reported and the command continues. |

Sends happen after the main transaction and dispatch failures are wrapped in `try/catch`, so mail failure does not undo the booking or payment. The owner/trial mail notifications and `OwnerPayoutStatusChangedNotification` implement `ShouldQueue` with `afterCommit()` (database channels on those notifications are queued too); database-only notifications like `NewPayoutRequestNotification` stay synchronous. `BookingCancelledMail` is queued after commit.

Customer confirmation/invoice/reschedule flows persist delivery intent, then queue `SendManagementAccess` with only the delivery ID after commit. The worker validates the family, mints a fresh link and sends `BookingConfirmedMail`, `BookingGroupInvoiceMail`, `BookingRescheduledMail` or `BookingReminderMail` synchronously inside the job; these credential-bearing mailables must not implement `ShouldQueue`. SMTP delivery therefore runs outside checkout and webhook requests when `QUEUE_CONNECTION=database` (§4 of operations).

## Reminder one day before the session (BQ-207, D-039)

`Domain/Notifications/SessionReminder` decides who is reminded: a `paid` booking with a customer email on the booking itself and a session tomorrow in WIB, on every plan and also after a subscription ended. The payment's address is not enough, because a booking recorded without one stores the address of the business there. A booking made less than 24 hours before its session, or after 09:00 on the day of the run, is left out: its confirmation has just been sent. A group with an undecided refund or cancellation request waits (`BookingRules::hasUndecidedRequest`).

- One mail per payment and day lists all sessions of that day. The receipt is `sent_notices` kind `session-reminder`, reference `<date>:payment-<id>` (or `booking-<id>`), claimed under the tenant lock in the transaction that stores the delivery. The date is part of it, so a moved booking is reminded for its new day. Receipts of past days are deleted by the next run of that business.
- The claim is given back when the job cannot be queued. A failing booking or business is reported and the rest continues.
- The worker checks the sessions again and drops a reminder whose booking was cancelled, moved or completed in the meantime, or whose day has come.

Evidence: `Booking/SessionReminderTest`.

## Review request (BQ-216, D-047)

`Domain/Notifications/ReviewRequest` decides which visit waits for a review: a session was completed yesterday, none of the same payment is still to come, and none has a review. The rest works like the reminder: receipts are `sent_notices` kind `review-request`, claimed under the tenant lock and given back when the job cannot be queued.

`DeliverManagementAccess` checks again before sending and drops a mail that was overtaken: a refund request that is already decided, a refund that already has its account, a visit that already has a review.

Evidence: `Booking/ReviewRequestTest`, `Customer/CustomerRefundAccountTest`.

## One form for every email (BQ-216, D-047)

`Support/Letter` builds every mail from blocks (picture, status, title, date and time, facts, note, one main action) and renders `emails/letter` and its plain-text twin `emails/letter-text`. `Letter::fromBusiness()` takes the name, logo and colour of the business; `Letter::fromBookQu()` is for owners, team members and accounts. Customer mails extend `Mail/CustomerMail`, with "<bisnis> lewat BookQu" as sender and the data of `GetCustomerEmailData`; notifications return `Letter::toMail()`. Mail pictures are PNG files in `public/images/email`, because mail programs do not show SVG. A new mail adds blocks to a letter, never its own HTML.

## Evidence

`tests/Feature/Owner/OwnerDashboardPollingTest.php`; `SingaPayIntegrationTest::test_webhook_paid_status` proves queued owner notification and ID-only customer delivery without immediate mail; `CustomerAccessTest::test_queued_delivery_captures_recipient_and_rejects_stale_family_generations` exercises worker delivery and stale-intent refusal.

BQ-145: the notification centre (owner-portal.md §8.16, `Actions/Team/GetNotificationsPage`) lists what the role may see, with unread and type filters (Booking, Refund, Pencairan, Paket). Types hidden from the role are not offered (AC-NTF-02, through `GetVisibleNotifications`). Opening an item marks it read and redirects to its stored `url` (AC-NTF-01). `Support/InternalRedirect` accepts only same-site paths or the current origin, so external and `//host` targets fall back to the list (BQ-102). Delete uses the shared confirm dialog. Evidence: `Owner/SubscriptionNotificationsAndHelpTest`.

## Status

Functional: Implemented · Verification: Verified (partial; production worker/SMTP pending) · Architecture: Target

## Known gaps

| Gap | Item |
|---|---|
| Production scheduler/worker execution not yet verified | BQ-020 |
| Production mail transport not configured (`.env.example` uses `log`) | BQ-021 |

Implemented decision: [ADR-0013](../adr/ADR-0013-background-work-on-shared-hosting.md) — queued after-commit mail with id-only customer-access jobs, run by a cron-driven short-lived worker. Hosting setup remains a Tech Lead action (BQ-020/021), documented in [operations §4](../../operations/operations.md#4-scheduler-and-queue).

BQ-144: users store their own email preferences by event. Mail dispatch checks the preference after role filtering. In-app delivery still follows role eligibility and is independent of email preferences.

BQ-135: opening a booking notification marks it read and opens the shared booking panel from the Booking page. The target is resolved within the active tenant. Evidence: Owner/SubscriptionNotificationsAndHelpTest.

BQ-162: `Owner/WeeklySummaryTest` covers the summary period, the switched-off preference and that only the owner account sees the preference.

BQ-162: the full notification list groups the current page by calendar day in WIB, with today's and yesterday's labels and the time on each item.

BQ-182: a team member receives a notification only when `TenantPermission::notificationMap()` names an ability for its class; an unmapped class is not delivered. `PayoutAccountChangedNotification` and `WeeklySummaryNotification` need `payouts.manage` (Pemilik only). `Team/TeamNotificationDeliveryTest` sends through the real `NotificationSending` listener and requires every class in `app/Notifications` to be mapped or listed there as not meant for team members. `Notification::fake()` skips the listener, so a faked test does not prove delivery.

Mail notifications render with `Markdown::withSecuredEncoding()` (`AppServiceProvider`): a value placed in a mail line, such as a customer name, stays plain text and cannot become a link or an image. Bold text in a line still works; put links in `action()`. Evidence: `Owner/OwnerMailContentTest`.

A Manajer or Kasir sees in-app notifications created since the current membership was accepted (`GetVisibleNotifications`), so the list never mixes businesses (FR-NOTIFICATION-005). Someone who is invited again also starts with an empty list. Evidence: `Team/MembershipNotificationScopeTest`.
