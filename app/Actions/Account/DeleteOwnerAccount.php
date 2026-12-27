<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Domain\Booking\BookingState;
use App\Domain\Payment\PaymentState;
use App\Domain\Payment\RefundRequestState;
use App\Domain\Payout\PayoutState;
use App\Models\Asset;
use App\Models\Booking;
use App\Models\OwnerPayout;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\RefundRequest;
use App\Models\Tenant;
use App\Models\User;
use App\Support\DateIs;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class DeleteOwnerAccount
{
    /** How long after an online payment closed its money may still arrive. */
    private const LATE_PAYMENT_HOURS = 24;

    /**
     * Delete owner account, associated tenant, assets, and storage files after confirmation.
     *
     * @throws ValidationException
     */
    public function execute(User $user, ?Tenant $tenant, string $confirmationInput): void
    {
        $expectedEmail = strtolower(trim($user->email));
        $expectedBusiness = strtolower(trim($tenant?->namabisnis ?? ''));
        $input = strtolower(trim($confirmationInput));

        if ($input === '' || ($input !== $expectedEmail && $input !== $expectedBusiness)) {
            throw ValidationException::withMessages([
                'confirm_account' => 'Konfirmasi tidak sesuai. Silakan ketikkan email akun ('.$user->email.') dengan benar untuk konfirmasi penghapusan.',
            ]);
        }

        DB::transaction(function () use ($user, $tenant) {
            // Payments, refunds and payouts move the balance under the tenant lock, so the money
            // checks read the locked row, not the model loaded with the request.
            $tenant = $tenant === null ? null : Tenant::whereKey($tenant->id)->lockForUpdate()->first();

            if ($tenant) {
                $this->assertNoOpenMoney($tenant);

                // Delete logo file
                if ($tenant->logo_path && ! str_starts_with($tenant->logo_path, 'http') && Storage::disk('public')->exists($tenant->logo_path)) {
                    Storage::disk('public')->delete($tenant->logo_path);
                }
                // Delete banner file
                if ($tenant->banner_path && ! str_starts_with($tenant->banner_path, 'http') && Storage::disk('public')->exists($tenant->banner_path)) {
                    Storage::disk('public')->delete($tenant->banner_path);
                }

                // Delete asset files
                $assets = Asset::where('idtenant', $tenant->id)->get();
                foreach ($assets as $asset) {
                    if ($asset->file_path && Storage::disk('public')->exists($asset->file_path)) {
                        Storage::disk('public')->delete($asset->file_path);
                    }
                }

                $tenant->delete();
            }

            $user->delete();
        });
    }

    /**
     * Deleting the tenant erases its payments, refunds and payouts, so nothing may still be owed
     * to the owner (BQ-122) or to a customer (BR-CORE-011), and no customer may still be expected or paying.
     *
     * @throws ValidationException
     */
    private function assertNoOpenMoney(Tenant $tenant): void
    {
        $balance = (float) $tenant->saldo_platform;
        $message = app(TenantContext::class)->run((int) $tenant->id, fn (): ?string => match (true) {
            $balance > 0 => 'Tarik saldo Anda terlebih dahulu sebelum menghapus akun.',
            $balance < 0 => 'Akun tidak dapat dihapus karena saldo minus. Hubungi admin BookQu.',
            OwnerPayout::query()
                ->where('idtenant', $tenant->id)
                ->whereIn('status', [PayoutState::PENDING, PayoutState::APPROVED])
                ->exists() => 'Masih ada pengajuan pencairan yang sedang diproses.',
            RefundRequest::query()
                ->where('idtenant', $tenant->id)
                ->where('status', RefundRequestState::Open->value)
                ->exists() => 'Masih ada permintaan refund yang belum diputuskan.',
            Refund::query()
                ->whereHas('payment', fn ($payment) => $payment->where('idtenant', $tenant->id))
                ->where('status', '!=', 'processed')
                ->exists() => 'Masih ada refund yang belum selesai ditransfer.',
            Booking::query()
                ->where('idtenant', $tenant->id)
                ->whereIn('status', [BookingState::STATUS_PENDING, BookingState::STATUS_PAID])
                ->where(DateIs::from('tanggalbooking', Carbon::today('Asia/Jakarta')->toDateString()))
                ->exists() => 'Masih ada booking hari ini atau nanti. Selesaikan atau batalkan dulu supaya pelanggan mendapat kabar.',
            // A provider link cannot be withdrawn (BQ-049): money may still arrive for an open payment, or
            // shortly after it closed, and needs its payment row to become a booking or a refund.
            Payment::query()
                ->where('idtenant', $tenant->id)
                ->where('tipe', PaymentState::TIPE_BOOKING)
                ->where('provider', '!=', 'manual')
                ->where(fn ($open) => $open->where('status', PaymentState::STATUS_PENDING)
                    ->orWhere(fn ($closed) => $closed->where('status', PaymentState::STATUS_GAGAL)
                        ->where('updated_at', '>', now()->subHours(self::LATE_PAYMENT_HOURS))))
                ->exists() => 'Ada pembayaran online pelanggan yang baru saja berjalan. Coba lagi '.self::LATE_PAYMENT_HOURS.' jam setelah pembayaran terakhir ditutup.',
            default => null,
        });

        if ($message !== null) {
            throw ValidationException::withMessages(['confirm_account' => $message]);
        }
    }
}
