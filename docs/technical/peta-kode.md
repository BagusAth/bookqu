# Peta kode

Untuk apa setiap folder, dan file mana yang dibuka untuk setiap fitur. Aturan lengkapnya ada di [architecture.md](architecture.md); halaman ini hanya penunjuk jalan.

## Cara membaca kode BookQu

Satu fitur dipecah menurut **jenis pekerjaannya**. Contoh saat pelanggan membuat booking:

| Urutan | Folder | Tugas | Contoh |
|---|---|---|---|
| 1 | `routes/` | Alamat halaman dan siapa yang menanganinya | [web.php](../../routes/web.php) |
| 2 | `app/Http/Middleware/` | Penjaga pintu: login, bisnis yang benar, paket | [TenantMiddleware](../../app/Http/Middleware/TenantMiddleware.php) |
| 3 | `app/Http/Requests/` | Memeriksa isian formulir | [CreateBookingRequest](../../app/Http/Requests/Booking/CreateBookingRequest.php) |
| 4 | `app/Http/Controllers/` | Menerima permintaan, memanggil Action, mengembalikan halaman | [BookingCheckoutController](../../app/Http/Controllers/Customer/BookingCheckoutController.php) |
| 5 | `app/Actions/` | **Mengerjakan prosesnya**, satu class per pekerjaan | [CreateBooking](../../app/Actions/Booking/CreateBooking.php) |
| 6 | `app/Domain/` | **Aturan bisnis**, ditulis sekali dan dipakai semua halaman | [BookingRules](../../app/Domain/Booking/BookingRules.php) |
| 7 | `app/Models/` | Tabel database | [Booking](../../app/Models/Booking.php) |
| 8 | `app/Infrastructure/` | Layanan luar: SingaPay, Midtrans, Google Calendar | [PaymentGatewayManager](../../app/Infrastructure/Payments/PaymentGatewayManager.php) |
| 9 | `app/Jobs/`, `app/Mail/`, `app/Notifications/` | Email dan pemberitahuan di latar belakang | [SendManagementAccess](../../app/Jobs/SendManagementAccess.php) |
| 10 | `resources/views/` | Tampilan halaman | [checkout](../../resources/views/customer/booking/checkout.blade.php) |

Untuk memahami sebuah fitur, mulai dari `app/Actions/<Area>` dan `app/Domain/<Area>`. Folder lain hanya jalan masuk dan keluarnya.

## Fitur dan filenya

Controller ada di `app/Http/Controllers/`, tampilan di `resources/views/`.

### Portal owner (`/owner`)

