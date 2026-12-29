# Owner Portal

What each owner page is for, what it contains, who may use it, and which plan unlocks it. `product.md` says which capabilities BookQu offers; `requirements.md` says how they must behave; this document arranges them into pages so that no two pages do the same job. Each page contract (§8) is the acceptance criteria for the owner UI work that builds it.

> **Status: Approved and built.** Approved as D-007 Revisi 1; every page below exists. Written in BQ-126 phase 3 from the owner portal redesign approved by the Product Lead (`docs/work/done/BQ-126/rancangan-ulang-portal-owner.md`), the feature inventory (`docs/work/done/BQ-126/inventaris-fitur.md`; both files are kept under the Git tag `archive/docs-2026-12`) and the decisions in `product-decisions.md`. The page contracts in §8 are the acceptance criteria for owner UI work, and `.ai/rules/frontend.md` points owner views here.

## 1. How to use this document

- **Building a page:** implement its contract in §8, including every acceptance criterion (`AC-…`). A work item names the criteria it delivers.
- **Adding something:** a new page, tab, section or action is added here first, then built (§14). Owner UI not described here is out of scope (`AGENTS.md` rule 15).
- **Sources disagree:** `product-decisions.md` wins over this document. The former prototypes are archived and no longer decide anything.
- **Server rules stay where they are:** booking states, occupancy, payment, entitlement and tenancy rules live in `requirements.md`, the ADRs and `app/Domain`. A contract says what the page shows and offers; it never re-defines those rules.

## 2. Owner jobs

| Frequency | Job | Page |
|---|---|---|
| Several times a day | Know what happens today and what needs me | Beranda |
| Several times a day | See who comes when; record a walk-in; finish a booking | Kalender |
| Daily | Find a booking and act on it (complete, no-show, reschedule, cancel, refund) | Booking |
| Weekly | Look up a customer and contact them | Pelanggan |
| Weekly | Answer reviews | Ulasan |
| Weekly | Open slots, block dates, adjust prices | Jam Buka & Harga |
| Monthly | Check money, withdraw it | Pembayaran |
| Monthly | See how the business performs | Laporan |
| Occasionally | Share the booking page, change its look | Halaman Booking |
| Occasionally | Run a promo | Promo |
| Rarely | Set up services, units, policy, team, integrations | Layanan, Unit, Pengaturan |
| Rarely | Manage the BookQu plan and invoices | Paket & Tagihan |

Daily jobs must work first on a phone (375 px), because owners and cashiers use them at the counter. Configuration pages are designed for desktop first and must remain usable on a phone.

## 3. Placement rules

These rules decide where anything new goes. Breaking one needs a Tech Lead decision.

1. **One job per page.** Every page answers one owner question (the "Question" line of its contract). Content that answers another question links to that page.
2. **One home per entity.** Each entity is created and edited on exactly one page (§7). Other pages show it read-only and open the shared panel.
3. **One component per entity view.** A booking is always shown by the booking panel, a customer by the customer panel (§9), wherever it is opened from.
4. **Now versus history.** Beranda shows today and what needs action, without charts. Trends, comparisons and exports live in Laporan.
5. **Configuration versus operation.** Pages that set rules (Layanan, Unit, Jam Buka & Harga, Pengaturan) do not list daily bookings; operational pages (Beranda, Kalender, Booking) do not change rules.
6. **Only working features are shown.** No teaser cards, decorative previews or controls without a backend. A feature above the viewer's plan shows the shared upgrade prompt (§9), never a page-specific banner.
7. **The server decides.** Hiding a menu or a button is presentation; every route checks role (§5), plan (§6) and module state on the server (`AGENTS.md` rule 3).
8. **The amount shown is the amount paid.** Every list, panel, invoice and report shows booking amounts from the payment record, never recomputed from current service or slot prices.
9. **Every action names its actor.** Each change records who made it (§5.3).

## 4. Navigation

### 4.1 Sidebar (desktop and tablet)

| Group | Menu | Path | Badge |
|---|---|---|---|
| — | Beranda | `/owner/dashboard` | — |
| — | Kalender | `/owner/calendar` | — |
| — | Booking | `/owner/bookings` | bookings needing action |
| — | Pelanggan | `/owner/customers` | — |
| Bisnis saya | Layanan | `/owner/services` (tabs Layanan, Kategori, Add-on) | — |
| Bisnis saya | Unit | `/owner/units` | — |
| Bisnis saya | Jam Buka & Harga | `/owner/schedule` (tabs Jam Buka, Harga, Libur & Tutup, Slot) | runway warning |
| Pemasaran | Halaman Booking | `/owner/booking-page` | — |
| Pemasaran | Promo | `/owner/promos` (new; replaces `/owner/vouchers`) | — |
| Pemasaran | Ulasan | `/owner/reviews` | unanswered reviews |
| Keuangan | Pembayaran | `/owner/payments` (new; tabs Saldo & pencairan, Transaksi, Rekening, Cara kerja) | — |
| Keuangan | Laporan | `/owner/analytics` (tabs Ringkasan, Pendapatan, Jam ramai, Layanan, Pelanggan, Staf) | — |
| Lainnya | Pengaturan | `/owner/settings` (tabs Profil Bisnis, Kebijakan Booking, Notifikasi, Integrasi, Akun, Tim) | — |
| Lainnya | Paket & Tagihan | `/owner/subscription` | trial days left |
| Lainnya | Bantuan | `/owner/help` | — |

- From 768 px the sidebar is an 88 px rail with the menu name under each icon; from 1200 px it shows groups and labels at 232 px (BQ-162). Below 768 px the bottom navigation replaces it (§4.3).
- A menu the viewer's role may not open is not shown (§5).
- A menu above the plan is shown with a lock and opens the upgrade prompt, except Unit, which is hidden on Basic.
- Tabs keep their state in the URL (`?tab=…`), so links and reloads land on the same tab.
- The old paths of merged pages redirect permanently (§10.2).

### 4.2 Top bar (every page)

| Element | Behaviour | Roles |
|---|---|---|
| Bell (Notifikasi) | Unread count; dropdown with the latest items by day, "Perlu Anda" on those that wait for the member; "Lihat semua" opens `/owner/notifications` (§8.16) | all |
| **Catat booking** (BQ-162; was "Walk-in") | Opens the walk-in form (§9) from any page | all |
| Search | Booking code, customer name or phone number; results open the booking or customer panel | all |
| Account menu | Name and role of the signed-in user, the plan and the days left (Pemilik only), link to Pengaturan → Akun, sign out | all |

### 4.3 Bottom navigation (phone)

Below 768 px the sidebar is replaced by a bottom bar with **Beranda, Kalender, Catat, Booking, Lainnya** (the centre button opens Catat booking; its short label keeps "Booking" to one item, BQ-162). "Lainnya" opens a sheet with the remaining menus the role may open, in sidebar order.

## 5. Roles and access

Home of the rule: FR-TEAM (D-011). This section is the page view of that rule.

### 5.1 Roles

- **Pemilik:** the account that registered the business. One per business. Everything.
- **Manajer:** a team member who runs operations and configuration, without money, plan or team management.
- **Kasir:** a team member at the counter: today's bookings, walk-ins, customers, without revenue figures.

The number of team accounts per plan and which roles exist follows `product.md` §7 (D-032): Basic none, Basic+ 2 Kasir, Premium Kasir and Manajer without a limit.

### 5.2 Matrix

| Page or action | Pemilik | Manajer | Kasir |
|---|---|---|---|
| Beranda, Kalender, Booking, Pelanggan | ✓ | ✓ | ✓ without revenue figures |
| Record walk-in, mark complete, mark no-show, reschedule | ✓ | ✓ | ✓ |
| Mark a booking "Lunas", send a reminder | ✓ | ✓ | ✓ |
| Cancel a booking, decide a refund request | ✓ | ✓ | request cancellation only; Pemilik or Manajer decides |
| Layanan, Unit, Jam Buka & Harga | ✓ | ✓ | — |
| Halaman Booking, Promo, Ulasan | ✓ | ✓ | — |
| Laporan | ✓ | ✓ | — |
| Pembayaran (balance, payouts, accounts) | ✓ | — | — |
| Pengaturan: Profil Bisnis, Kebijakan Booking, Notifikasi, Integrasi | ✓ | ✓ | — |
| Pengaturan: Akun (own account) | ✓ | ✓ own account | ✓ own account |
| Pengaturan: Tim, delete business account | ✓ | — | — |
| Paket & Tagihan | ✓ | — | — |
| Bantuan, Notifikasi | ✓ | ✓ | ✓ |

- A role without access gets the menu hidden and the route refused on the server: `403` for an action, a "Tidak punya akses" page for a page.
- "Without revenue figures" means amounts are hidden in Beranda cards and lists for Kasir. The booking panel still shows the amount and payment status of a single booking, because the cashier needs them at the counter.

### 5.3 Activity attribution

Every create, change and state action records the user and role ("Walk-in dicatat oleh Siska (Kasir)"):

- the booking panel shows it in the booking history;
- the Pemilik sees all entries in Pengaturan → Tim → Aktivitas.

## 6. Plans

