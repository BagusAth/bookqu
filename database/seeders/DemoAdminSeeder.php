<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Payout\GetBalanceLedger;
use App\Actions\Team\CreateOwnerMembership;
use App\Domain\Payment\RefundRequestState;
use App\Domain\Payout\PayoutState;
use App\Models\Booking;
use App\Models\EarlyAccessSignup;
use App\Models\OwnerPayout;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Refund;
use App\Models\RefundRequest;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\TenantPayoutAccount;
use App\Models\TrialCode;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Example data for every /admin page: subscriptions in each state with their payments, payouts, refunds, early
 * access sign-ups and trial codes. Payouts and refunds belong to the DemoBusinessSeeder businesses only. Rows
 * that already exist are left alone.
 */
class DemoAdminSeeder extends Seeder
{
    /** Name, slug, type, plan (null = free Basic), subscription status, months of paid subscription. */
    private const SUBSCRIBERS = [
        ['Salon Cantika', 'salon-cantika', 'Salon', 'premium', 'active', 5],
        ['Klinik Gigi Senyum', 'klinik-gigi-senyum', 'Klinik', 'premium', 'active', 4],
        ['Cuci Mobil Kinclong', 'cuci-mobil-kinclong', 'Cuci Mobil', 'basic-plus', 'active', 3],
        ['Les Privat Pintar', 'les-privat-pintar', 'Kursus Privat', 'basic-plus', 'active', 2],
        ['Pet Grooming Manis', 'pet-grooming-manis', 'Pet Grooming', 'premium', 'trial', 0],
        ['Rental Kamera Fokus', 'rental-kamera-fokus', 'Rental', 'premium', 'trial', 0],
        ['Spa Teduh', 'spa-teduh', 'Spa', 'basic-plus', 'expired', 2],
        ['Bengkel Cepat', 'bengkel-cepat', 'Bengkel', null, null, 0],
    ];

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Data contoh tidak boleh dijalankan di production.');
        }

        $this->call(DemoBusinessSeeder::class);
        $admin = User::firstOrCreate(['email' => 'admin@bookqu.com'], [
            'namalengkap' => 'Admin BookQu', 'password' => 'password', 'nomorhp' => '080000000000', 'role' => 'admin', 'email_verified_at' => now(),
        ]);

        DB::transaction(function () use ($admin): void {
            $this->seedSubscribers();
            foreach (['arena-juara' => 'Rudi Hartanto', 'pangkas-rapi' => 'Fajar Maulana', 'selaras-yoga' => 'Maya Larasati'] as $slug => $holder) {
                $tenant = Tenant::where('slug', $slug)->firstOrFail();
                app(TenantContext::class)->run((int) $tenant->id, function () use ($tenant, $holder, $admin): void {
                    if (OwnerPayout::where('idtenant', $tenant->id)->exists()) {
                        return;
                    }
                    $this->seedSubscriptionPayments($tenant, (int) $tenant->subscription?->idplan, 5);
                    $this->seedRefunds($tenant);
                    $this->seedPayouts($tenant, $holder, $admin);
                    $tenant->forceFill(['saldo_platform' => app(GetBalanceLedger::class)->execute($tenant)['total']])->save();
                });
            }
            $this->seedEarlyAccess();
            $this->seedTrialCodes($admin);
        });

        $this->command?->info('Data contoh admin selesai dibuat.');
    }

    private function seedSubscribers(): void
    {
        foreach (self::SUBSCRIBERS as $index => [$name, $slug, $type, $plan, $status, $months]) {
            if (Tenant::where('slug', $slug)->exists()) {
                continue;
            }
            $phone = '08000000'.(2001 + $index);
            $joinedAt = now()->subMonths($months)->subDays(3 + $index);
            $owner = User::firstOrCreate(['email' => $slug.'@bookqu.test'], [
                'namalengkap' => 'Pemilik '.$name, 'password' => 'password', 'nomorhp' => $phone, 'role' => 'owner', 'email_verified_at' => now(),
            ]);
            $tenant = new Tenant;
            $tenant->forceFill([
                'iduser' => $owner->id, 'namabisnis' => $name, 'slug' => $slug, 'jenisbisnis' => $type, 'alamat' => 'Jl. Contoh No. '.($index + 1).', Jakarta',
                'nomorhp' => $phone, 'payment_mode' => 'platform', 'created_at' => $joinedAt, 'updated_at' => $joinedAt,
            ])->save();
            app(CreateOwnerMembership::class)->execute($tenant);
            if ($plan === null) {
                continue;
            }

            app(TenantContext::class)->run((int) $tenant->id, function () use ($tenant, $plan, $status, $months, $joinedAt): void {
                $planId = (int) Plan::where('namapaket', $plan)->value('id');
                Subscription::create([
                    'idtenant' => $tenant->id, 'idplan' => $planId, 'status' => $status,
                    'trial_berakhir' => $status === 'trial' ? now()->addDays(9) : null,
                    'langganan_mulai' => $status === 'trial' ? null : $joinedAt,
                    'langganan_berakhir' => match ($status) {
                        'active' => now()->addDays(20),
                        'expired' => now()->subDays(12),
                        default => null,
                    },
                ]);
                $this->seedSubscriptionPayments($tenant, $planId, $months, $status === 'expired' ? 1 : 0);
            });
        }
    }

    /** One paid invoice per month, ending `$monthsAgo` months ago. */
    private function seedSubscriptionPayments(Tenant $tenant, int $planId, int $months, int $monthsAgo = 0): void
    {
        for ($month = $monthsAgo; $month < $months + $monthsAgo; $month++) {
            $paidAt = $month === 0 ? now()->startOfMonth()->addHours(9) : now()->subMonthsNoOverflow($month)->startOfMonth()->addDays(4)->addHours(10);
            (new Payment)->forceFill([
                'idtenant' => $tenant->id, 'idplan' => $planId, 'tipe' => 'subscription', 'jumlah' => Plan::whereKey($planId)->value('hargabulanan'),
                'status' => 'sukses', 'metode' => 'qris', 'provider' => 'singapay', 'order_id' => 'DEMO-SUB-'.strtoupper(Str::random(10)),
                'created_at' => $paidAt, 'updated_at' => $paidAt,
            ])->save();
        }
    }

    /** Refunds of cancelled bookings that were paid online: waiting, transferred, failed, and one open request. */
    private function seedRefunds(Tenant $tenant): void
    {
        $bookings = Booking::with('payment')->where('idtenant', $tenant->id)->where('status', 'cancelled')
            ->whereHas('payment', fn ($payment) => $payment->whereNotNull('balance_credited_at')->where('status', 'sukses'))
            ->latest('tanggalbooking')->latest('id')->take(6)->get();

        foreach ($bookings as $index => $booking) {
            $status = ['pending', 'open', 'pending', 'processed', 'failed', 'processed'][$index];
            $requestedAt = now()->subDays($index * 2)->subHours(2);
            $state = match (true) {
                $status === 'open' => RefundRequestState::Open,
                $index === 3 => RefundRequestState::AcceptedHalf,
                default => RefundRequestState::AcceptedFull,
            };
            $request = new RefundRequest;
            $request->forceFill([
                'idtenant' => $tenant->id, 'idpayment' => $booking->idpayment, 'booking_id' => $booking->id, 'reason' => 'Berhalangan hadir, mohon dananya dikembalikan.',
                'bank_nama' => ['BCA', 'Mandiri', 'BRI'][$index % 3], 'nomor_rekening' => '000000'.sprintf('%04d', 1000 + $index), 'nama_pemilik_rekening' => $booking->namapelanggan,
                'status' => $state, 'decided_by' => $status === 'open' ? null : $tenant->iduser, 'decided_at' => $status === 'open' ? null : $requestedAt,
                'created_at' => $requestedAt, 'updated_at' => $requestedAt,
            ])->save();
            if ($status === 'open') {
                continue;
            }
            (new Refund)->forceFill([
                'cause' => 'customer_request', 'refund_request_id' => $request->id, 'booking_id' => $booking->id, 'payment_id' => $booking->idpayment,
                'jumlah' => $state->amount((float) $booking->payment->jumlah), 'status' => $status,
                'refund_reference' => $status === 'processed' ? 'DEMO-TRF-'.$tenant->id.$index : null,
                'catatan' => $status === 'failed' ? 'Nomor rekening tidak ditemukan oleh bank.' : null,
                'created_at' => $requestedAt, 'updated_at' => $requestedAt,
            ])->save();
        }
    }

    private function seedPayouts(Tenant $tenant, string $holder, User $admin): void
    {
        $account = TenantPayoutAccount::create([
            'idtenant' => $tenant->id, 'bank_kode' => '014', 'bank_nama' => 'BCA', 'nomor_rekening' => '000000'.sprintf('%04d', 9000 + $tenant->id),
            'nama_pemilik_rekening' => $holder, 'is_default' => true, 'changed_at' => now()->subMonths(3),
        ]);
        $balance = (float) $tenant->saldo_platform;

        // Share of the balance and age in days; every state the admin can filter on.
        foreach ([[PayoutState::SUCCESS, 0.30, 45], [PayoutState::REJECTED, 0.10, 30], [PayoutState::FAILED, 0.10, 20], [PayoutState::APPROVED, 0.10, 2], [PayoutState::PENDING, 0.15, 0]] as [$status, $share, $daysAgo]) {
            $requestedAt = now()->subDays($daysAgo)->subHour();
            $isApproved = in_array($status, [PayoutState::SUCCESS, PayoutState::FAILED, PayoutState::APPROVED], true);
            $isProcessed = ! in_array($status, [PayoutState::PENDING, PayoutState::APPROVED], true);
            (new OwnerPayout)->forceFill([
                'idtenant' => $tenant->id, 'request_key' => (string) Str::uuid(), 'payout_account_id' => $account->id, 'bank_kode' => $account->bank_kode,
                'bank_nama' => $account->bank_nama, 'nomor_rekening' => $account->nomor_rekening, 'nama_pemilik_rekening' => $holder,
                'jumlah' => floor($balance * $share / 10000) * 10000, 'status' => $status, 'requested_at' => $requestedAt,
                'approved_at' => $isApproved ? $requestedAt->copy()->addMinutes(20) : null, 'approved_by' => $isApproved ? $admin->id : null,
                'processed_at' => $isProcessed ? $requestedAt->copy()->addMinutes(40) : null, 'processed_by' => $isProcessed ? $admin->id : null,
                'rejection_reason' => match ($status) {
                    PayoutState::REJECTED => 'Nama pemilik rekening berbeda dengan pemilik bisnis.',
                    PayoutState::FAILED => 'Transfer dikembalikan oleh bank.',
                    default => null,
                },
                'transfer_reference' => $status === PayoutState::SUCCESS ? 'DEMO-WD-'.$tenant->id : null,
                'created_at' => $requestedAt, 'updated_at' => $requestedAt,
            ])->save();
        }
    }

    private function seedEarlyAccess(): void
    {
        $people = [
            ['Adit Permadi', 'Adit Barber', 'Barbershop'], ['Bunga Lestari', 'Bunga Nail Art', 'Salon'], ['Citra Ananda', 'Citra Photo', 'Studio foto'],
            ['Doni Saputra', 'Doni Futsal', 'Sewa lapangan'], ['Elsa Wulandari', 'Elsa Beauty', 'Salon'], ['Ferry Irawan', 'Klinik Ferry', 'Klinik'],
            ['Gina Rahma', 'Gina Private', 'Kursus privat'], ['Hadi Susanto', 'Hadi Garage', 'Bengkel'], ['Intan Permata', 'Intan Spa', 'Spa'],
            ['Johan Setia', 'Johan Padel', 'Sewa lapangan'], ['Kartika Sari', 'Kartika Studio', 'Studio foto'], ['Lutfi Hakim', 'Lutfi Drum School', 'Kursus privat'],
        ];
        foreach ($people as $index => [$name, $business, $type]) {
            $email = Str::slug($name, '.').'@example.test';
            if (EarlyAccessSignup::where('email', $email)->exists()) {
                continue;
            }
            $signedUpAt = now()->subDays($index * 2)->subMinutes(35);
            (new EarlyAccessSignup)->forceFill([
                'full_name' => $name, 'business_name' => $business, 'business_type' => $type, 'email' => $email,
                'whatsapp_number' => '08000000'.(3001 + $index), 'invited_at' => $index % 3 === 2 ? Carbon::parse($signedUpAt)->addDay() : null,
                'created_at' => $signedUpAt, 'updated_at' => $signedUpAt,
            ])->save();
        }
    }

    private function seedTrialCodes(User $admin): void
    {
        $codes = [
            ['DEMO-PREMIUM30', 30, 100, 12, now()->addMonths(2), null], ['DEMO-KOMUNITAS', 14, 25, 25, now()->addMonth(), null],
            ['DEMO-LAMA', 14, 50, 8, now()->subDays(10), null], ['DEMO-DIMATIKAN', 7, 20, 3, now()->addMonth(), now()->subDays(2)],
        ];
        foreach ($codes as [$code, $days, $maxUses, $used, $expiresAt, $disabledAt]) {
            if (TrialCode::where('code', $code)->exists()) {
                continue;
            }
            (new TrialCode)->forceFill([
                'code' => $code, 'trial_days' => $days, 'max_uses' => $maxUses, 'used_count' => $used, 'expires_at' => $expiresAt->copy()->endOfDay()->startOfSecond(),
                'disabled_at' => $disabledAt, 'created_by' => $admin->id,
            ])->save();
        }
    }
}