| Menu | Controller | Action dan aturan | Tampilan | Penjelasan |
|---|---|---|---|---|
| Beranda | `Owner/OwnerDashboardController` | `Actions/Dashboard` | `owner/dashboard` | [insights](domains/insights.md) |
| Kalender | `Owner/OwnerCalendarController` | `Actions/Calendar` | `owner/calendar` | [schedule](domains/schedule.md) |
| Booking | `Owner/OwnerBookingController`, `Owner/BookingCancellationController`, booking mingguan di `Owner/OwnerRecurringBookingController` | `Actions/Booking`, `Domain/Booking` | `owner/bookings` | [booking](domains/booking.md) |
| Pelanggan | `Owner/OwnerCustomerController` | `Actions/Customer`, `Domain/Customer` | `owner/customers` | [customers-reviews](domains/customers-reviews.md) |
| Layanan dan kategori | `Owner/OwnerServiceController`, `Owner/OwnerCategoryController` | `Actions/Service`, `Actions/Category` | `owner/services` | [catalog](domains/catalog.md) |
| Tambahan (add-on) | `Owner/OwnerAdditionalItemController` | `Actions/AdditionalItem`, `Domain/Booking/BookingPricing` | `owner/services/add-ons` | [catalog](domains/catalog.md) |
| Staf (tab di Layanan) | `Owner/OwnerStaffController` | `Actions/Staff`, `Domain/Booking/StaffRoster` | `owner/staff` | [booking](domains/booking.md) |
| Unit | `Owner/OwnerUnitController` | `Actions/Unit` | `owner/units` | [booking](domains/booking.md) |
| Jam Buka & Harga | `Owner/OwnerScheduleController`, `Owner/OwnerPriceRuleController` | `Actions/Schedule`, `Domain/Schedule` | `owner/schedule` | [schedule](domains/schedule.md) |
| Halaman Booking | `Owner/OwnerBookingPageController` | `Actions/Tenant`, `Actions/Media` | `owner/booking-page` | [public-site](domains/public-site.md) |
| Promo | `Owner/OwnerVoucherController` | `Actions/Voucher`, `Domain/Booking/BookingPricing` | `owner/vouchers` | [booking](domains/booking.md) |
| Ulasan | `Owner/OwnerReviewController` | `Actions/Review` | `owner/reviews` | [customers-reviews](domains/customers-reviews.md) |
| Pembayaran dan pencairan | `Owner/OwnerBalanceController`, `Owner/OwnerPayoutAccountController`, `Owner/OwnerRefundController` | `Actions/Payout`, `Actions/Payment`, `Domain/Payout` | `owner/payments` | [balance-payout](domains/balance-payout.md) |
| Laporan | `Owner/OwnerAnalyticsController` | `Actions/Report` | `owner/analytics` | [insights](domains/insights.md) |
| Pengaturan | `Owner/OwnerSettingController`, `Owner/OwnerBookingPolicyController` | `Actions/Tenant`, `Actions/Account`, `Actions/Notifications`, `Actions/Owner` | `owner/settings` | [tenancy](domains/tenancy.md) |
| Tim dan peran | `Owner/OwnerTeamController` | `Actions/Team`, `Domain/Team` | `owner/settings/team` | [auth](domains/auth.md) |
| Integrasi, API, webhook | `Owner/OwnerIntegrationController`, `Owner/OwnerApiController` | `Actions/Integrations`, `Infrastructure/Integrations` | `owner/settings/integrations` | [integrations](domains/integrations.md) |
| Paket & Tagihan | `Owner/OwnerSubscriptionController`, `Owner/OwnerCheckoutController` | `Actions/Subscription`, `Domain/Subscription` | `owner/subscription` | [subscription](domains/subscription.md) |
| Notifikasi | `Owner/OwnerNotificationController` | `Domain/Notifications`, `app/Notifications` | `owner/notifications` | [notifications](domains/notifications.md) |

### Pelanggan (`/{nama-bisnis}`)

| Langkah | Controller | Action dan aturan | Tampilan |
|---|---|---|---|
| Halaman toko, pilih layanan | `Customer/BookingController` | `Actions/Tenant` | `customer/booking/service-selection` |
| Halaman depan bisnis di domain sendiri | `Customer/LandingPageController` | `Actions/Tenant/GetLandingPage`, `Domain/Landing` | `customer/landing` |
| Pilih jadwal | `Customer/BookingScheduleController` | `Actions/Schedule/GetAvailableSchedules` | `customer/booking/schedule-selection` |
| Isi data | `Customer/BookingCheckoutController` | `Actions/Booking/CreateBooking`, `QuoteBooking` | `customer/booking/checkout` |
| Bayar, invoice | `Customer/BookingPaymentController` | `Actions/Payment` | `customer/booking/payment` |
| Kelola, ubah jadwal, ajukan refund | `Customer/BookingManageController` | `Actions/CustomerAccess`, `Actions/Booking` | `customer/manage` |

### Lainnya

