<?php

namespace App\Actions\Booking;

use App\Actions\Schedule\GetAvailableSchedules;
use App\Domain\Booking\BookingRules;
use App\Domain\Subscription\EntitlementRules;
use App\Domain\Subscription\SubscriptionUsage;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Support\DateIs;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class ValidateBookingDate
{
    public function __construct(private GetAvailableSchedules $availability) {}

    public function execute(Tenant $tenant, Service $service, mixed $date, bool $simulate = false, ?int $staffId = null): string
    {
        Validator::make(['tanggal' => $date], ['tanggal' => ['required', 'date_format:Y-m-d']])->validate();
        $selected = Carbon::parse($date, 'Asia/Jakarta');
        $min = Carbon::today('Asia/Jakarta');
        $maxDays = BookingRules::maximumAdvanceDays($tenant);
        if ($selected->lt($min) || $selected->gt($min->copy()->addDays($maxDays))) {
            throw ValidationException::withMessages(['tanggal' => "Tanggal yang dipilih di luar rentang pemesanan (hari ini sampai {$maxDays} hari ke depan)."]);
        }
        if ($simulate) {
            return $selected->toDateString();
        }
        $subscription = Subscription::currentFor((int) $tenant->id);
        if (! EntitlementRules::isUnlimitedBooking($subscription)) {
            $count = SubscriptionUsage::countOnlineBookings((int) $tenant->id, withHolds: true);
            $quota = EntitlementRules::canCreateBooking($subscription, $count, 1);
            if (! $quota['allowed']) {
                throw ValidationException::withMessages(['tanggal' => (string) $quota['message']]);
            }
        }
        $iso = $selected->toDateString();
        if (DB::table('owner_blocked_dates')->where('idtenant', $tenant->id)->where(DateIs::on('tanggal', $iso))->exists()) {
            throw ValidationException::withMessages(['tanggal' => 'Tanggal ini sedang ditutup oleh pemilik bisnis.']);
        }
        if ($this->availability->countAvailableSlotsOnDate($tenant, $service, $iso, $staffId) < 1) {
            throw ValidationException::withMessages(['tanggal' => 'Tanggal ini sudah penuh. Silakan pilih tanggal lain.']);
        }

        return $iso;
    }
}
