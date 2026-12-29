# Tugas selesai

Satu baris per tugas yang sudah ditutup. Kode, tes dan dokumen menyebut nomor `BQ-NNN`; cari artinya di sini. Rencana dan bukti lengkap tiap tugas sampai 22 Des 2026 disimpan di Git tag `archive/docs-2026-12`:

```bash
git ls-tree -r --name-only archive/docs-2026-12 docs/work/done | grep BQ-001
git show archive/docs-2026-12:docs/work/done/BQ-001-order-id-exposes-management-links.md
```

Tugas yang ditutup setelah itu: ambil dari riwayat Git, `git log --oneline -- "docs/work/BQ-NNN-*"`.

| ID | Judul | Jenis | Domain | Hasil |
|---|---|---|---|---|
| BQ-000 | Phase 1 — working foundation (documentation and workflow) and its decision log | docs | — | selesai |
| BQ-001 | Implement the Management link module and protect storefront access | bug-fix | customer-access | selesai |
| BQ-002 | Require authorization to cancel a pending payment and cancel it at the gateway | bug-fix | payment | selesai |
| BQ-003 | Reconcile late payment success and verify expiry with every provider | bug-fix | payment | selesai |
| BQ-004 | Encrypt tenant gateway credentials and stop caching full tenant rows | improvement | tenancy | selesai |
| BQ-005 | Never show internal exception messages to customers | bug-fix | booking | selesai |
| BQ-006 | Make the subscription middleware fail closed | bug-fix | subscription | selesai |
| BQ-007 | Rate limit login, registration and public endpoints | improvement | auth | selesai |
| BQ-008 | Disable Tier 3 modules on the server, not only in navigation | improvement | staged-modules | selesai |
| BQ-009 | Audit every withoutGlobalScope(s) usage | improvement | tenancy | selesai |
| BQ-010 | Restrict booking:generate-test-token to local and testing | improvement | customer-access | selesai |
| BQ-011 | Prevent tenant slugs that collide with application routes | bug-fix | tenancy | selesai |
| BQ-012 | Use one occupancy and availability definition everywhere | refactor | schedule | selesai |
| BQ-013 | Send mail and notifications through the queue after commit | improvement | notifications | selesai |
| BQ-014 | Record on-site payment when the owner completes a pending booking | product-change | booking | selesai |
| BQ-015 | Define and implement platform balance crediting and payout processing | product-change | balance-payout | selesai |
| BQ-016 | Align schedule status values with the database enum | bug-fix | schedule | selesai |
| BQ-018 | Deploy only after CI passes and back up the database before migrating | ops | — | selesai |
| BQ-023 | Run integrity tests on MySQL in CI | improvement | booking | selesai |
| BQ-024 | Add formatting, dependency and documentation checks to CI | improvement | — | selesai |
| BQ-025 | Enforce architecture rules with tests | improvement | — | selesai |
| BQ-026 | Introduce Larastan with a baseline | improvement | — | selesai |
| BQ-027 | Decide the branch strategy and clean up old branches | ops | — | selesai |
| BQ-028 | Phase 2: architecture decision package | docs | — | selesai |
| BQ-029 | Decompose Customer/BookingController | refactor | booking | selesai |
| BQ-030 | Decompose Customer/BookingManageController | refactor | customer-access | selesai |
| BQ-031 | Introduce Laravel Policies for owner resources | refactor | tenancy | ditolak/digabung |
| BQ-032 | Implement the Provider outcome intake (ADR-0007) | refactor | payment | selesai |
| BQ-033 | Route all entitlement checks through EntitlementRules | refactor | subscription | ditolak/digabung |
| BQ-034 | Remove queries from Blade and decompose large views | refactor | insights | selesai |
| BQ-035 | Clean up duplicate routes and main-domain detection | refactor | tenancy | selesai |
| BQ-036 | Execute the legacy naming strategy | refactor | — | ditolak/digabung |
| BQ-037 | Remove dead code | refactor | notifications | selesai |
| BQ-038 | Define the platform admin scope | product-change | admin | ditolak/digabung |
| BQ-039 | Verify and triage the 2026-10 defect audit | improvement | — | selesai |
| BQ-040 | Tombol "Lupa Password?" pada Login Mengarah ke `#` (Dead Link) | bug-fix | auth | selesai |
| BQ-041 | Jebakan Redirect Loop pada Tombol "Masuk ke Dashboard Bisnis | bug-fix | public-site | selesai |
| BQ-042 | Ketiadaan Proteksi CSRF & Token Expired Handling pada Tombol Logout di Notice Verifikasi | bug-fix | auth | selesai |
| BQ-043 | Crash Global Alpine.js Akibat Karakter Kutip pada Flash Message Toast | bug-fix | catalog | selesai |
| BQ-044 | Tabrakan Delimiter Kutip `@click` pada Kartu Layanan, Kategori, dan Jadwal | bug-fix | catalog | selesai |
| BQ-045 | Relasi Staff & Sumber Daya Tidak Pernah Terlepas saat Checkbox Dikosongkan (Relationship Desync) | bug-fix | staged-modules | selesai |
| BQ-046 | Calendar Redirect Trap: Menghapus Slot Waktu Melemparkan Owner Keluar dari Kalender | bug-fix | insights | selesai |
| BQ-047 | Seluruh Rute Form Submission & Navigasi Rusak Total pada Custom Domain | bug-fix | tenancy | selesai |
| BQ-048 | JavaScript TDZ ReferenceError Mematikan Seluruh Interaksi Halaman Pembayaran | bug-fix | payment | selesai |
| BQ-049 | Pembatalan Booking Tanpa Membatalkan Transaksi Gateway (Zombie Debits) | bug-fix | payment | selesai |
| BQ-050 | Pengiriman Email Sinkronik Memperlambat Webhook dan Menimbulkan Pantulan Invoice Prematur | bug-fix | notifications | selesai |
| BQ-051 | Polling Status Mengalami Runaway Loop Tanpa Exponential Backoff | bug-fix | payment | selesai |
| BQ-052 | Kebocoran Token Rahasia pada Google Calendar & Teks Berbagi WhatsApp | bug-fix | customer-access | selesai |
| BQ-053 | Fatal Token Scope Mismatch pada Aksi Reschedule & Batal di Portal Payment Group | bug-fix | customer-access | selesai |
| BQ-054 | Mismatch Total 6 Atribut Payload `$bookingData` Merusak Modal Reschedule Owner | bug-fix | booking | selesai |
| BQ-055 | Input Tanggal pada Modal Reschedule Owner Tidak Memiliki Atribut `name="tanggal"` | bug-fix | booking | selesai |
| BQ-056 | Bahaya Fatal Crash HTTP 500 (`Attempt to read property on null`) pada Tabel Owner | bug-fix | booking | selesai |
| BQ-057 | Ketiadaan Total Komponen Walk-in Modal pada Halaman Bookings Management | bug-fix | booking | ditolak/digabung |
| BQ-058 | Karakter Kutip pada Nama Bisnis Menyebabkan Crash Total JavaScript di Halaman Settings | bug-fix | tenancy | selesai |
| BQ-059 | Kolom Isi Ulasan Pelanggan Blank / Kosong Melompong pada Seluruh Halaman Ulasan | bug-fix | customers-reviews | selesai |
| BQ-060 | Fatal Error Potensial `Attempt to read property "email" on null` pada Modal Hapus Akun | bug-fix | auth | selesai |
| BQ-061 | Audit stage 1 P1-P3 defects (Guest Public Pages, Landing Page, Legal, Auth & Owner Onboarding) | bug-fix | auth | selesai |
| BQ-062 | Audit stage 2 P1-P3 defects (Owner Core Operations: Services, Kategori, Jadwal & Kalender Interaktif) | bug-fix | catalog | selesai |
| BQ-063 | Audit stage 3 P1-P3 defects (Customer Booking Journey: Storefront & 6-Langkah Reservasi hingga Checkout) | bug-fix | booking | selesai |
| BQ-064 | Audit stage 4 P1-P3 defects (Payment Gateway, Webhooks, Halaman Pembayaran & Expiry Engine) | bug-fix | payment | selesai |
| BQ-065 | Audit stage 5 P1-P3 defects (Customer Self-Service (Tanpa Akun) & Owner Booking Operations) | bug-fix | customer-access | selesai |
| BQ-066 | Audit stage 6 P1-P3 defects (CRM Pelanggan, Moderasi Ulasan, Billing Langganan & Pengaturan Akun) | bug-fix | customers-reviews | selesai |
| BQ-067 | Implement the Payment lifecycle module (ADR-0004) | refactor | payment | selesai |
| BQ-068 | Owner marking one slot paid splits a multi-slot payment group | bug-fix | booking | selesai |
| BQ-069 | Blocked dates are not enforced when creating or rescheduling a booking | bug-fix | schedule | selesai |
| BQ-070 | Owner checkout callback would trust the browser's payment result | bug-fix | subscription | selesai |
| BQ-071 | Derive slot hold, expiry sweep and links from one payment deadline | refactor | payment | selesai |
| BQ-072 | Update build tooling with npm security advisories | improvement | — | selesai |
| BQ-073 | Run the integrity suite on the production database engine | ops | — | selesai |
| BQ-076 | SingaPay success never reaches local/dev; add a webhook simulator | bug-fix | payment | selesai |
| BQ-077 | Redact raw exception diagnostics outside booking checkout | bug-fix | notifications | selesai |
| BQ-078 | Log SingaPay's safe rejection reason again | bug-fix | payment | selesai |
| BQ-079 | Decide and finish the tenant-owned Midtrans payment mode | bug-fix | payment | selesai |
| BQ-080 | Owner subscription and checkout UI revisions | bug-fix | subscription | selesai |
| BQ-081 | Resolve optional email mismatch in walk-in creation | bug-fix | booking | selesai |
| BQ-082 | Post-launch polish from the 2026-10 audit (P2/P3) | improvement | booking | ditolak/digabung |
| BQ-083 | Harden the storefront booking flow (stale pages, multi-tab, feedback) | bug-fix | booking | selesai |
| BQ-084 | Port the approved three-step booking schedule from new-ui | feature | booking | selesai |
| BQ-085 | Role-based decisions, integration branch and documentation refresh | docs | — | selesai |
| BQ-086 | An expired trial or subscription keeps Pro limits and the Pro badge | bug-fix | subscription | selesai |
| BQ-087 | Lock owner booking actions while an online payment is open, and never ignore a double payment | bug-fix | payment | selesai |
| BQ-088 | Make storefront checkout idempotent on the server | improvement | booking | selesai |
| BQ-089 | Dashboard live refresh renders customer names as HTML | bug-fix | insights | selesai |
| BQ-090 | Make the owner sidebar, topbar and layout light | improvement | notifications | ditolak/digabung |
| BQ-091 | One navigation model for the owner sidebar, breadcrumb and topbar | improvement | staged-modules | ditolak/digabung |
| BQ-092 | Owner UI foundations - one palette, shared components, no decorative noise | improvement | insights | ditolak/digabung |
| BQ-093 | Owner UI copy in Indonesian with one vocabulary and no redundant text | improvement | insights | ditolak/digabung |
| BQ-094 | Owner dashboard shows truncated, unsigned and misleading figures | bug-fix | insights | ditolak/digabung |
| BQ-095 | Owner bookings page shows the wrong amount and payment state | bug-fix | booking | ditolak/digabung |
| BQ-096 | Calendar and schedule pages - cramped grids, fake pricing panel, occupancy decided in Blade | bug-fix | schedule | ditolak/digabung |
| BQ-097 | Remove non-functional controls and hidden-module remnants from released owner pages | bug-fix | staged-modules | ditolak/digabung |
| BQ-098 | Changing the owner's email or password does not ask for the current password | bug-fix | auth | selesai |
| BQ-099 | Broken category filter link, hidden service card actions, and native alerts in service modals | bug-fix | catalog | ditolak/digabung |
| BQ-100 | Customer CRM identifier in Alpine, unescaped search, mobile card view, and drawer form state | improvement | customers-reviews | ditolak/digabung |
| BQ-101 | Reviews uncapped memory load, unescaped search interpolation, and reply modal governance | bug-fix | customers-reviews | ditolak/digabung |
| BQ-102 | Validate the redirect target of notification mark-as-read, and use the shared confirm dialog | bug-fix | notifications | ditolak/digabung |
| BQ-103 | Uncapped balance payout history and missing payout request double-submit protection | bug-fix | balance-payout | selesai |
| BQ-104 | Subscription checkout mobile layout order, invoice terminology, and Snap token interpolation | improvement | subscription | ditolak/digabung |
| BQ-105 | Hard-coded owner URLs and storefront links built outside CustomerBookingRoutes | improvement | tenancy | ditolak/digabung |
| BQ-106 | Owner dialog and drawer accessibility - role dialog, focus trapping, and keyboard dismissal | improvement | insights | ditolak/digabung |
| BQ-107 | Bulk schedule date range capping, past slot protection, and occupancy check on delete | bug-fix | schedule | selesai |
| BQ-108 | Conflict detection and notification when blocking dates with existing bookings | bug-fix | schedule | selesai |
| BQ-109 | Price discrepancy and payment adjustment on booking reschedule | bug-fix | booking | ditolak/digabung |
| BQ-110 | Renaming the business silently changes the slug and breaks old storefront links | improvement | tenancy | ditolak/digabung |
| BQ-111 | Analytics query aggregation optimization and CSV formula injection protection | improvement | insights | selesai |
| BQ-112 | Atomic owner registration transaction and asynchronous CSRF expiration handling | bug-fix | auth | selesai |
| BQ-113 | Prevent stale reschedule responses and reject a slot from another selected date | bug-fix | booking | selesai |
| BQ-114 | Keep existing booking times stable when the service duration changes | bug-fix | booking | selesai |
| BQ-115 | Align public and subscription feature promises with the released product | bug-fix | public-site | ditolak/digabung |
| BQ-116 | Show the actual cancellation and reschedule policy before checkout | bug-fix | booking | ditolak/digabung |
| BQ-117 | Prevent month navigation from skipping or repeating a calendar month | bug-fix | schedule | ditolak/digabung |
| BQ-118 | Keep Enter in storefront service search from submitting an empty booking form | bug-fix | booking | selesai |
| BQ-119 | Render landing plan prices from the same source as subscription checkout | bug-fix | public-site | ditolak/digabung |
| BQ-120 | Stop offering owner reschedule slots that the availability claim will refuse | bug-fix | schedule | selesai |
| BQ-121 | Keep customer invoices tied to the recorded charge after catalog price changes | bug-fix | booking | selesai |
| BQ-122 | Block owner account deletion with open balance or in-flight payouts | bug-fix | balance-payout | selesai |
| BQ-123 | Saved tenant payout bank accounts and destination selection | feature | balance-payout | selesai |
| BQ-124 | Comprehensive payout eligibility verification and withdrawal limits | feature | balance-payout | selesai |
| BQ-125 | Multi-step withdraw dialog, unified owner statuses, admin completion, and notifications | feature | balance-payout | selesai |
| BQ-126 | Write the specification and reference documents for the owner portal redesign, then audit the backlog | docs | staged-modules | selesai |
| BQ-127 | Fix payout account follow-ups found in the PR #31 audit | bug-fix | balance-payout | selesai |
| BQ-128 | Owner app shell: sidebar, top bar, bottom navigation and global search | feature | staged-modules | selesai |
| BQ-129 | Owner shared building blocks: page header, tabs, panels, walk-in form, dialogs | feature | insights | selesai |
| BQ-130 | Three server gates (module, plan, role) and one plan capability list | feature | staged-modules | selesai |
| BQ-131 | Tenant membership, role permission map and owner policies | feature | tenancy | selesai |
| BQ-132 | Layanan page with tabs Layanan and Kategori | feature | catalog | selesai |
| BQ-133 | Jam Buka & Harga: opening hours, price rules, closed dates and slots | feature | schedule | selesai |
| BQ-134 | Kalender: day, week and month views with walk-in and slot actions | feature | schedule | selesai |
| BQ-135 | Booking page with task tabs and the shared booking panel actions | feature | booking | selesai |
| BQ-136 | Beranda: today, needs action and the new owner guide | feature | insights | selesai |
| BQ-137 | Pelanggan: directory, quick filters and the customer panel | feature | customers-reviews | selesai |
| BQ-138 | Refund requests, owner decisions, business cancellation refunds and admin processing | feature | payment | selesai |
| BQ-139 | Ended trial or subscription: what keeps working, renewal rules and reminders | feature | subscription | selesai |
| BQ-140 | Reschedule price rules: customers same or cheaper, owners any slot with the difference recorded | feature | booking | selesai |
| BQ-141 | Pembayaran page: summary, transactions, balance and payouts, accounts, explanation | feature | balance-payout | selesai |
| BQ-142 | Halaman Booking: link, QR, promotion materials, appearance and media gallery | feature | public-site | selesai |
| BQ-143 | Ulasan page with tabs and suggested replies | feature | customers-reviews | selesai |
| BQ-144 | Pengaturan: Profil Bisnis, Kebijakan Booking, Notifikasi and Akun | feature | tenancy | selesai |
| BQ-145 | Paket & Tagihan, notification centre and Bantuan | feature | subscription | selesai |
| BQ-146 | Pengaturan → Tim: invitations, roles, revocation and the activity log | feature | tenancy | selesai |
| BQ-147 | Laporan: summary, revenue, occupancy, services and customers | feature | insights | selesai |
| BQ-148 | One booking pricing rule with a frozen price breakdown | feature | booking | selesai |
| BQ-149 | Promo page and promo codes in checkout | feature | booking | selesai |
| BQ-150 | Layanan → Add-on tab and add-ons in checkout | feature | catalog | selesai |
| BQ-151 | Booking seats and capacity per slot | feature | booking | selesai |
| BQ-152 | Unit page and unit conflicts across services | feature | booking | selesai |
| BQ-153 | No-show booking state | feature | booking | selesai |
| BQ-154 | Landing page and custom domain for Pro | feature | public-site | selesai |
| BQ-155 | Pengaturan → Integrasi: Google Calendar, Google Analytics, Meta Pixel | feature | tenancy | selesai |
| BQ-156 | API keys and signed webhooks for Pro | feature | tenancy | selesai |
| BQ-157 | Remove withdrawn modules, stored gateway credentials and duplicate paths | refactor | staged-modules | selesai |
| BQ-159 | Fix the SQLite rollback of the legacy payment token migration | bug-fix | payment | selesai |
| BQ-160 | Fix owner portal frontend defects and UX gaps found in the 2026-11-16 audit | improvement | tenancy | selesai |
| BQ-161 | Give the owner portal a visual design system and restyle every owner page | improvement | tenancy | selesai |
| BQ-162 | Rebuild the owner portal on the "Papan Jadwal" prototype | improvement | booking | selesai |
| BQ-163 | Isolate scheduled jobs and protect automatic completion boundaries | bug-fix | booking | selesai |
| BQ-164 | Bring every customer-facing page and email to the owner portal standard | improvement | public-site | selesai |
| BQ-165 | Rebuild the customer pages on design A and follow the owner's appearance settings | improvement | public-site | selesai |
| BQ-166 | Prepare authorized navigation and storefront error branding | improvement | public-site | selesai |
| BQ-170 | Harden password confirmation, subscription gates and payout processing data | improvement | auth | selesai |
| BQ-172 | Sign in and register with Google through Laravel Socialite | feature | auth | selesai |
| BQ-173 | Harden mailed links, scheduler locks, alerts and upload backups before the first release | bug-fix | auth | selesai |
| BQ-175 | Early access landing page, sign-up storage and admin list | feature | public-site | selesai |
| BQ-176 | Send baseline HTTP security headers on every response | improvement | tenancy | selesai |
| BQ-177 | Require two-factor authentication for platform admins | improvement | auth | selesai |
| BQ-178 | Make the repository small, grouped and easy to navigate | refactor | — | selesai |
| BQ-185 | Close early access sign-ups on a date set in the admin panel | feature | public-site | selesai |
| BQ-183 | Fix the defects found by an end-to-end check of released features | bug-fix | booking | selesai |
| BQ-180 | Let an owner invalidate a leaked customer link | feature | customer-access | selesai |
| BQ-184 | Apply the booking window to customer reschedules and keep availability fresh | bug-fix | booking | selesai |
| BQ-182 | Deliver owner notifications, open saved price rules and keep members in one business | bug-fix | tenancy | selesai |
| BQ-075 | Stop caching slot availability | refactor | schedule | selesai |
| BQ-188 | Answer malformed input clearly, name the service and amount in queued mail and isolate failing businesses | bug-fix | — | selesai |
| BQ-189 | Keep seats of a part-filled slot bookable under the booking window rules, and read slot dates of all services at once | bug-fix | booking, schedule | selesai |
| BQ-190 | Count bookings made before the business had staff when offering staff | bug-fix | booking | selesai |
| BQ-179 | Restore both build folders when a deploy is rolled back | ops | staged-modules | selesai |
| BQ-186 | Keep payment, refund and balance records consistent when slots, services, bookings and accounts change | bug-fix | payment | selesai |
| BQ-187 | Tidy sign-in, sessions, business domains, team invitations and owner mail | bug-fix | auth | selesai |
| BQ-193 | Make two-step verification optional for platform admins, switched on and off on the security page | product-change | auth | selesai |
| BQ-191 | Show closed days honestly, check phone numbers, open slots at once and label lapsed bookings the same everywhere | bug-fix | schedule | selesai |
| BQ-192 | Standardize repository naming, structure and per-role frontend bundles | refactor | — | selesai |
| BQ-195 | Give a business's own domain its landing page and keep booking on /booking | product-change | public-site | selesai |
| BQ-196 | Four landing page templates with an editor, draft and publish | product-change | public-site | selesai |
| BQ-197 | Keep pages fast and schedules fair when many customers use BookQu | improvement | booking | selesai |
| BQ-199 | Index the business lists and rewrite the queries that read whole tables | improvement | booking | selesai |
| BQ-200 | Let the database refuse duplicate slots and duplicate reviews | improvement | schedule | selesai |
| BQ-201 | Give customers rows of their own and payments one link to their bookings | improvement | customers-reviews | selesai |
| BQ-202 | Keep scheduled work within a minute, prune expired records and merge the sent-notice tables | improvement | payment | selesai |
| BQ-204 | Correct plan end dates and offer early access to existing accounts once | improvement | subscription | selesai |
| BQ-205 | Sign in with Google and with a password, managed in Pengaturan → Akun | improvement | auth | selesai |
| BQ-206 | Confirm a new email before it applies, limit password attempts per account and accept a team invitation with Google | improvement | auth | selesai |
| BQ-194 | Make hourly rentals (courts, studios) work without workarounds (D-037) | product-change | booking | selesai |
| BQ-207 | Remind customers by email one day before their session (D-039) | product-change | notifications | selesai |
| BQ-208 | New public home, demo and early access page, with a confirmation email and one way to start (D-033, D-039) | product-change | public-site | selesai |
| BQ-171 | Finish the audit polish items still open after the redesign (last two choices settled by D-040) | improvement | booking | selesai |
| BQ-209 | Take the fees of online payments off net revenue in Laporan, its exports and the weekly summary (D-040) | product-change | insights | selesai |
| BQ-210 | Match the privacy policy and the terms to today's features; approved by the Tech Lead and the Product Lead (D-040) | product-change | public-site | selesai |
| BQ-211 | Fix the findings of the pre-release check: ask the provider again about unclear payments, one spelling per phone number, small payouts, matching report figures, first opening hours and small screens (ADR-0027, D-041) | bug-fix | payment | selesai |
| BQ-212 | Redraw every owner page, form and dialog after approved proposals; slot and payout-account warnings move into "Perlu Anda" (D-043) | product-change | insights | selesai |
| BQ-213 | Show every service in the day and week calendar, one row each, and start the board of Beranda at the time now (D-044) | product-change | insights | selesai |
| BQ-214 | Fix the findings of the owner portal audit: refusals and forms in view, one word per booking state, bookings past their time to pay, promos without quota, keyboard and short screens (D-045) | bug-fix | booking | selesai |
| BQ-215 | New form for five owner views: class seats on the Slot tab, revenue per week on a phone, quiet hours, the calendar week on a phone, customer stamp cards (D-046) | feature | owner portal | selesai |
| BQ-216 | Redraw the customer pages from checkout to refund and every email after approved proposals; fix the findings of the customer audit; the customer gives the account for money that is owed and reads why the business cancelled; mails for late payment, received refund request and review (D-047) | product-change | customer | selesai |
| BQ-217 | Redraw the demo of the public pages after the real booking pages and owner portal: ten owner menus, five scenes, the bottom bar of the app on a phone (D-048) | product-change | public-site | selesai |