| Bagian | Controller | Action dan aturan | Penjelasan |
|---|---|---|---|
| Notifikasi dari SingaPay dan Midtrans | `Webhook/` | `Actions/Payment/ProcessSingaPayWebhook`, `ProcessMidtransWebhook`, `PaymentLifecycle` | [payment](domains/payment.md) |
| Daftar, masuk, lupa password | `Auth/` | `Actions/Auth`, `Actions/Auth/RegisterOwner` | [auth](domains/auth.md) |
| Admin platform: ringkasan, pencairan, refund, kode trial, early access, keamanan | `Admin/` | `Actions/Admin`, `Actions/Payment`, `Actions/Payout`, `Actions/Subscription` | [admin](domains/admin.md) |
| Halaman depan, demo, early access | `EarlyAccessController`, `PublicCountController`, `SitemapController` | `Actions/EarlyAccess`, `Actions/PublicSite`, `Domain/EarlyAccess`, `Domain/PublicSite`; tampilan di `public` dan `components/public` | [public-site](domains/public-site.md) |
| Pengingat sehari sebelum sesi | — | `Actions/Booking/RemindTomorrowSessions`, `Domain/Notifications/SessionReminder` | [notifications](domains/notifications.md) |
| Fitur yang bisa dimatikan darurat | — | `config/modules.php`, `Domain/Modules` | [staged-modules](domains/staged-modules.md) |
| Tugas terjadwal | `app/Console/Commands`, [routes/console.php](../../routes/console.php) | Memanggil Action | [operations](../operations/operations.md) §4 |

## Folder lain di `app/`

| Folder | Isi |
|---|---|
| `Policies/` | Siapa boleh melakukan apa. Banyak yang pendek karena logikanya ada di `TenantResourcePolicy` |
| `Contracts/` | Bentuk yang wajib diikuti setiap penyedia pembayaran dan integrasi |
| `Support/`, `Traits/` | Alat bantu dengan satu tugas jelas, misalnya format rupiah dan konteks bisnis |
| `Listeners/`, `Observers/` | Reaksi otomatis setelah sesuatu terjadi, misalnya mengirim webhook |
| `Providers/`, `Console/` | Pengaturan awal aplikasi dan perintah `php artisan` |

## Di luar `app/`

| Folder | Isi | Catatan |
|---|---|---|
| `config/` | Pengaturan. Isi paket ada di `plans.php`, menu owner di `owner-navigation.php` | Rahasia hanya di `.env` |
| `database/migrations/` | Riwayat perubahan database | Jangan mengubah atau menghapus file lama |
| `database/seeders/`, `factories/` | Data contoh dan data untuk tes | |
| `resources/views/components/` | Potongan tampilan yang dipakai ulang per role (`owner/`, `customer/`, `public/`) dan bersama (`ui/`, `shared/`) | `owner/` dan `customer/` punya README sendiri |
| `resources/css/`, `resources/js/` | Gaya dan perilaku halaman dipisah per role (`owner/`, `customer/`, `admin/`, `auth/`, `public/`, `shared/`), dibangun oleh Vite | Jalankan `npm run build` setelah menarik kode |
| `public/` | File yang langsung bisa dibuka browser | |
| `tests/` | Pengecekan otomatis. `Guardrails/` menjaga aturan arsitektur dan tautan dokumen | |
| `scripts/` | Skrip server: backup harian, uji pemulihan, penyiapan staging | Dijalankan di hosting, lihat [operations](../operations/operations.md) §6 |
| `lang/` | Pesan validasi berbahasa Indonesia | |
| `.github/` | CI, deploy, dan format PR | |
| `.ai/rules/` | Aturan per area kode untuk agent AI | |
| `.agents/`, `.claude/` | Panduan bawaan Laravel Boost untuk alat AI yang berbeda. Isinya sengaja sama | Jangan diedit manual |

## Istilah yang membingungkan

- **Program, Service, Layanan** adalah hal yang sama. Kode baru memakai `Service`, teks aplikasi memakai "Layanan", dan "Program" adalah nama lama.
- **Voucher dan Promo** juga sama: "Promo" di layar, `Voucher` di kode.
- Nama kolom lama berbahasa Indonesia dijelaskan di [glossary](../product/glossary.md).
