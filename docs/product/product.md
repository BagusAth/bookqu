# Product

What BookQu is, who it serves, and which capabilities belong to it. Required behaviour is in `docs/product/requirements.md`; terms are defined in `docs/product/glossary.md`.

**Principle:** code implements the product; code never silently redefines it. A route, screen, table or half-built feature does not make something part of the product (and absence from an older spec does not remove an accepted capability). New capabilities go through a product change (`docs/operations/workflow.md` §2).

## 1. What BookQu is

A multi-tenant web platform where schedule-based businesses (sports courts, studios, consultants, …) publish bookable services, open schedules, take bookings and payments, and manage customers — each business isolated as its own **tenant**.

The problem it solves: businesses that take reservations through chat, phone, spreadsheets and paper struggle to keep availability consistent, avoid double bookings, keep history and see how the business is doing. BookQu puts the whole booking operation in one system.

BookQu is an **operational booking platform**. It is not an accounting system, ERP, full CRM, marketing-automation tool, inventory system or social-media manager.

## 2. Users

| User | Goal | Account |
|---|---|---|
| **Owner** (Pemilik) | Run the business: services, schedules, bookings, customers, money, subscription, team | Authenticated user, role `owner` |
| **Team member** (Manajer, Kasir) | Help run one business with a limited role (D-011, FR-TEAM) | Authenticated user invited by the owner; belongs to one tenant |
| **Customer** | Find a service, pick a time, pay, manage the booking, leave a review | No account; access through e-mailed access links (customer access grants, ADR-0006) |
| **Platform admin** | Oversee the platform | Authenticated user, role `admin` |

## 3. Core loop

1. Business setup → 2. Service configuration → 3. Schedule configuration → 4. Customer selects service → 5. date and time (one schedule step) → 6. completes booking → 7. payment / confirmation → 8. booking record → 9. owner manages the booking → 10. customer and booking history → 11. business insight.

Supporting capabilities must strengthen this loop, never compete with it.

## 4. Product principles

1. **Booking is the central transaction.** Supporting modules extend it; none introduces a competing reservation concept.
2. **Service ≠ Schedule.** A service is *what* can be booked; a schedule is *when*.
3. **Booking ≠ Payment.** A booking is the reservation; a payment is the money transaction. Separate lifecycles.
4. **Tenant isolation is part of the product**, not an implementation detail.
5. **Customer ≠ User.** Customers never need an account to book or manage a booking.
6. **Supporting features do not redefine core concepts** (service, schedule, booking, customer, payment, tenant).

## 5. Product areas

### Owner portal (`/owner`)

Fifteen menus in five groups. The contents of each page, who may use it and its acceptance criteria are in [`owner-portal.md`](owner-portal.md); required behaviour is in `requirements.md`.

| Group | Menus | Area |
|---|---|---|
| — | Beranda (today and needs action), Kalender, Booking (with the shared booking panel: complete, no-show, reschedule, cancel, refund decisions), Pelanggan | Core; Pelanggan Basic+ and up |
| Bisnis saya | Layanan (services, categories, add-ons, bookable staff), Unit, Jam Buka & Harga (opening hours, price rules, closed dates, slots) | Core; Unit and add-ons Basic+ and up |
| Pemasaran | Halaman Booking (link, QR, promotion materials, appearance, media gallery, landing page and custom domain for Premium), Promo, Ulasan | Core; Promo and Ulasan Basic+ and up |
| Keuangan | Pembayaran (transactions, balance and payouts, payout accounts), Laporan | Platform; Laporan Basic+ and up |
| Lainnya | Pengaturan (business profile, booking policy, notifications, integrations, account, team), Paket & Tagihan, Bantuan | Core; team accounts Basic+ and up; API Premium |

Every page has the notification bell, a "Catat booking" walk-in action and a search; phones use a bottom navigation bar.

### Customer portal (`/{slug}` or custom domain)

The booking page is at `/{slug}`, or at `/booking` of the business's own domain, whose home shows the landing page (D-035). Three steps: **Layanan** (select service) → **Jadwal** (pick a date, then one or several contiguous slots, on one page) → **Data & Pembayaran** (contact details, participants, staff member, add-ons and promo code when the plan of the business includes them, price, payment) → confirmation and invoice. The page shows the business's own branding (D-009) and its booking policy before payment. A customer who leaves an unpaid checkout can resume it until the payment deadline. Afterwards, through the access link: view booking and payment, request a refund when the business allows it (D-001), reschedule to a slot of the same or a lower price (D-006), view the invoice, submit a review.

- **Walk-in booking:** the owner or a team member records a booking for an on-site customer; same booking rules, created as paid.
- **Multi-slot booking:** several contiguous slots form one reservation with one payment and one invoice; it is cancelled or rescheduled as a whole or not at all.

### Admin portal (`/admin`)

Platform-level dashboard (tenants, subscriptions, subscription revenue, waiting payouts and refunds), withdrawal review (`/admin/payouts`: approve, record the transfer and proof, or reject with a reason), refund processing (`/admin/refunds`, D-001, FR-ADMIN-005), promo codes for a Premium trial (`/admin/trial-codes`, D-032), early access sign-ups with their closing time and the visit totals of the public pages (`/admin/early-access`, FR-ADMIN-006), and optional two-step verification (`/admin/security`, D-031). Admin permissions are separate from owner permissions. Further admin capabilities wait for D-003, which is postponed.