Home of the rule: `product.md` §7 (D-032). Entitlement is decided only by `EntitlementRules` (INV-SUB-01). This table lists where each gate shows.

| Feature | Basic | Basic+ | Premium | Where |
|---|---|---|---|---|
| Core pages (Beranda, Kalender, Booking, Jam Buka & Harga, Pembayaran, Pengaturan, Paket & Tagihan, Bantuan) | ✓ | ✓ | ✓ | — |
| Booking page look, gallery, link, QR, promotion materials | ✓ | ✓ | ✓ | Halaman Booking (D-009, D-010) |
| Services | 5 | unlimited | unlimited | Layanan, usage meter |
| Online bookings per month | 50 | unlimited | unlimited | Beranda banner, Paket & Tagihan, booking page |
| Bookable staff | 1 | 3 | 10 | Layanan → Staf, booking page |
| Pelanggan, Ulasan | — | ✓ | ✓ | menu with a lock |
| Money cards, weekly comparison | — | ✓ | ✓ | Beranda |
| Laporan and export | blurred preview | ✓ | ✓ | Laporan, Booking |
| Reports per staff member | — | — | ✓ | Laporan → Staf |
| Promo and add-on | — | ✓ | ✓ | Promo, Layanan → Add-on, checkout (D-015) |
| Unit | — | ✓ | ✓ | Unit, Layanan field, Kalender filter (D-012) |
| Bulk and automatic completion, weekly summary | — | ✓ | ✓ | Booking, Pengaturan |
| Kasir accounts | — | 2 | unlimited | Pengaturan → Tim (D-011) |
| Manajer accounts | — | — | unlimited | Pengaturan → Tim (D-011) |
| Google Calendar, Google Analytics, Meta Pixel | — | ✓ | ✓ | Pengaturan → Integrasi (D-019) |
| Landing page and custom domain | — | — | ✓ | Halaman Booking (D-005) |
| API and webhooks | — | — | ✓ | Pengaturan → Integrasi (D-019) |

## 7. Entity homes

**Legend:**
- **C:** create
- **E:** edit
- **A:** state actions
- **V:** view
- **P:** opens the shared panel
- blank: not shown

| Entity | Home (C, E) | Shown elsewhere |
|---|---|---|
| Booking | Booking (A); walk-in from + Booking or Kalender (C) | Beranda V,P · Kalender V,P,A · Pelanggan V,P · Laporan aggregate |
| Refund request | Booking panel (decide); created by the customer | Beranda "Perlu tindakan" · Booking tab "Perlu tindakan" · Pembayaran transactions |
| Customer note | Pelanggan panel | Booking panel (read) |
| Service | Layanan → Layanan | Kalender filter · Booking filter · Unit (read) · Promo (applies to) · Laporan |
| Category | Layanan → Kategori | Layanan filter |
| Add-on | Layanan → Add-on | Booking panel (read) · checkout |
| Unit | Unit | Layanan field · Kalender filter · Laporan → Jam ramai |
| Opening hours, prices, closed dates, slots | Jam Buka & Harga | Kalender (V; close or reopen a slot) |
| Booking page look, gallery, landing page, domain | Halaman Booking | Layanan and Unit image picker (gallery) |
| Promo | Promo | Booking panel (read) · checkout |
| Review reply, visibility | Ulasan | Beranda "Perlu tindakan" · Pelanggan panel (read) |
| Balance, payout, payout account | Pembayaran | Beranda (status) |
| Business profile | Pengaturan → Profil Bisnis | Halaman Booking preview |
| Booking policy | Pengaturan → Kebijakan Booking | Booking panel (read) · Pembayaran → Pengaturan (read) · checkout |
| Notification preferences | Pengaturan → Notifikasi | — |
| Integration | Pengaturan → Integrasi | — |
| Own account | Pengaturan → Akun | Account menu |
| Team member, activity log | Pengaturan → Tim | Booking history (actor) |
| Subscription, invoice | Paket & Tagihan | Beranda banner · upgrade prompt |
| Notification | created by the system | Bell, `/owner/notifications` |

## 8. Page contracts

**Fields of each contract:**
- **Question:** the owner question the page answers.
- **Path, Access, Plan.**
- **Contents:** the sections of the page, and the fields of each.
- **Actions:** each with the condition that allows it.
- **Not here:** what must not be added to this page.
- **Empty states.**
- **Source:** where the content came from in the archived `inventaris-fitur.md` §2 (Git tag `archive/docs-2026-12`).
- **Requirements.**
- **Acceptance criteria.**

**Booking status labels** follow `BookingState::formatLabel`:

| Status | Label |
|---|---|
| `pending` | Menunggu bayar |
| `paid` | Terkonfirmasi |
| `completed` | Selesai |
| `cancelled` | Dibatalkan |
| `no_show` | Tidak datang |

### 8.1 Beranda

