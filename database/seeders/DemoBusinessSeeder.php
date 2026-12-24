<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Team\CreateOwnerMembership;
use App\Domain\Booking\BookingSeats;
use App\Models\AdditionalItem;
use App\Models\Booking;
use App\Models\Category;
use App\Models\CustomerNote;
use App\Models\OpeningHour;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Review;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Staff;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Models\Voucher;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Example businesses of different kinds next to Brama (studio): a sports court, a barbershop and a class studio.
 * Every account uses the password `password`. A business that already exists is left alone, so the seeder can
 * run on a filled local database without touching other data.
 */
class DemoBusinessSeeder extends Seeder
{
    private const PAST_DAYS = 150;

    private const FUTURE_DAYS = 14;

    /** Not real people: the 0800-0000 range is not a mobile number and example.test receives no mail. */
    private const CUSTOMERS = [
        'Andi Prasetyo', 'Bella Anggraini', 'Cahyo Nugroho', 'Dinda Maharani', 'Eko Wibowo', 'Farah Nabila', 'Galih Saputra',
        'Hana Pertiwi', 'Ivan Gunawan', 'Jihan Aulia', 'Kevin Santoso', 'Laras Ayu', 'Miko Ardiansyah', 'Nina Kartika',
        'Oscar Halim', 'Putri Amelia', 'Raka Firmansyah', 'Sinta Dewi', 'Teguh Hartono', 'Vina Oktaviani', 'Wahyu Kurniawan', 'Yuni Safitri',
    ];

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Data contoh tidak boleh dijalankan di production.');
        }

        $this->call(PlanSeeder::class);
        mt_srand(20261224);

        foreach ($this->businesses() as $business) {
            if (Tenant::where('slug', $business['tenant']['slug'])->exists()) {
                $this->command?->warn($business['tenant']['namabisnis'].' sudah ada, dilewati.');

                continue;
            }
            DB::transaction(fn () => $this->seedBusiness($business));
            $this->command?->info($business['tenant']['namabisnis'].' selesai dibuat.');
        }
    }

    /** @param array<string, mixed> $business */
    private function seedBusiness(array $business): void
    {
        $owner = User::updateOrCreate(['email' => $business['owner']['email']], [
            'namalengkap' => $business['owner']['name'],
            'password' => 'password',
            'nomorhp' => $business['tenant']['nomorhp'],
            'role' => 'owner',
            'email_verified_at' => now(),
        ]);

        $openedAt = CarbonImmutable::today()->subDays(self::PAST_DAYS + 10);
        $tenant = new Tenant;
        $tenant->forceFill($business['tenant'] + [
            'iduser' => $owner->id, 'payment_mode' => 'platform', 'button_style' => 'rounded-xl', 'card_style' => 'modern',
            'cancel_before_hours' => 24, 'reschedule_before_hours' => 12, 'created_at' => $openedAt, 'updated_at' => $openedAt,
        ])->save();
        app(CreateOwnerMembership::class)->execute($tenant);

        app(TenantContext::class)->run((int) $tenant->id, function () use ($tenant, $business): void {
            Subscription::create([
                'idtenant' => $tenant->id, 'idplan' => Plan::where('namapaket', $business['plan'])->value('id'), 'status' => 'active',
                'langganan_mulai' => now()->subMonths(4), 'langganan_berakhir' => now()->addMonths(2),
            ]);
            foreach ($business['hours'] as $day => [$opens, $closes]) {
                OpeningHour::create(['idtenant' => $tenant->id, 'day_of_week' => $day, 'opens_at' => $opens, 'closes_at' => $closes]);
            }

            $services = $this->seedCatalogue($tenant, $business);
            $this->seedBookings($tenant, $business, $services);
            $this->seedReviews($tenant, $business['reviews']);

            CustomerNote::create(['idtenant' => $tenant->id, 'customer_identifier' => $this->phone(0), 'notes' => $business['note']]);
            // The ledger total of these rows: only credited payments so far, no refunds or payouts.
            $tenant->forceFill(['saldo_platform' => Payment::where('idtenant', $tenant->id)->whereNotNull('balance_credited_at')->sum('jumlah')])->save();
        });
    }

    /**
     * @param  array<string, mixed>  $business
     * @return list<array{model: Service, demand: float, staff: list<int>}>
     */
    private function seedCatalogue(Tenant $tenant, array $business): array
    {
        $staffIds = [];
        foreach ($business['staff'] as $position => $name) {
            $staffIds[] = (int) Staff::create(['idtenant' => $tenant->id, 'name' => $name, 'is_active' => true, 'position' => $position])->id;
        }

        $services = [];
        $categories = [];
        foreach ($business['services'] as $row) {
            $categories[$row['category']] ??= Category::create([
                'idtenant' => $tenant->id, 'name' => $row['category'], 'slug' => Str::slug($row['category']),
                'color' => $business['tenant']['theme_color'], 'is_active' => true,
            ])->id;

            // A private slot takes one booking, or one per staff member who works in parallel.
            $capacity = $row['seats'] ?? max(1, count($staffIds));
            $service = Service::create([
                'idtenant' => $tenant->id, 'idcategory' => $categories[$row['category']], 'namalayanan' => $row['name'],
                'harga' => $row['price'], 'durasi' => $row['minutes'], 'deskripsi' => $row['description'],
                'satuan_harga' => $row['unit_price'] ?? 'sesi', 'satuan_durasi' => 'menit',
                'is_active' => true, 'is_popular' => $row['popular'] ?? false, 'auto_open_slots' => true,
                'booking_mode' => isset($row['seats']) ? 'shared' : 'private', 'kapasitas' => $capacity, 'max_people' => $row['people'] ?? null,
                'image_url' => 'https://placehold.co/1200x675/EEF2FF/382186?text='.urlencode($row['name']),
            ]);
            $service->staff()->sync($staffIds);
            if (isset($row['room'])) {
                Unit::create(['idtenant' => $tenant->id, 'name' => $row['room'], 'type' => 'Lapangan', 'kapasitas' => $row['people'] ?? 1, 'is_active' => true])
                    ->services()->sync([$service->id]);
            }
            $services[] = ['model' => $service, 'demand' => $row['demand'], 'staff' => $staffIds];
        }

        foreach ($business['addons'] as [$name, $price, $stock]) {
            AdditionalItem::create([
                'idtenant' => $tenant->id, 'name' => $name, 'price' => $price, 'stock' => $stock, 'is_unlimited' => $stock === null, 'is_active' => true,
            ])->services()->sync(array_map(fn (array $service): int => (int) $service['model']->id, $services));
        }
        Voucher::create([
            'idtenant' => $tenant->id, 'code' => $business['voucher'], 'discount_type' => 'percentage', 'discount_value' => 10, 'min_spending' => 50000,
            'max_discount' => 25000, 'usage_limit' => 100, 'used_count' => 0, 'start_date' => now()->subDays(7)->toDateString(),
            'end_date' => now()->addDays(60)->toDateString(), 'applicable_services' => 'all', 'is_active' => true,
        ]);

        return $services;
    }

    /**
     * Past days get only the slots that were booked; today and the coming days get every slot of the opening hours.
     *
     * @param  array<string, mixed>  $business
     * @param  list<array{model: Service, demand: float, staff: list<int>}>  $services
     */
    private function seedBookings(Tenant $tenant, array $business, array $services): void
    {
        $now = CarbonImmutable::now();
        for ($offset = -self::PAST_DAYS; $offset <= self::FUTURE_DAYS; $offset++) {
            $day = CarbonImmutable::today()->addDays($offset);
            if (! isset($business['hours'][$day->dayOfWeekIso])) {
                continue;
            }
            [$opens, $closes] = $business['hours'][$day->dayOfWeekIso];
            $closing = $day->setTimeFromTimeString($closes);
            // Fewer bookings long ago (the business grew) and far ahead (not booked yet).
            $season = $offset > 0 ? max(0.15, 0.8 - $offset * 0.06) : 0.55 - 0.4 * (-$offset / self::PAST_DAYS);
            $busy = [];

            foreach ($services as $service) {
                $minutes = (int) $service['model']->durasi;
                for ($start = $day->setTimeFromTimeString($opens); $start->addMinutes($minutes)->lte($closing); $start = $start->addMinutes($minutes)) {
                    $end = $start->addMinutes($minutes);
                    $rush = ($start->hour >= 16 ? 1.5 : 0.7) * ($day->isWeekend() ? 1.3 : 1.0);
                    $isBooked = mt_rand(1, 1000) <= 1000 * min(0.95, $service['demand'] * $season * $rush);
                    if (! $isBooked && $offset < 0) {
                        continue;
                    }
                    $schedule = Schedule::create([
                        'idtenant' => $tenant->id, 'idlayanan' => $service['model']->id, 'tanggal' => $day->toDateString(),
                        'jam_mulai' => $start->format('H:i'), 'jam_selesai' => $end->format('H:i'), 'status' => 'tersedia',
                    ]);
                    if (! $isBooked) {
                        continue;
                    }

                    $parties = $service['model']->booking_mode->value === 'shared' ? mt_rand(2, 6) : 1;
                    for ($party = 0; $party < $parties; $party++) {
                        $staffId = null;
                        if ($service['staff'] !== []) {
                            $free = array_values(array_filter($service['staff'], fn (int $id): bool => collect($busy[$id] ?? [])
                                ->every(fn (array $range): bool => $end->lte($range[0]) || $start->gte($range[1]))));
                            if ($free === []) {
                                break;
                            }
                            $staffId = $free[mt_rand(0, count($free) - 1)];
                            $busy[$staffId][] = [$start, $end];
                        }
                        $this->seedBooking($tenant, $service['model'], $schedule, $start, $end, $now, $staffId);
                    }
                }
            }
        }
    }

    private function seedBooking(Tenant $tenant, Service $service, Schedule $schedule, CarbonImmutable $start, CarbonImmutable $end, CarbonImmutable $now, ?int $staffId): void
    {
        $roll = mt_rand(1, 100);
        $status = match (true) {
            $end->lte($now) => $roll <= 86 ? 'completed' : ($roll <= 92 ? 'no_show' : 'cancelled'),
            $start->gt($now) && $roll <= 12 => 'pending',
            default => 'paid',
        };
        // Pay-on-site bookings are walk-ins; only online payments enter the BookQu balance.
        $isWalkIn = $status === 'pending' || mt_rand(1, 100) <= 25;
        $placedAt = $start->subHours($isWalkIn ? mt_rand(1, 20) : mt_rand(6, 96));
        $placedAt = $placedAt->gt($now) ? $now->subMinutes(mt_rand(5, 2000)) : $placedAt;
        $customer = mt_rand(0, count(self::CUSTOMERS) - 1);
        $people = $service->booking_mode->value === 'shared' ? mt_rand(1, 2) : 1;
        $identity = ['nama' => self::CUSTOMERS[$customer], 'hp' => $this->phone($customer), 'email' => Str::slug(self::CUSTOMERS[$customer], '.').'@example.test'];

        $payment = new Payment;
        $payment->forceFill([
            'idtenant' => $tenant->id, 'tipe' => 'booking', 'jumlah' => (float) $service->harga * $people,
            'status' => $status === 'pending' ? 'pending' : 'sukses',
            'metode' => $isWalkIn ? 'cash' : ['qris', 'qris', 'transfer_bank', 'ewallet'][mt_rand(0, 3)],
            'provider' => $isWalkIn ? 'manual' : 'singapay',
            'order_id' => ($isWalkIn ? 'WLK-' : 'DEMO-').strtoupper(Str::random(10)),
            'expired_at' => $status === 'pending' ? $end : null,
            'nama_pembayar' => $identity['nama'], 'email_pembayar' => $identity['email'], 'hp_pembayar' => $identity['hp'],
            'balance_credited_at' => $isWalkIn ? null : $placedAt, 'created_at' => $placedAt, 'updated_at' => $placedAt,
        ])->save();

        $booking = new Booking;
        $booking->forceFill([
            'idtenant' => $tenant->id, 'idlayanan' => $service->id, 'idschedule' => $schedule->id, 'idstaff' => $staffId,
            'namapelanggan' => $identity['nama'], 'nomorhp' => $identity['hp'], 'email' => $identity['email'],
            'tanggalbooking' => $start->toDateString(), 'jam' => $start->format('H:i'), 'peserta' => $people, 'status' => $status,
            'idpayment' => $payment->id, 'booking_code' => 'BKQ-'.$placedAt->format('Ymd').'-'.strtoupper(Str::random(8)),
            'created_at' => $placedAt, 'updated_at' => $placedAt,
        ])->save();
        // The model event places the seats too; this covers a run with model events muted.
        BookingSeats::place($booking);
        DB::table('payments')->where('id', $payment->id)->update(['idbooking' => $booking->id]);
    }

    /** @param list<array{0: int, 1: string, 2: ?string}> $reviews */
    private function seedReviews(Tenant $tenant, array $reviews): void
    {
        $completed = Booking::where('idtenant', $tenant->id)->where('status', 'completed')->latest('tanggalbooking')->latest('id')->take(count($reviews) * 3)->get();
        foreach ($reviews as $index => [$rating, $comment, $reply]) {
            $booking = $completed->get($index * 3);
            if ($booking === null) {
                return;
            }
            Review::create([
                'idtenant' => $tenant->id, 'idbooking' => $booking->id, 'rating' => $rating, 'komentar' => $comment,
                'balasan' => $reply, 'dibalas_pada' => $reply === null ? null : now()->subHours(3), 'is_hidden' => false,
            ]);
        }
    }

    private function phone(int $customer): string
    {
        return '08000000'.sprintf('%04d', $customer + 1);
    }

    /** @return list<array<string, mixed>> */
    private function businesses(): array
    {
        $everyDay = fn (string $opens, string $closes): array => array_fill_keys(range(1, 7), [$opens, $closes]);

        return [
            [
                'owner' => ['email' => 'lapangan@bookqu.test', 'name' => 'Rudi Hartanto'],
                'plan' => 'premium',
                'tenant' => [
                    'slug' => 'arena-juara', 'namabisnis' => 'Arena Juara Sport Center', 'jenisbisnis' => 'Sewa Lapangan',
                    'alamat' => 'Jl. Olahraga No. 12, Bandung', 'nomorhp' => '080000001001', 'theme_color' => 'emerald',
                    'deskripsi' => 'Sewa lapangan futsal, badminton, dan mini soccer per jam. Buka setiap hari sampai malam.',
                    'weekend_price_type' => 'multiplier', 'weekend_price_value' => 1.2,
                ],
                'hours' => $everyDay('08:00', '23:00'),
                'staff' => [],
                'services' => [
                    ['name' => 'Lapangan Futsal Vinyl', 'category' => 'Futsal', 'price' => 150000, 'minutes' => 60, 'unit_price' => 'jam', 'people' => 12, 'room' => 'Futsal 1', 'demand' => 0.38, 'popular' => true, 'description' => 'Lantai vinyl, lampu LED, bola dan rompi tersedia.'],
                    ['name' => 'Lapangan Badminton A', 'category' => 'Badminton', 'price' => 60000, 'minutes' => 60, 'unit_price' => 'jam', 'people' => 6, 'room' => 'Badminton A', 'demand' => 0.34, 'popular' => true, 'description' => 'Karpet standar pertandingan dengan ventilasi baik.'],
                    ['name' => 'Lapangan Badminton B', 'category' => 'Badminton', 'price' => 55000, 'minutes' => 60, 'unit_price' => 'jam', 'people' => 6, 'room' => 'Badminton B', 'demand' => 0.24, 'description' => 'Cocok untuk latihan rutin dan komunitas.'],
                    ['name' => 'Mini Soccer Rumput Sintetis', 'category' => 'Mini Soccer', 'price' => 450000, 'minutes' => 120, 'people' => 16, 'room' => 'Mini Soccer', 'demand' => 0.3, 'description' => 'Lapangan luar ruang untuk 7 lawan 7, satu sesi 2 jam.'],
                ],
                'addons' => [['Sewa raket', 15000, 10], ['Sewa sepatu futsal', 20000, 12], ['Air mineral 1 dus', 45000, null], ['Jasa wasit', 100000, 2]],
                'voucher' => 'JUARA10',
                'note' => 'Komunitas futsal kantor, main rutin setiap Kamis malam.',
                'reviews' => [
                    [5, 'Lapangannya bersih dan lampunya terang. Booking dari HP juga cepat.', 'Terima kasih, ditunggu main lagi!'],
                    [4, 'Vinylnya bagus, parkir agak penuh kalau malam minggu.', 'Terima kasih masukannya, area parkir sedang kami tambah.'],
                    [5, 'Langganan tiap minggu, harganya pas.', null],
                    [3, 'Ruang gantinya perlu dirapikan.', null],
                ],
            ],
            [
                'owner' => ['email' => 'cukur@bookqu.test', 'name' => 'Fajar Maulana'],
                'plan' => 'premium',
                'tenant' => [
                    'slug' => 'pangkas-rapi', 'namabisnis' => 'Pangkas Rapi Barbershop', 'jenisbisnis' => 'Barbershop',
                    'alamat' => 'Jl. Kaliurang Km 5 No. 21, Yogyakarta', 'nomorhp' => '080000001002', 'theme_color' => 'amber',
                    'deskripsi' => 'Barbershop dengan barber berpengalaman. Pilih barber dan jam, datang tanpa antre.',
                    'weekend_price_type' => 'none', 'weekend_price_value' => 0,
                ],
                // Closed on Mondays.
                'hours' => array_fill_keys(range(2, 7), ['10:00', '21:00']),
                'staff' => ['Bang Dedi', 'Bang Arul', 'Mas Bayu'],
                'services' => [
                    ['name' => 'Potong Rambut Dewasa', 'category' => 'Rambut', 'price' => 50000, 'minutes' => 30, 'demand' => 0.34, 'popular' => true, 'description' => 'Konsultasi model, potong, keramas, dan styling.'],
                    ['name' => 'Potong Rambut Anak', 'category' => 'Rambut', 'price' => 40000, 'minutes' => 30, 'demand' => 0.12, 'description' => 'Untuk anak di bawah 12 tahun.'],
                    ['name' => 'Potong + Cukur Jenggot', 'category' => 'Paket', 'price' => 80000, 'minutes' => 60, 'demand' => 0.25, 'popular' => true, 'description' => 'Potong rambut, rapikan jenggot, dan handuk hangat.'],
                    ['name' => 'Semir Rambut', 'category' => 'Perawatan', 'price' => 150000, 'minutes' => 60, 'demand' => 0.08, 'description' => 'Semir warna gelap atau warna fashion.'],
                ],
                'addons' => [['Pijat kepala dan bahu', 25000, null], ['Pomade 100 gr', 65000, 15]],
                'voucher' => 'RAPI10',
                'note' => 'Selalu pilih Bang Dedi, model fade rendah.',
                'reviews' => [
                    [5, 'Bang Dedi rapi banget fade-nya. Datang langsung dilayani.', 'Mantap, terima kasih!'],
                    [5, 'Anak saya yang biasanya rewel jadi anteng.', 'Senang mendengarnya, sampai jumpa lagi.'],
                    [4, 'Hasilnya bagus, ruang tunggunya agak sempit.', null],
                    [2, 'Mulainya telat 15 menit dari jam booking.', null],
                ],
            ],
            [
                'owner' => ['email' => 'yoga@bookqu.test', 'name' => 'Maya Larasati'],
                'plan' => 'basic-plus',
                'tenant' => [
                    'slug' => 'selaras-yoga', 'namabisnis' => 'Selaras Yoga & Pilates', 'jenisbisnis' => 'Kelas Olahraga',
                    'alamat' => 'Jl. Kemang Selatan No. 7, Jakarta Selatan', 'nomorhp' => '080000001003', 'theme_color' => 'rose',
                    'deskripsi' => 'Kelas yoga dan pilates kelompok kecil. Satu orang satu kursi, semua matras disediakan.',
                    'weekend_price_type' => 'none', 'weekend_price_value' => 0,
                ],
                'hours' => [1 => ['07:00', '20:00'], 2 => ['07:00', '20:00'], 3 => ['07:00', '20:00'], 4 => ['07:00', '20:00'], 5 => ['07:00', '20:00'], 6 => ['07:00', '14:00']],
                'staff' => [],
                'services' => [
                    ['name' => 'Kelas Hatha Yoga', 'category' => 'Yoga', 'price' => 85000, 'minutes' => 60, 'unit_price' => 'orang', 'seats' => 12, 'demand' => 0.15, 'popular' => true, 'description' => 'Gerakan dasar dan pernapasan, cocok untuk pemula.'],
                    ['name' => 'Kelas Vinyasa Flow', 'category' => 'Yoga', 'price' => 95000, 'minutes' => 60, 'unit_price' => 'orang', 'seats' => 12, 'demand' => 0.12, 'description' => 'Gerakan mengalir dengan tempo sedang.'],
                    ['name' => 'Pilates Mat', 'category' => 'Pilates', 'price' => 120000, 'minutes' => 60, 'unit_price' => 'orang', 'seats' => 12, 'demand' => 0.13, 'popular' => true, 'description' => 'Latihan inti tubuh dalam kelas kecil.'],
                ],
                'addons' => [['Sewa handuk', 10000, 20], ['Infused water', 15000, null]],
                'voucher' => 'SELARAS10',
                'note' => 'Pernah cedera lutut, minta variasi gerakan ringan.',
                'reviews' => [
                    [5, 'Instrukturnya sabar dan kelasnya tidak terlalu ramai.', 'Terima kasih, sampai bertemu di kelas berikutnya.'],
                    [5, 'Pilatesnya menantang tapi seru.', null],
                    [4, 'Studionya wangi dan bersih.', 'Terima kasih!'],
                ],
            ],
        ];
    }
}