### Public site

BookQu's own home page with a demo to try, plan prices and frequent questions; the same demo at `/demo`; early access sign-up at `/early-access`, open until its closing time; privacy policy, terms and conditions, sitemap (D-030, D-033, D-039).

## 6. Payment model

- Two payment purposes: **booking payment** (customer pays the tenant) and **subscription payment** (tenant pays BookQu). They are different operations even when they use the same provider.
- **Platform escrow:** all payments run through BookQu's own gateway account — SingaPay by default, Midtrans as alternative, switchable by configuration (ADR-0001). Tenant-owned gateways are not offered, and stored tenant gateway credentials are removed (D-016).
- Successful booking payments become the tenant's platform balance after the provider fee and the platform fee of the plan (§7), and are withdrawn without a further fee to a saved payout account after admin review (D-004).
- **Refunds:** optional per tenant. Customers request; the owner decides 100%, 50% or rejects. A business cancellation of a booking paid online is always a full refund. The admin transfers the money and the balance is debited (D-001).
- Free services skip the gateway.

## 7. Subscription model

Every business has a plan: **Basic** (free), **Basic+** (Rp149.000 per month) or **Premium** (Rp349.000 per month). A trial gives Premium. Entitlement is decided only by `EntitlementRules` (INV-SUB-01, ADR-0025). This table is the home of the plan contents (D-032).

| Capability | Basic | Basic+ | Premium |
|---|---|---|---|
| Booking page, calendar and slots (also automatic opening), bookings, walk-ins, capacity, no-show, booking policy, online payment, balance and payouts, refunds, invoices, email notifications | ✓ | ✓ | ✓ |
| Logo, colours, templates and appearance, media gallery, link, QR and promotion materials | ✓ | ✓ | ✓ |
| One reminder email to the customer the day before the session (D-039) | ✓ | ✓ | ✓ |
| Mark a booking paid at the business, "Kirim pengingat" through the owner's own WhatsApp | ✓ | ✓ | ✓ |
| Online bookings per month | 50 | unlimited | unlimited |
| Services | 5 | unlimited | unlimited |
| Bookable staff | 1 | 3 | 10 |
| Platform fee per online booking payment | Rp1.000 | — | — |
| Badge "Dibuat dengan BookQu" on the booking page | shown | — | — |
| Customers choose a staff member | — | ✓ | ✓ |
| Full dashboard, reports, Excel/CSV export | today's bookings only | ✓ | ✓ |
| Customer records and notes | — | ✓ | ✓ |
| Reviews, promos and vouchers, add-ons, units | — | ✓ | ✓ |
| Automatic and bulk completion, weekly summary email | — | ✓ | ✓ |
| Google Calendar, Google Analytics, Meta Pixel | — | ✓ | ✓ |
| Kasir accounts | — | 2 | unlimited |
| Manajer accounts | — | — | unlimited |
| Reports per staff member | — | — | ✓ |
| Landing page builder and custom domain, API and webhooks | — | — | ✓ |
| Help | guide and FAQ | WhatsApp | priority WhatsApp |

**Shown as "Segera hadir", not sold as working:** deposit payments, automatic WhatsApp reminders, branches, white-label, automation.

The customer always pays the service price only. The provider fee (0,7%) and the platform fee are taken from what the owner receives, and the owner sees both.

When a trial or paid plan ends, the business continues on Basic. Nothing is deleted: features outside Basic lock with their content kept, and return as they were after an upgrade. Renewing the same plan extends from the current end date (FR-SUB-012, FR-SUB-013).

**Trial.** An email that signed up for early access gets 30 days of Premium when the account is created within the time of FR-SUB-015. Other new accounts start on Basic; the team can give a trial with a promo code.

**Retired plans.** Small, Medium and Pro can no longer be bought. Their subscribers keep them until the move announced 30 days ahead: Small to Basic+ at Rp149.000; Medium to Premium at Rp299.000 for 12 months and Rp349.000 after that; Pro to Premium at Rp349.000.

Automatic completion starts with sessions ending after activation, including reactivation. Owners can manually close older sessions (D-027).

## 8. Released modules

Every module is released (ADR-0024). Which plan may use a capability is decided by §7. `config/modules.php` with the `module:<name>` middleware stays as an emergency switch per environment: `hidden` answers 404, `locked` shows the lock page and refuses writes.

A released module is hidden again, or a new one added hidden, only with approval from the Product Lead and the Tech Lead. Production is released through BQ-158 with the Product Lead's go (D-018).

## 9. Scope

**Out of scope** unless accepted as a product change: accounting / financial management, ERP, general-purpose CRM, inventory, social-media management, marketing automation, AI-made business decisions, unspecified integrations, multi-location management, advanced payment automation, tenant-owned payment gateways (D-016), customers choosing a unit.

**Not planned (D-042):** down payments. Customers pay online in full.

**Undecided (D-040):** paying at the business when booking online. Do not promise it.

**Deferred (D-021):** automatic closing on national holidays, automatic WhatsApp reminders and the WhatsApp Business integration, custom roles.

**Possible future directions** (not requirements): additional payment providers, multi-location, advanced analytics and segmentation, AI-assisted insights.