- **Question:** "What must I know and do today?"
- **Path:** `/owner/dashboard`. **Access:** all roles (Kasir without revenue). **Plan:** all.
- **Contents:**
  1. **One status banner**, chosen by priority (only the first that applies is shown):
     1. the online booking quota of this month is used up (Basic);
     2. the trial or paid plan ended in the last 14 days (§12);
     3. the trial or paid plan ends within 7 days;
     4. monthly booking limit at 80% or more.
  2. **Today in four figures:**
     - bookings today (online and walk-in);
     - waiting for payment;
     - revenue today from payments, before fees (hidden for Kasir);
     - slot occupancy today.
  3. **Perlu tindakan.** A list with counts. Each item links to its place:
     - refund requests waiting for a decision (D-001);
     - cancellation requests from a Kasir (D-011);
     - paid bookings whose time has passed and that are not yet marked complete or no-show;
     - services without an open slot in the next 7 days, or almost out of slots (roles that manage the schedule);
     - reviews of 3 stars or less without a reply;
     - no payout account saved (Pemilik only);
     - payout status changes (Pemilik only).
     Beside it stands the **next session**: the running one with its progress, else the next one of today, else the first one after today, with "Buka booking" and "Chat" (WhatsApp).
  4. **Papan hari ini.** The board starts just before the time now and shows the next hours, with one row per service that still has a session or a free hour; every bar carries the customer's name and the time. What is over is folded: one line for the sessions that still have to be marked (with "Tandai") and one line that counts the finished ones and opens them in place. Bookings after the last hour shown are counted, never left out silently. On a phone: the finished ones folded, the ones to mark, "Berlangsung", then "Berikutnya" in time order with the first free hours in their place; it shows five sessions and four free hours and counts the rest behind a button (D-044, D-045). A Kasir, who has no money cards, also sees every other session that runs now. Below it, a summary of tomorrow (count, first booking).
  5. **Booking link card** with copy and share buttons. These are the same as Halaman Booking (§8.8).
  6. **Quick actions:** + Booking, + Layanan, + Promo (Basic+ and up), + Anggota tim (Pemilik, Basic+ and up).
  7. **New owner guide.** Shown instead of sections 2–4 until completed, then never again. A business that already has a booking is not a new owner: its guide counts as done (T-04, approved by the Tech Lead on 21 Nov 2026). Four steps, each ticked from real data:
     1. complete the business profile (`owner.profile.complete` fields: business name, business type, phone, address);
     2. add a service;
     3. set opening hours and open slots;
     4. share the booking link.
     Below the steps: save the payout account, add staff, and help.
  8. **Cashier view.** A Kasir gets a greeting, the running session (or the next one) with "Tandai selesai", and the rest of the day as a list, instead of the board of all services.
  9. **An empty day** shows the hours still open today with "Bagikan jam kosong" (opens WhatsApp on the member's device; nothing is sent by BookQu), and how full the next three days are.
- **Live refresh:** while the page is visible, sections 2–4 refresh every 60 seconds. Values are rendered as text, never as HTML (BQ-089).
- **Actions:** open the booking panel; mark complete or no-show from a row; follow links. After creating a walk-in, show its booking code as a link to the booking panel (D-024, also from the shared form and Kalender).
- **Not here:** charts, trends, period toggles, service ranking, export (Laporan); lists beyond today and tomorrow (Booking).
- **Empty states:**
  - a new owner sees the guide;
  - a day without bookings shows "Belum ada booking hari ini" with the next upcoming booking.
- **Source:** inventory §2.1 (dashboard, polling, profile completion modal, trial banner).
- **Requirements:** FR-DASH-001 to FR-DASH-007, FR-NOTIFICATION-001, FR-SUB-004.
- **Acceptance criteria:**
  - **AC-BRD-01:** At most one banner shows, it is about the plan, and it follows the priority order.
  - **AC-BRD-02:** Revenue in the figures equals the sum of successful booking payments today.
  - **AC-BRD-03:** A Kasir sees no amount on this page.
  - **AC-BRD-04:** Every "Perlu tindakan" item opens the exact place where it is resolved, and disappears once it is resolved.
  - **AC-BRD-05:** The guide shows until all four steps are true from data or the business has a booking, and never again afterwards.
  - **AC-BRD-06:** Polling stops while the page is hidden, and the refreshed content is rendered as text.
  - **AC-BRD-07:** The page contains no chart.
  - **AC-BRD-08:** A successful walk-in shows its booking code and opens that booking's authorized detail panel from the confirmation link.

### 8.2 Kalender

- **Question:** "When is it busy, when is it free, and who comes?"
- **Path:** `/owner/calendar`. **Access:** all roles. **Plan:** all.
- **Contents:**
  - **Day view (default on phones):** one row per service (or unit), hours from left to right. Every service with hours that day is shown, without a limit; services without hours are named above the grid, next to the number of bookings per state. On a phone it becomes a list per hour (D-044).
  - **Week view:** one row per service and one column per day. Each cell shows its hours as a strip, the number of bookings and the free hours; pressing it opens the customers' names and the free hours under the row. Cancelled bookings are listed there but not counted. On a phone one day is chosen on top and its services stand below (D-044).
  - **Month view:** each day is filled up to the share of its slots with a booking, with the number of bookings. Next to it: the bookings of the month (cancelled ones not counted), the three busiest days, and the days without slots with a link to open them. Closed days are dark and still show their bookings.
  - **"Now" line,** a "Hari ini" button and date navigation. Month navigation never overflows (BQ-117).
  - **Filters:** service, unit (Basic+ and up), booking status.
  - **Week strip** above the day: how full each day is (share of its slots with a booking) and closed days.
  - **Dividers** between rows and hours, and a band over a closed break between two opening intervals.
  - **Keyboard shortcuts:** arrows, T, H/M/B, L/U and F. `?` lists them and switches them off for this device.
  - **Each slot shows** its state (free, booked, closed, past), price and, when capacity is above 1, the participant count against capacity ("3/10", D-014).
- **Actions:**
  - **Click a booking:** opens the booking panel. All booking actions live there.
  - **Click a free future slot:** offers "Catat walk-in" (shared walk-in form, prefilled with the slot), "Tutup slot ini" and "Ubah harga slot ini". Price and closing go through the same server actions as Jam Buka & Harga → Slot.
  - **Click a closed slot:** offers "Buka lagi".
  - **Link "Atur jam buka":** goes to Jam Buka & Harga.
- **Not here:** bulk slot creation, price rules, opening hours, booking policy.
- **Empty states:** no slots in the visible range shows "Belum ada slot di periode ini" with a button to Jam Buka & Harga.
  - **Counting (D-045):** a booking whose time to pay is over holds no slot, so it is not counted; it stays findable under "Waktu bayar habis". An active filter is always named above the grid, and an empty result says that the filter is the reason. On a phone finished sessions are folded and a class shows its seats and "Catat".
  - **Week on a phone (D-046):** all services stand under one scale of hours with thin lines; a session of 90 minutes or more names its start hour, and a dark line marks the present time.
- **Source:** inventory §2.2.
- **Requirements:** FR-CALENDAR-001 to FR-CALENDAR-006, FR-BOOKING-010, FR-UNIT (filter).
- **Acceptance criteria:**
  - **AC-KAL-01:** Day, week and month views show the same bookings for the same date range.
  - **AC-KAL-02:** A walk-in from a slot is created through the shared walk-in action and appears without a page reload.
  - **AC-KAL-03:** A slot with an active booking cannot be closed (INV-BOOK-03).
  - **AC-KAL-04:** On a 375 px screen, the day view is a list, and every action is reachable without horizontal scrolling.
  - **AC-KAL-05:** Capacity counts match the number of participants of active bookings.
  - **AC-KAL-06:** The month's booking count leaves out cancelled bookings, and the "Buka slot" link starts at the first day without slots that can still be opened.
  - **AC-KAL-07:** Every booking of the day is on the day view, or the page says how many are not and where they are.

### 8.3 Booking

- **Question:** "Which bookings exist, and which do I have to handle?"
- **Path:** `/owner/bookings`. **Access:** all roles. **Plan:** all; export for Basic+ and up.
- **Contents:**
  - **Tabs by task, each with a count:**
    - **Perlu tindakan:** refund requests, Kasir cancellation requests, paid bookings that have ended without an outcome;
    - **Mendatang;**
    - **Menunggu bayar;**
    - **Selesai:** includes no-show;
    - **Dibatalkan;**
    - **Semua.**
  - **Search:** booking code, customer name, phone, email.
  - **Filters:** date range, service, source (online or walk-in), sort.
  - **Rows:** date and time, customer, service, participants, unit, amount paid (rule 8), booking status, payment status. On a phone, the rows become cards.
- **Actions:**
  - open the booking panel;
  - + Booking;
  - **Ekspor CSV** of the filtered list (Basic+ and up). The export is formula-safe (BQ-111).
  - **Tandai selesai** in bulk on Perlu tindakan: tick rows or "Tandai selesai semua (n)" for ended paid bookings (FR-BOOKING-025). Each manual submission processes at most 500 candidates and reports when that limit is reached so the owner can review the remaining list. Rows with an open refund or a pending cancellation request are skipped and counted in the result message. No email per booking.
- **Automatic completion (FR-BOOKING-024):** when Pengaturan → Kebijakan Booking → "Tandai selesai otomatis" is on (default), an hourly job marks paid bookings completed 6 hours after the session ended, with the same skips. Only sessions ending at or after activation or reactivation are included (D-027). Older sessions can be completed manually.
- **Not here:** charts and totals over time (Laporan), customer notes (Pelanggan), slot editing.
- **Empty states:**
  - no bookings yet: explains that bookings arrive from the booking page, and shows the link;
  - an empty tab: a short sentence per tab.
  - **Tabs and order (D-045):** a booking whose time to pay is over stands under Dibatalkan as "Waktu bayar habis", so the tabs add up to Semua. Semua starts with today and what comes next; Mendatang and Menunggu bayar start with the nearest session. The CSV also has status, participants and source.
- **Source:** inventory §2.3 (list, filters `katakunci` and `status`, summary).
- **Requirements:** FR-BOOKING-008 to FR-BOOKING-016, FR-BOOKING-024, FR-BOOKING-025, FR-MULTIBOOK-005, FR-MULTIBOOK-006, FR-REFUND.
- **Acceptance criteria:**
  - **AC-BKG-01:** Each tab's count equals the number of rows it shows.
  - **AC-BKG-02:** The amount shown equals the paid amount on the payment record, even after the service or slot price changes.
  - **AC-BKG-03:** Search finds a booking by code, name, phone or email.
  - **AC-BKG-04:** On Basic, the export is refused on the server, not only hidden.
  - **AC-BKG-05:** An exported cell that starts with `=`, `+`, `-` or `@` is neutralised.
  - **AC-BKG-06:** Bulk and automatic completion change only paid, ended bookings without an open refund or cancellation request, each through `BookingState::canTransition`.

### 8.4 Booking panel (shared)

Opened from Beranda, Kalender, Booking, Pelanggan, search and notifications. One component. It opens in the dock: a column beside the page from 1200 px, and in place of the content below that. It never covers the page.

- **Contents:**
  - booking code, status and source;
  - **session:** service, date, time; every slot of a multi-slot booking; participants; unit;
  - **customer:** name, phone with a WhatsApp link, email, link to the customer panel;
  - **payment:**
    - status, method, amount paid;
    - for the Pemilik, the fees taken and what entered the balance (SingaPay fee, platform fee, "Masuk saldo");
    - breakdown of base price, add-ons and promo discount;
    - paid at;
    - deadline while pending;
    - refund status and amount;
  - the customer's note;
  - the staff member, when the booking has one;
  - for walk-ins, the payment method (`cash`, `transfer`, `manual`, `qris`);
  - **history:** every event with actor (§5.3): created, paid, rescheduled from/to with price difference (D-006), refund requested/decided, cancelled with reason, completed, no-show.
- **Actions.** Only actions that `BookingState::canTransition` allows for the current state are shown. None is offered while an online payment is open (BQ-087).

  | Action | Shown when | Behaviour |
  |---|---|---|
  | Lunas (tunai or transfer bank) | `pending`, and the payment has no online provider | Records the payment at the business; no fee, no balance credit. While an online payment waits it is refused. After it ended the panel tells the team to record a walk-in (FR-SUB-017, ADR-0023) |
  | Kirim pengingat | `pending` or `paid`, session in the future, valid phone number | In the customer section. Opens the owner's own WhatsApp with a prepared message (business, service, date, time, location); BookQu sends nothing and the message holds no link |
  | Tandai selesai | `paid` and the session has started | → `completed` |
  | Tandai tidak datang | `paid` and the session has ended | → `no_show`; no refund |
  | Pindah jadwal | `paid`, session in the future | Slot picker of the same service. Shows the price difference of the new slot and records it. Owner may pick any slot (D-006) |
  | Batalkan | `paid` or walk-in, by Pemilik or Manajer | Reason required. For a booking paid online, the panel states "Pelanggan mendapat refund penuh Rp …" and creates a full refund for the admin to transfer (D-001 point 8) |
  | Ajukan pembatalan | Kasir, same states as Batalkan | Reason required; creates a request for Pemilik or Manajer |
  | Putuskan refund | A customer refund request is open | Three choices: Terima 100%, Terima 50%, Tolak (reason required). Accepting cancels the booking and frees the slot; rejecting keeps the booking (D-001 points 4–5) |
  | Kirim ulang link | Booking has a customer email | Re-sends the customer access link (ADR-0006) |
  | Ganti link | Booking has a customer email and no online payment is waiting | After a confirmation, every old link of the reservation stops working and a new one is sent (FR-MANAGE-010) |

- **Not here:** editing customer data, editing prices, deleting a booking.
  - **Open request (D-045):** while a refund or a cancellation asked by a Kasir waits, every role sees it, and the bottom bar holds only that decision for those who may take it. A decision already taken in another tab returns to the page with the reason.
- **Source:** inventory §2.3 (`owner.bookings.status`, `owner.bookings.available-slots`, `owner.bookings.reschedule`). The former "Konfirmasi Lunas" for online payments stays removed (decision of 2026-11-01).
- **Requirements:** FR-BOOKING-008, FR-BOOKING-009, FR-BOOKING-011, FR-BOOKING-014, FR-PAYMENT-003, FR-PAYMENT-011, FR-REFUND, FR-TEAM.
- **Acceptance criteria:**
  - **AC-PNL-01:** An action that is not allowed for the current state or role is neither shown nor accepted by the server.
  - **AC-PNL-02:** Cancelling a booking paid online always creates a full refund for that payment, and never lets the owner choose a smaller amount.
  - **AC-PNL-03:** A refund decision of 50% creates a refund of exactly half of the amount paid, rounded down to whole rupiah.
  - **AC-PNL-04:** Every history entry shows the actor and the role.
  - **AC-PNL-05:** Rescheduling shows the price difference before confirming, and records it in the history.
  - **AC-PNL-06:** The same panel opens from every entry point listed above.

### 8.5 Pelanggan

- **Question:** "Who are my customers, and how do I reach them?"
- **Path:** `/owner/customers`. **Access:** all roles (Kasir without spending totals). **Plan:** Basic+ and up.
- **Contents:**
  - **Summary:** total customers, new this month, returning.
  - **Quick filters:** new, regular (3 or more bookings), not seen for 60 days.
  - **Search.**
  - **Highlight cards** (without a filter or search): the most frequent customer, the next one to come, and how many have not been seen for 60 days with "Sapa". On a phone only the last one.
  - **List:** name, phone, email, number of bookings, total paid, last booking, next booking, the service usually booked, and visits in each of the last six months (completed sessions, as in the customer panel).
  - **On a phone (D-046):** a card per customer with the usual service, the phone number, the next visit in words ("Besok, 12.00") and a stamp per visit; open stamps are bookings still to come. Eight stamps at most, the rest is counted.
  - **Customer panel:**
    - contact;
    - figures: bookings, total paid, cancellations, no-shows;
    - internal note;
    - booking history (each row opens the booking panel);
    - payment history.
- **Actions:** WhatsApp and email links; add or edit the internal note (`notes` up to 2000 characters); "Buat booking" opens the walk-in form prefilled with the customer.
- **Not here:** campaigns, bulk messages, editing a booking's customer data.
- **Empty states:** "Pelanggan muncul otomatis setelah booking pertama."
- **Source:** inventory §2.9.
- **Requirements:** FR-CUSTOMER-001 to FR-CUSTOMER-005.
- **Acceptance criteria:**
  - **AC-PLG-01:** One row per customer identity, matching the identity used by customer notes (`customer_identifier`).
  - **AC-PLG-02:** Totals use paid amounts (rule 8).
  - **AC-PLG-03:** A Kasir sees no spending totals.
  - **AC-PLG-04:** "Buat booking" prefills name, phone and email in the walk-in form.

### 8.6 Layanan

- **Question:** "What do I sell?"
- **Path:** `/owner/services`. **Access:** Pemilik, Manajer. **Plan:** all; number of services limited by plan; Add-on tab Basic+ and up.
- **Tab Layanan:**
  - **List:** image, name, category, base price and price unit, duration, capacity, units, active, popular.
  - **Usage meter:** for example "3 dari 5 layanan".
  - **Form:** three numbered steps (what is sold; price and time; units and add-ons) beside the card customers will see.
  - **Form fields:**

    | Field | Rule |
    |---|---|
    | Name | Required, up to 255 characters |
    | Category | Optional; tenant's own |
    | Base price | ≥ 0 |
    | Price unit | `satuan_harga`, shown to customers |
    | Duration | 5–480 |
    | Duration unit | `satuan_durasi`, default "menit" |
    | Capacity per slot | Default 1 |
    | Units used (Basic+ and up, D-012) | — |
    | Linked add-ons (Basic+ and up) | — |
    | Description | Up to 1000 characters |
    | Image | Picked from the gallery or uploaded into it |
    | Popular | Shown as a badge on the booking page |
    | Buka slot otomatis (FR-SCHEDULE-015, default off) | On saving, and then each night, opens slots from the opening hours up to 30 days ahead (capped by the days-ahead limits), one slot per service duration; break times, closed dates and existing slots stay untouched |
    | Active | — |

  - **Price and duration warning:** changing them applies only to new bookings.
  - **Delete:** a service with booking history can only be deactivated (FR-SERVICE-006).
- **Tab Kategori:**
  - **Filter preview:** the categories customers can filter by, in their order: active, with at least one service that can be booked.
  - **Cards:** name, description, colour label, display order, service count, active, and up to six services with their prices. The image is in the form.
  - **Actions:** create, edit, activate or deactivate, reorder, delete when empty. "Lihat layanan" filters the first tab.
- **Tab Add-on:**
  - **Cards:** name, description, price, stock (number or unlimited), linked services, active, sold count. Sold out comes first, then the fewest left.
  - **Filter:** Semua, Hampir habis (3 or fewer left, defined in `AddOnStock`), Habis. "Isi stok" opens the form at the stock field.
  - **Behaviour:** customers choose add-ons while booking. Stock decreases only when a booking is paid.
- **Tab Staf** (D-032 points 5, 9, 13 and 15; every plan, number of active staff limited by plan):
  - **List:** name, services, working hours, state ("Bisa dibooking", "Di luar batas paket", "Nonaktif"), in the owner's order; "1 dari 3 staf aktif".
  - **Actions:** add, edit, activate or deactivate, "Jadikan urutan pertama", delete (only without bookings).
  - **Form fields:** name (required, up to 100), services, working hours (follow every open slot, or one time range per weekday), photo from the gallery, active.
  - **Notices:** services nobody can serve now, and services whose capacity is smaller than their number of staff.
  - **Rule:** a staff member serves one booking at a time across all services. A service without staff works as before.
- **Not here:** slots, slot prices and opening hours (Jam Buka & Harga); team accounts (Pengaturan → Tim).
- **Empty states:** the first-service guide continues to Jam Buka & Harga after saving.
- **Source:**
  - inventory §2.5: services use `owner.services.*`. The old `/owner/programs` bookmark redirects to Layanan.
  - YATIM-2 (popular), YATIM-3 (units of price and duration).
  - §2.6 categories, including YATIM-4 (colour).
  - §2.7 add-ons, including `is_unlimited`.
  - `staff_ids[]` is removed; `resource_ids[]` becomes Units.
- **Requirements:** FR-SERVICE-001 to FR-SERVICE-007, FR-SCHEDULE-015, FR-CATEGORY-001 to FR-CATEGORY-005, FR-ADDON-001 to FR-ADDON-005, FR-SUB-010, FR-UNIT.
- **Acceptance criteria:**
  - **AC-LYN-01:** Creating a service above the plan limit is refused on the server, and the upgrade prompt shows.
  - **AC-LYN-02:** A service with bookings cannot be deleted, only deactivated.
  - **AC-LYN-03:** Changing price or duration does not change existing bookings or their amounts.
  - **AC-LYN-04:** The Add-on tab and the add-on field are refused on Basic.
  - **AC-LYN-05:** An add-on with stock 0 cannot be chosen at checkout. An unlimited add-on never runs out.
  - **AC-LYN-06:** Adding or activating a staff member above the plan limit is refused on the server; staff already above it are kept.
  - **AC-LYN-07:** On a smaller plan only the first active staff in the owner's order can be booked, existing bookings stay, and an upgrade brings everyone back without a change by the owner.
  - **AC-LYN-08:** One staff member cannot get two bookings that overlap in time, also for different services, at checkout, walk-in and reschedule.

### 8.7 Unit

- **Question:** "Which courts, rooms or tools do my services use?"
- **Path:** `/owner/units`. **Access:** Pemilik, Manajer. **Plan:** Basic+ and up.
- **Contents:**
  - **Cards:** picture, name, type, capacity, location, services using it, active, what the unit is doing now ("Dipakai sampai 11.00", "Kosong sekarang", "Tidak ada slot hari ini") and today's bookings on one line with a mark at the present.
  - **Conflict list:** bookings that already overlap on the same unit, in existing data, with links to their booking panels. Conflicts that have passed are kept behind "Lihat riwayat".
- **Actions:** create, edit, activate or deactivate, delete (only without future bookings). Fields: name (required, up to 100), type (required, up to 100), capacity (1–9999), location (up to 255), services, image from the gallery.
- **Rule:** two active bookings that use the same unit cannot overlap in time, even for different services. The rule is defined once, in `BookingRules` (FR-UNIT, ADR-0017).
- **Not here:** bookings (Kalender, Booking).
- **Empty states:** explains units with the futsal example ("Paket Turnamen dan Sewa Lapangan A memakai lapangan yang sama").
- **Source:** inventory §2.8 resources routes, including YATIM-5 (location). Existing `resources` rows become units (inventory §5).
- **Requirements:** FR-UNIT.
- **Acceptance criteria:**
  - **AC-UNT-01:** A second booking on the same unit and time is refused at checkout, at walk-in and at reschedule.
  - **AC-UNT-02:** The conflict list shows every existing overlap.
  - **AC-UNT-03:** The page and its routes are refused on Basic.

### 8.8 Jam Buka & Harga

- **Question:** "When am I open, what does it cost, and when am I closed?"
- **Path:** `/owner/schedule`. **Access:** Pemilik, Manajer. **Plan:** all.
- **Header:** the runway per service, for example "Slot terbuka sampai 14 Des". A warning shows when it is less than 7 days away.
- **Tab Jam Buka:**
  - weekly opening hours per day, with breaks;
  - automatic slot opening shows how many services participate. Saving hours preserves the per-service choices unless the owner explicitly selects activation or deactivation for all active services;
  - how many days ahead slots may be opened;
  - service duration is read from Layanan.
- **Tab Harga:**
  - the base price comes from Layanan;
  - **weekend rule:** type `none`, `multiplier` or `fixed`, with a value;
  - **peak-hour rules:** name, days, from and to, extra amount, services;
  - **special-date prices:** date, price, services;
  - **the coming 7 days** of one service as bars: the highest price of each day, what a rule adds to it, closed days, and the free slots with their own price;
  - the weekend, peak-hour and special-date rules stand in three cards;
  - **price simulator:** opens from a day's bar. For a chosen service and date, shows the price of each hour and the rules that produced it (D-024), including a slot override or any peak extras; a closed day shows "Tutup" (BQ-191);
  - **"Terapkan harga dasar ke slot terbuka":** sets the base price on existing future free slots of a service. This replaces the old default-pricing action (YATIM-1).
- **Tab Libur & Tutup:**
  - a calendar of the coming months: pressing a day opens the form to close it. Closed days, weekly days off and days with bookings are marked;
  - closed dates with reason;
  - adding a date that has active bookings shows those bookings, and refuses until each one is rescheduled or cancelled (BQ-108).
- **Tab Slot:**
  - **all services × 7 days:** free and filled slots per day, how far ahead each service is open, and a button for a service without slots in these days;
  - **one service:** its slots per day with state and price; several free slots can be ticked to close or delete them;
  - close, reopen, or change the price of one slot;
  - **bulk creation:**
    - service;
    - `harian` (one date) or `rentang` (from–to, capped);
    - start time, end time;
    - **Isi dari jam buka** fills the times using an opening-hours interval for the selected date (D-024). For a range, it starts with the opening hours of the first date. The owner reviews and saves the slots;
    - interval of 5–480 minutes, defaulting to the service duration;
    - a preview of how many slots will be created and how many already exist, before saving (BQ-107).
  - Deleting a free slot is allowed. A slot with an active booking can be neither deleted nor closed (INV-BOOK-03).
- **Not here:** booking lists, booking actions, activity feed (Booking, booking panel history), booking policy (Pengaturan → Kebijakan Booking), the former bulk price adjustment panel (removed: no backend).
- **Empty states:** the "Buka slot pertama" guide.
- **Classes (D-046):** a service for more than one person shows its seats, one mark per seat up to sixteen and one line above that. Every booked hour stands in the week with the seats left, up to five a day and the rest counted; empty hours are one number that leads to the service. Where the page has a class, a phone shows one day at a time. A class that has started says how many people came, not how many seats are left.
- **Slot words (D-045):** "Penuh" only when no seat is left, "Terisi sebagian" when some are taken. A weekend price goes down by 99% at most. A date with bookings cannot be closed: the page counts them and leads to them.
- **Source:** inventory §2.4 (all six schedule routes); YATIM-1, YATIM-7.
- **Requirements:** FR-SCHEDULE-001 to FR-SCHEDULE-010.
- **Acceptance criteria:**
  - **AC-JBH-01:** Bulk creation shows the count before saving, and never creates a duplicate slot.
  - **AC-JBH-02:** The `multiplier` and `fixed` weekend rules both produce the price the price simulator shows.
  - **AC-JBH-03:** A closed date with active bookings is refused until they are handled.
  - **AC-JBH-04:** "Terapkan harga dasar" changes only future free slots.
  - **AC-JBH-05:** The runway warning appears when a service has no free slot in the next 7 days.
  - **AC-JBH-06:** Filling times from opening hours keeps breaks between intervals distinct and creates no slots until the owner saves.
  - **AC-JBH-07:** Each simulator result identifies the effective base, weekend, special date or slot override and names each applied peak rule.

### 8.9 Halaman Booking

- **Question:** "How do customers find me, and what do they see?"
- **Path:** `/owner/booking-page`. **Access:** Pemilik, Manajer. **Plan:** all; landing page and domain Premium.
- **Section Link & QR:**
  - the booking link with copy, open and "Bagikan ke WhatsApp";
  - a QR code to download;
  - a printable poster with the QR code and business name.
- **Section Materi promosi:** ready text for an Instagram bio and a WhatsApp message, each with a copy button.
- **Section Tampilan:**
  - three ready-made templates (D-028): Modern (pill, elevated, Plus Jakarta Sans), Rapi (rounded, outline, Inter), Tegas (square, soft, Outfit); choosing one fills button style, card style and font, the owner still saves, and the label shows the matching template or "Kustom";
  - logo, cover image, theme colour;
  - button style (pill, rounded, square), card style (elevated, outline, soft), font;
  - header pattern (D-034): automatic by business type, or one of eight line patterns; a cover image replaces it on the main page;
  - the description is shown in the preview and edited in Pengaturan → Profil Bisnis;
  - live phone-sized preview built from the customer page components.
- **Section Galeri media:**
  - all images of the business: upload (image up to 10 MB), title, category (`logo`, `cover`, `service`, `gallery`, `other`), delete;
  - the same gallery opens as the image picker in Layanan, Unit and the landing page;
  - deleting an image that is in use asks for confirmation and clears the reference.
- **Section Landing page (Premium):**
  - a status: live at the domain, or what is still needed (publish, connect a domain), with a preview of the page and "Atur halaman depan";
  - "Atur halaman depan" opens an own page with the controls beside a live preview (on phone below it): Template (Arena, Etalase, Teduh, Bingkai, drawn with the business's own data), Warna & gaya, Bagian & isi. Clicking a part of the preview opens its settings (D-036);
  - changes are saved as a draft by themselves, with undo and redo; "Terbitkan" shows them to customers. The other menu takes the page offline, returns to the published version or starts over;
  - the page appears only on the home of the connected own domain; the link and QR code keep opening the booking page (D-035).
- **Section Domain sendiri (Premium, D-005):**
  - the booking page in two browser windows, behind the BookQu address and behind the own domain; the second one follows what is typed;
  - domain field (unique);
  - without a domain: three steps (save, add two DNS records, wait); with one: the exact records, each with a copy button;
  - an automatic check that shows connected or not connected, when it last ran, and "Cek sekarang";
  - a connected domain opens the landing page on `/` and the booking page on `/booking` (D-035).
- **Not here:** business profile data (Pengaturan → Profil Bisnis); asset URLs. "Salin URL" is not offered, because images are used through the picker.
- **Empty states:** a new business shows the BookQu default look, with a prompt to add a logo.
  - **Short screens (D-045):** while the keyboard is open the landing editor hides its picture and shortens its head, so the field stays visible. A domain says "terhubung" only for the address that was saved.
- **Source:** inventory §2.15 (appearance), §2.16 (assets), §2.17 (landing page). The logo upload accepted by the profile request moves here (inventory §7 point 3).
- **Requirements:** FR-PUBLIC-003, FR-APPEARANCE-001 to FR-APPEARANCE-004, FR-ASSET-001 to FR-ASSET-004, FR-TENANT-007, FR-PUBLIC-004.
- **Acceptance criteria:**
  - **AC-HBK-01:** A change saved in Tampilan appears on the public booking page.
  - **AC-HBK-02:** The QR code and poster encode the current booking link.
  - **AC-HBK-03:** Landing page and domain are refused below Premium.
  - **AC-HBK-04:** A domain is accepted only once across all businesses, and the check reports its real DNS state.
  - **AC-HBK-05:** Images are stored per business; no business can pick another business's image.
  - **AC-HBK-06:** The landing page never appears on a booking page, and its status names the domain where customers see it (D-035).
  - **AC-HBK-07:** Customers never see a landing page draft before it is published, and an older open editor never overwrites a newer draft (D-036).

### 8.10 Promo

- **Question:** "How do I give a promotion, and does it work?"
- **Path:** `/owner/promos` (`/owner/vouchers` redirects). **Access:** Pemilik, Manajer. **Plan:** Basic+ and up.
- **Contents:**
  - **Figures:** active promos, times used, total discount given, revenue from bookings with a promo.
  - **Tabs:** Aktif, Terjadwal, Berakhir, Semua.
  - **Promo cards:** each shows quota used (`used_count` of `usage_limit`).
- **Form fields:**
  - code: unique per business, letters, numbers, dash and underscore, up to 50 characters;
  - type: percentage or fixed amount;
  - value (≥ 1);
  - minimum order;
  - maximum discount;
  - quota;
  - start and end date;
  - services it applies to;
  - days and hours (optional, D-026): the promo applies only when every slot of the booking starts on one of the days and inside the hours;
  - active.
- **Rule:** the discount is applied before payment, and the payment amount includes it.
- **Not here:** promo usage by customer (Laporan → Pelanggan).
  - **Used up (D-045):** an active promo without quota left stands under Berakhir as "Kuota habis", offers "Tambah kuota" and cannot be shared. "Pilih layanan" with nothing ticked is refused.
- **Source:** inventory §2.10; customer side in inventory §6 (`validate-voucher`, `voucher_code`).
- **Requirements:** FR-VOUCHER-001 to FR-VOUCHER-006.
- **Acceptance criteria:**
  - **AC-PRM-01:** A valid code at checkout reduces the payment amount by exactly the computed discount, capped by the maximum discount.
  - **AC-PRM-02:** The quota cannot be exceeded, even when two customers pay at the same time.
  - **AC-PRM-03:** An expired or scheduled promo is refused at checkout.
  - **AC-PRM-04:** The page and its routes are refused on Basic.
  - **AC-PRM-05:** A code limited to days and hours is refused at checkout when any slot starts outside them.

### 8.11 Ulasan

- **Question:** "What do customers say, and have I answered?"
- **Path:** `/owner/reviews`. **Access:** Pemilik, Manajer. **Plan:** Basic+ and up.
- **Contents:**
  - average rating, distribution, and up to three services by rating (the two best and the lowest);
  - **tabs:** Belum dibalas, Semua, Disembunyikan;
  - search;
  - each review links to its booking.
- **Actions:**
  - reply or edit the reply (up to 1000 characters), with three suggested sentences;
  - hide or show on the booking page.
- **Not here:** rating trends (Laporan).
- **Empty states:** explains that customers review through their access link after a completed booking.
- **Source:** inventory §2.11.
- **Requirements:** FR-REVIEW-001 to FR-REVIEW-007.
- **Acceptance criteria:**
  - **AC-ULS-01:** A hidden review does not appear on the booking page.
  - **AC-ULS-02:** "Belum dibalas" lists exactly the reviews without a reply.

### 8.12 Pembayaran

- **Question:** "How do I receive money, how much is mine, and when can I withdraw it?"
- **Path:** `/owner/payments`. `/owner/settings/balance` redirects to the Saldo & Pencairan tab. **Access:** Pemilik only. **Plan:** all.
- **Tab Transaksi:** every customer payment with order id, time, customer, service, amount paid by the customer, method, status, and refund amount if any. Below the amount: SingaPay fee, platform fee and what entered the balance. Payments are grouped per day, with a filter per status.
- **Tab Saldo & pencairan (first tab):**
  - the balance that can be withdrawn, the payout on its way with its stages, the split of an online payment of Rp100.000, and successful, waiting, failed and refunded payments;
  - **balance ledger:** every movement (booking payment in, refund out, payout out), with date, booking code and amount after fees; a booking movement names the customer and service and opens the booking; a payment row also names the amount paid and the fees;
  - **payout history:** paginated 15 per page; status as seen by the owner (Pending, Berhasil, Gagal) with stages diajukan → disetujui → ditransfer; rejection reason; transfer proof download;
  - **payout request**, open in its place on the page (no dialog):
    - steps: amount, then account, then confirmation;
    - amount: whole rupiah, at least `payouts.min_amount`, at most the available balance and the per-request cap;
    - idempotent through a request key;
    - eligibility reasons are shown instead of the request.
- **Tab Rekening (D-004):**
  - up to `payouts.max_accounts` (3) saved accounts, one of them primary;
  - add, edit and delete each require the current password; every change sends an email;
  - an account used by a payout in progress cannot be deleted.
- **Tab Cara kerja:** explains how payments work. This tab has nothing to configure:
  - payments are processed by BookQu (QRIS, virtual account, e-wallet);
  - SingaPay fee 0.7% and the platform fee of the plan (Rp1.000 on Basic), taken from the balance; who pays them on a refund;
  - payment deadline;
  - the refund rules of the business (read from Kebijakan Booking).
- **Not here:** payment gateway selection or credentials (removed, D-016); revenue charts (Laporan).
  - **Payout words (D-045):** "pencairan" everywhere; "Ditolak" is a refusal by BookQu and "Transfer gagal" one by the bank. The three steps are hidden while a request is running.
- **Source:**
  - inventory §2.19: all seven balance and payout-account routes;
  - inventory §2.18: the transaction history of the hidden payment settings page;
  - the gateway form and the old withdrawal form are removed;
  - BQ-127 corrections apply.
- **Requirements:** FR-PAYOUT-001 to FR-PAYOUT-003, FR-PAYMENT-011, FR-REFUND.
- **Acceptance criteria:**
  - **AC-PAY-01:** Every route of this page is refused for Manajer and Kasir.
  - **AC-PAY-02:** The ledger balance equals `saldo_platform`.
  - **AC-PAY-03:** A repeated request key creates no second payout.
  - **AC-PAY-04:** The minimum and the number of accounts follow `config/payouts.php`.
  - **AC-PAY-05:** No gateway credential field exists anywhere in the owner portal.

### 8.13 Laporan

- **Question:** "How is my business performing, and what can I improve?"
- **Path:** `/owner/analytics`. `/owner/schedule-report` redirects to the Jam ramai tab. **Access:** Pemilik, Manajer. **Plan:** Basic+ and up; Basic sees a blurred preview with the upgrade prompt.
- **One period filter** shared by all tabs: this month, last month, 3, 6 or 12 months, or custom.
- **Tab Ringkasan:** revenue per week, busy and quiet hours, the services that earn most, bookings that were never paid, bookings, new customers, cancellation rate, completion rate, no-show rate, average rating, top service, most used unit.
- **Tab Pendapatan:** revenue per period, online versus walk-in, per service, refunds, fees, net. All from payments (rule 8).
- **Tab Jam ramai:**
  - occupancy rate, total, booked and free slots;
  - heat map of busy and quiet hours and days;
  - every quietest hour by day, above the map, with a link to create a promo for them (D-026, D-046);
  - the map joins full hours into one block without a number, marks the quietest ones "sepi" and writes a percent only in between (D-046);
  - utilisation per unit.
- **Tab Layanan:** ranking by bookings and revenue.
- **Tab Pelanggan:** new versus returning customers; the customers who booked most (each opens the customer panel); how many days ahead people book; promo usage; **Belum jadi membayar** (C-11): bookings in the period whose payment the system closed as `gagal`, without an owner cancellation or a later paid booking by the same customer, newest first, each with a WhatsApp link.
- **Tab Staf** (Premium, D-032 point 6): completed bookings, net revenue and occupancy per staff member, ordered by completed bookings and then revenue, the first three on a podium. Money and bookings without a staff member are one row, "Tanpa staf". Below Premium the tab shows the upgrade prompt.
- **Actions:** CSV export per tab. Formula-safe, refused on Basic, and computed without double counting (BQ-111).
- **Not here:** today's operations (Beranda), individual bookings (Booking).
  - **Revenue per day on a phone (D-046):** seven days at a time with the amount above each bar, the chosen day in large type, and the weeks of the period below to choose from.
  - **Same number as Kalender (D-045):** next to the number of bookings the summary says how many took a slot and how many were cancelled or never paid.
- **Source:** inventory §2.12 (analytics, export), §2.13 (schedule report, export), and the charts removed from the dashboard (§2.1).
- **Requirements:** FR-ANALYTICS-001 to FR-ANALYTICS-006, FR-REPORT-001 to FR-REPORT-003.
- **Acceptance criteria:**
  - **AC-LAP-01:** Net revenue for a period equals the sum of successful booking payments minus the refunds and the fees of online payments in that period (D-040).
  - **AC-LAP-02:** A booking is counted once, even when it has several slots.
  - **AC-LAP-03:** Export and data routes are refused on Basic.
  - **AC-LAP-04:** The figures for one period are the same on every tab.
  - **AC-LAP-05:** Below Premium no figure per staff member is read, and the Staf export is refused.

### 8.14 Pengaturan

- **Path:** `/owner/settings`. `/owner/settings/business` redirects here. One page with tabs; each tab saves separately. **Access:** per tab (§5).

| Tab | Question | Contents | Access, plan |
|---|---|---|---|
| **Profil Bisnis** | "How is my business described?" | Name, booking link (slug) with a warning that the old link, QR code and poster stop working when it changes (BQ-110), business type, address, map link, WhatsApp, email, time zone (WIB only for now), description, beside a preview of what customers see | Pemilik, Manajer; all |
| **Kebijakan Booking** | "What may customers do themselves?" | Refund on or off (D-001); cancellation and refund-request deadline in hours (`cancel_before_hours`, default 24); reschedule deadline in hours (`reschedule_before_hours`); minimum hours before a session for a new booking, maximum days ahead, buffer between bookings; "Tandai selesai otomatis" for ended sessions (FR-BOOKING-025, default on); a picture of what a customer may still do before an example session, which follows the numbers, and the policy text customers see before paying | Pemilik, Manajer; all |
| **Notifikasi** | "What am I told, and how?" | Per event (new booking, payment success, cancellation, reschedule, refund request, new review, payout status, plan status; for the business owner account also the Monday weekly summary, FR-NOTIFICATION-008): in-app (always on) and email (on/off), plus the email address. Grouped as Booking, Uang and Paket; a group without an event for this role is left out. Beside it an example of the email. Stored on the server. WhatsApp is not offered (D-021) | every user for their own preferences; all |
| **Integrasi** | "Which of my tools are connected?" | Google Analytics and Meta Pixel (booking page), saved as one form; Google Calendar (bookings into the owner's calendar) with connect, test, disconnect, shown as not available until it is set up; payments and email shown as "Dikelola BookQu" | Pemilik, Manajer; a plan without it sees the offer |
| **API** | "How does my own system read BookQu?" | API keys (shown once), webhook endpoints with a signed test, latest deliveries with redeliver; for both directions a picture of what goes where and an example with the real address and fields | Pemilik, Manajer; a plan without it sees the offer |
| **Akun** | "How do I sign in?" | Name, email, phone, new password with confirmation; the current password is required for a new email or password (BQ-098). A new email waits for its confirmation. "Cara masuk" shows Google and password: set the first password, mail a password link, disconnect Google (D-038). Pemilik also sees "Hapus akun bisnis", which requires the account email and the current password and is refused while the balance is not zero, a payout is in progress, a booking from today onwards is unpaid or paid, or an online payment can still arrive (BQ-122, BQ-197) | every user for their own account; delete: Pemilik |
| **Tim** | "Who else may sign in?" | Members with role and status; what each role may do, answered by `TenantPermission`; invite by email with a role; change role; revoke access; seat usage against the plan; activity log of all members (§5.3) | Pemilik; Basic+ and up |

- **Not here:** subscription (Paket & Tagihan), balance and accounts (Pembayaran), booking page look (Halaman Booking), payment gateways (removed).
  - **API and account (D-045):** a new key or webhook secret is shown once after a redirect, so a reload never makes a second one. Deleting the account is closed while there is a balance, with the way to Pembayaran.
- **Source:**
  - inventory §2.14: all six settings routes, including YATIM-6;
  - the notification preferences that were not saved become real;
  - §2.20: the integrations route;
  - §2.8: the staff routes are replaced by Tim.
- **Webhook actions (Premium, D-024):** send a signed test event to a saved endpoint and redeliver a terminal delivery to its original endpoint when the event data is available. The event ID stays the same on redelivery. Booking and refund replay data is retained for up to seven days.
- **Requirements:** FR-TENANT-004, FR-TENANT-005, FR-TENANT-008, FR-BOOKING-012, FR-BOOKING-013, FR-BOOKING-022, FR-BOOKING-025, FR-NOTIFICATION-001 to FR-NOTIFICATION-008, FR-AUTH-006, FR-INTEGRATION, FR-API, FR-TEAM, FR-REFUND.
- **Acceptance criteria:**
  - **AC-SET-01:** The cancellation and reschedule deadlines saved here are the ones `BookingRules` and the customer access page enforce.
  - **AC-SET-02:** Notification preferences survive a reload and another device.
  - **AC-SET-03:** Every account change without the correct current password is refused.
  - **AC-SET-04:** Changing the slug warns first, then the old link stops resolving.
  - **AC-SET-05:** Inviting beyond the plan's seats is refused on the server.
  - **AC-SET-06:** A revoked member's session ends at their next request.
  - **AC-SET-07:** Integration secrets are never shown again after saving and are never logged.
  - **AC-SET-08:** A permitted Premium user can queue a signed test and redeliver an eligible event for their own endpoint. Delivery rechecks the endpoint and plan. The UI explains when replay data has expired or is unavailable.

### 8.15 Paket & Tagihan

- **Question:** "Which plan am I on, what does it give me, and what have I paid?"
- **Path:** `/owner/subscription`, with the checkout pages `owner.checkout*`. **Access:** Pemilik only. **Plan:** all, including ended.
- **Contents:**
  - current plan, status and end date, with a timeline of the period;
  - **usage:** services, bookings this month, team accounts;
  - an honest plan comparison generated from the plan list (§6, D-017); a lower plan opens "Lihat yang berubah", a table of now and later built from the same list;
  - billing history with invoices.
- **Actions:**
  - choose a plan, then checkout (payer name, email, phone, note), payment with countdown, invoice;
  - "Bayar sekarang" re-opens the provider page while the payment is pending; an unpaid order has no invoice page;
  - this is the only place to change plans.
  - **Renewal rules (D-002):** renewing the same plan extends from the current end date. Changing plans starts on the payment date. Buying during a trial ends the trial.
- **Not here:** feature marketing beyond the comparison.
  - **Bills (D-045):** ten per page, never cut off. An open bill is the primary action; a second one is not suggested.
- **Source:** inventory §2.21 (all seven subscription and checkout routes).
- **Requirements:** FR-SUB-001 to FR-SUB-011.
- **Acceptance criteria:**
  - **AC-PKT-01:** The comparison lists only features that exist for each plan.
  - **AC-PKT-02:** Renewing the same plan never shortens the remaining paid days.
  - **AC-PKT-03:** Manajer and Kasir are refused.
  - **AC-PKT-04:** The invoice amount equals the paid amount.

### 8.16 Notifikasi

- **Question:** "What happened that I should know about?"
- **Path:** bell, and `/owner/notifications`. **Access:** every user sees notifications meant for their role. **Plan:** all.
- **Contents:** the full list by day, as chips: Semua, Belum dibaca, Perlu Anda (a refund to decide or that failed, plan about to end, quota), Booking and Uang (refund and payout). A chip shows only when the role may see one of its types. Only those that still wait for the owner are marked marigold; finished news is not. Each row names its action (Lihat refund, Buka booking, Lihat saldo, Lihat paket).
- **Actions:**
  - clicking an item marks it read and opens its target (booking panel, review, payout, invoice);
  - mark all read;
  - delete, with the shared confirm dialog.
- **Source:** inventory §2.22 (four notification routes).
- **Requirements:** FR-NOTIFICATION-001 to FR-NOTIFICATION-005.
- **Acceptance criteria:**
  - **AC-NTF-01:** Opening an item marks it read and lands on its target.
  - **AC-NTF-02:** A Kasir never receives payout or plan notifications.

### 8.17 Bantuan

- **Question:** "Where do I get help?"
- **Path:** `/owner/help`. **Access:** all roles. **Plan:** all.
- **Contents:**
  - frequently asked questions, grouped by page and marked with its icon;
  - BookQu's WhatsApp contact and support email;
  - a link to the new owner guide (§8.1).
- **Requirements:** FR-HELP.
- **Acceptance criteria:**
  - **AC-BNT-01:** Contact details come from configuration, not from hardcoded copy.

## 9. Shared building blocks

Built once (epic E1) and used by every page above.

| Block | Used by | Rule |
|---|---|---|
| App shell: sidebar (§4.1), top bar (§4.2), bottom navigation (§4.3) | all pages | Menus filtered by role and plan on the server |
| Page header (title, one-line purpose, primary action) | all pages | One primary action per page |
| Tabs | Layanan, Jam Buka & Harga, Pembayaran, Laporan, Pengaturan, Booking | State in the URL |
| Booking panel (§8.4) | Beranda, Kalender, Booking, Pelanggan, search, notifications | Rule 3 |
| Customer panel (§8.5) | Pelanggan, booking panel, search | Rule 3 |
| Walk-in form | + Booking, Kalender, Pelanggan | One server action (FR-BOOKING-010). Fields: slot, name (required, up to 150), phone (required, up to 30), email, note (up to 500), payment method (`cash`, `transfer`, `manual`, `qris`), participants, staff member (when the service has staff; empty means anyone who is free), add-ons |
| Status badges (booking, payment, payout, refund) | everywhere | One label and colour per state |
| Upgrade prompt | every plan-gated feature (§6) | Rule 6 |
| Gallery image picker | Layanan, Unit, Halaman Booking | One gallery per business |
| Empty state (what it is, how to start, one button) | every list | — |
| Confirm dialog, toast | every destructive or important action | No native `alert` or `confirm` |
| Permission denied page | every route refused by role | Does not reveal whether the record exists |

**One look for heads.** A form in place, a dialog and a panel with several parts open with a coloured head (`x-ui.panel-head`, `x-owner.inline-form`, `x-owner.dialog`): an icon or a step number, what it is about, one line of help. Violet is a choice to make, teal is money and business, marigold needs you, red cannot be undone.

**Forms never cover the page.** Adding or changing a booking, service or promo has its own page. Units, staff, categories, add-ons, rush hours, closed dates, replies and accounts open in place on the page (`x-owner.inline-form`). A dialog is left only for an irreversible confirmation, deleting the business account, changing the booking address and the "Lainnya" menu on a phone.

In-place forms submit a hidden `_form` key, including the record ID for an edit. After a validation redirect, the matching form restores its previous input and shows field errors inline. The shared form accepts `reopen-for` for a fixed form key, and `x-owner.field-error` can scope a message to a form. The toast summarizes the error.

### Visual system

Every owner page uses one token set and one component set, so pages look and behave alike. The components are listed in `resources/views/components/owner/README.md`; the decisions behind the look are in `docs/technical/design/papan-jadwal-keputusan.md`:

- Tokens in `resources/css/shared/base.css`: one meaning per colour. Violet `bq-primary` (from the logo) is what can be pressed: solid only on the one main action of a page, otherwise as text, edge or tint. What is chosen (filter, date, option, active menu) is a tint with violet text and a thin edge (`bq-selected`), never a solid fill. Two controls have their own shape so they are never mistaken for each other: from 768 px the tabs of a page are a line of names with the open one underlined in violet (on a phone they stay chips; the Booking list keeps chips everywhere), and a switch between views of the same thing (`x-ui.segmented`) is one grey track with the shown view on white. Teal `bq-data` is the business itself: confirmed bookings, money received, filled hours, charts, switches that are on. Marigold `bq-accent` is only "now" and "needs you", always with a label. Red is danger only. The soft version of each colour keeps the same meaning (see "Soft colours" below). The phone header is a light violet band. Paper background with white cards; the existing AA status pairs. Typeface Plus Jakarta Sans (`font-owner`); Barlow Semi Condensed for clock times and headline figures, tabular figures for amounts (`bq-num`). Radius 12 px controls, 18 px cards, 22 px overlays. Cards have a soft shadow (`shadow-bq-card`), overlays a deeper one (`shadow-bq`). Shell widths `bq-rail` 88 px and `bq-sidebar` 232 px (§4.1).
- Four habits hold on every page: the service picture appears wherever a service is named and matches what customers see; a thin line always means "how full"; the page heading says how things stand; an empty list shows a picture, one sentence and one action.
- Components in `resources/views/components/ui`, listed with their use in `resources/views/components/owner/README.md`: buttons, form fields, switch, checkbox, radio card, segmented control, form section, panel, stat, badge, status dot, list row, filter bar (filters behind "Filter (n)" on phones), table with rows and cells (selectable, grouped, phone layout), table note, key-value list, banner, error block, menu, sheet, mini bar, duration, empty state, avatar, skeleton. Markup that cannot use a component uses the same classes (`bq-btn`, `bq-input`, `bq-panel`, `bq-badge`, `bq-table`, `bq-link`, `bq-num`).
- Use `x-ui.savebar` for the actions of a long form. On a phone the fields stack and the save controls stay in the form flow.
- Use `x-ui.date-nav` for the date picker, `x-ui.search` for list search, and `x-ui.pager` with the live result count. `x-ui.table` accepts column widths. `x-owner.tabs` accepts counts and gives the marigold count to tabs that need attention.
- Lists are tables of rows inside one panel, not cards per row; on a phone the row keeps a main line, a subtitle and an end value. One primary action per view.
- Kalender's day view uses the day grid (`x-ui.day-grid`); Beranda shows today from now on as a board with one row per service. Both run from left to right and carry the marigold "now" line.
- A card on the paper of an owner page has a thin edge (`--bq-card-edge`, part of `shadow-bq-card`), and the head of a table is `bq-surface-2`. The Booking list keeps its cards without the edge.
- A dialog stands in the middle of the page area; the sidebar does not count. A confirmation names what it touches in its title and shows its picture, or an icon of the action.
- Every error state offers a way to recover (retry, or keep the input), and every truncated text carries its full `title`.

### Soft colours

Soft colours may be used, not only the full ones, on every page that wears the BookQu look: the owner portal, the admin portal, the sign-in pages and the public pages. They are the pale version of a colour that already has a meaning, and they keep that meaning.

| Soft colour | Token | Use it for | Text on it |
|---|---|---|---|
| Violet | `bq-primary-light` `#EEECFD`, edge `bq-primary-border` `#D6D1F9` | What is chosen, icon tiles, an area that invites to an action | `bq-primary` or ink |
| Teal | `bq-data-bg` `#CFEEE8`, `bq-data-soft` `#EAF6F4` | Confirmed bookings, filled hours, money received | `bq-data-text` or ink |
| Mint | `bq-success-bg` `#DDF3EF` | It worked, it is on | `bq-success` or ink |
| Cream | `bq-accent-bg`, `bq-warning-bg` `#FFF3DC` | "Now", "needs you", a warning | `bq-warning` or ink |
| Pink | `bq-danger-bg` `#FCE8ED` | Danger and errors only | `bq-danger` or ink |
| Sky | `bq-info-bg` `#E6F1FC` | Neutral information | `bq-info` or ink |
| Grey violet | `bq-surface-2` `#EEEEF6` | Past, closed or not available | `bq-text-muted` or ink |

- A soft colour may fill a whole band, panel, tile or table column, or sit behind text and icons. It is a surface, not a button: the main action stays solid violet.
- Take the token, never a new hex value. A new soft colour is added to `resources/css/shared/base.css` and to this table first.
- Beside each other, use at most three soft colours in one view, with paper or white between them. A page is not a rainbow.
- Colour never carries the message alone: a state also has a word or an icon.
- Text on every pair in the table reaches at least 4.5:1 (WCAG AA). Marigold, coral and the edge colours are not text colours.
- On a desktop the left half of the sign-in pages is solid violet, like the opening of the public home, with its sentence and picture centred. The picture shows what the form leads to and never contains something that looks like a button or a field.
- Fill flat. A gradient is allowed only when it draws something, such as the split of a bar, never as decoration.
- The public pages use soft colours more freely, as scenery (`docs/technical/domains/public-site.md`, "Look of the public pages"). The customer pages of a business do not use these tokens: their soft tints come from the colour of that business (`docs/technical/design/desain-a-sampul-imersif.md` §2).

## 10. Paths

### 10.1 Current paths

The path of each page is in §4 and in its contract (§8).

### 10.2 Old paths

Bookmarks of the former portal keep working.

| Old path | New | How |
|---|---|---|
| `/owner/programs` | `/owner/services` | Permanent GET redirect |
| `/owner/vouchers` | `/owner/promos` | Redirect |
| `/owner/settings/balance` | `/owner/payments?tab=saldo` | Redirect |
| `/owner/settings/payments`, `/owner/settings/payment-setting` | `/owner/payments` | Permanent GET redirects (D-016) |
| `/owner/settings/appearance`, `/owner/settings/assets`, `/owner/landing-page` | `/owner/booking-page` sections | Redirect |
| `/owner/schedule-report` | `/owner/analytics?tab=okupansi` | Redirect |
| `/owner/staff-resources` | `/owner/settings?tab=tim` | Redirect to Tim |
| `/owner/settings/integrations` | `/owner/settings?tab=integrasi` | Redirect |
| `/owner/settings/business` | `/owner/settings` | Permanent GET redirect |

## 11. Removed on purpose

Do not bring these back without a product decision.

| Removed | Reason |
|---|---|
| Payment gateway selection and stored Midtrans credentials | D-016. The credentials are deleted from storage, not only hidden |
| Staff as service providers in their old form (shifts, staff fields on services) | D-011. Bookable staff came back in a new form with D-032 (§8.6 Tab Staf) |
| Bulk price adjustment panel on the schedule page | No backend |
| Withdrawal form on the payment settings page | Replaced by the payout request in Pembayaran (§8.12) |
| Duplicate routes for one page | One path per page (§10.2) |
| "Salin URL" for images | Images are used through the picker (§8.9) |

## 12. When a trial or paid plan ends (D-002, amended by D-032)

The business continues on Basic from the moment the trial or paid period ends. Nothing is closed and nothing is deleted.

| Area | Behaviour |
|---|---|
| Every page of Basic | Works as usual, including walk-ins, new slots and the public booking page |
| Features above Basic | Shown with a lock and refused on the server; their content stays stored and returns with the plan |
| Services above 5, team accounts, staff above 1 | Kept. Services keep working, only adding is refused. Team accounts and extra staff are paused |
| Online bookings | 50 each calendar month. The owner is told at 40 and at 50; walk-ins never count |
| Public booking page | Carries the "Dibuat dengan BookQu" badge |
| Reminders | 7, 3 and 1 days before the end (in-app and email) |

Acceptance criteria:
- **AC-END-01:** After the end, every address above Basic is refused on the server, and every page of Basic keeps working.
- **AC-END-02:** The storefront keeps taking bookings within the monthly quota, and shows a neutral message once it is full.
- **AC-END-03:** Buying a plan again brings back every paused account, staff member and setting without re-entering anything.

## 13. When a page is done

A page is done when every acceptance criterion in its contract passes and `OwnerSidebarNavigationTest` matches §4. Open work is listed in `docs/work/ROADMAP.md`.

## 14. Changing this document

- A new page, tab, section or action starts here: add or change its contract, then build it.
- What a page offers is a product decision (Product Lead, through `product-decisions.md`). Where it sits and how it is built follows §3 (Tech Lead).
- Keep the contract fields of §8. Give every new acceptance criterion an ID (`AC-<PAGE>-NN`), and never reuse one.
