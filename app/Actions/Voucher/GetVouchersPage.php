<?php

declare(strict_types=1);

namespace App\Actions\Voucher;

use App\Actions\Booking\GetPromoFigures;
use App\Actions\Report\GetReport;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\Voucher;
use App\Support\DateIs;
use App\Support\ReportPeriod;
use App\Support\Rupiah;
use Carbon\Carbon;

/**
 * Prepares the Promo page (owner-portal.md §8.10): the promos of one tab as cards, the tab counts,
 * the promo figures and the quiet-hour suggestion. The view only renders what this returns.
 */
class GetVouchersPage
{
    private const DAY_NAMES = ['Sen' => 'Senin', 'Sel' => 'Selasa', 'Rab' => 'Rabu', 'Kam' => 'Kamis', 'Jum' => 'Jumat', 'Sab' => 'Sabtu', 'Min' => 'Minggu'];

    public function __construct(
        private GetPromoFigures $promoFigures,
        private GetReport $report,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function execute(Tenant $tenant, mixed $search, string $requestedTab): array
    {
        $today = Carbon::today()->toDateString();
        $promoTabs = ['active' => 'Aktif', 'scheduled' => 'Terjadwal', 'expired' => 'Berakhir', 'all' => 'Semua'];
        $tab = isset($promoTabs[$requestedTab]) ? $requestedTab : 'active';
        $allVouchers = Voucher::where('idtenant', $tenant->id);
        // A promo without quota left is refused at checkout, so it is not active: it stands with the ended ones.
        $hasQuota = fn ($query) => $query->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit');
        $active = (clone $allVouchers)->where('is_active', true)->where($hasQuota)
            ->where(fn ($query) => $query->whereNull('start_date')->orWhere(DateIs::until('start_date', $today)))
            ->where(fn ($query) => $query->whereNull('end_date')->orWhere(DateIs::from('end_date', $today)));
        $promoFigures = $this->promoFigures->execute($tenant) + ['active' => $active->count()];
        $scheduled = (clone $allVouchers)->where('is_active', true)->where($hasQuota)->where(DateIs::after('start_date', $today));
        $expired = (clone $allVouchers)->where(fn ($query) => $query->where(DateIs::before('end_date', $today))
            ->orWhere(fn ($usedUp) => $usedUp->where('is_active', true)->whereNotNull('usage_limit')->whereColumn('used_count', '>=', 'usage_limit')));
        $tabCounts = ['active' => (clone $active)->count(), 'scheduled' => (clone $scheduled)->count(), 'expired' => (clone $expired)->count(), 'all' => (clone $allVouchers)->count()];
        $vouchers = match ($tab) {
            'active' => $active,
            'scheduled' => $scheduled,
            'expired' => $expired,
            default => $allVouchers,
        };
        $vouchers = $vouchers
            ->when($search, function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%");
            })
            ->orderByDesc('created_at')
            ->get();

        $services = Service::where('idtenant', $tenant->id)
            ->orderBy('namalayanan')
            ->get();

        $promoRoute = 'owner.promos';
        $serviceNames = $services->pluck('namalayanan', 'id');
        $shareUrl = $tenant->slug ? url('/'.$tenant->slug) : null;
        $cards = $vouchers->mapWithKeys(function (Voucher $promo) use ($today, $serviceNames, $shareUrl): array {
            $services = $promo->applicable_services;
            $card = [
                'state' => match (true) {
                    $promo->end_date !== null && Carbon::parse($promo->end_date)->toDateString() < $today => 'Berakhir',
                    ! $promo->is_active => 'Nonaktif',
                    $promo->isUsedUp() => 'Kuota habis',
                    $promo->start_date !== null && Carbon::parse($promo->start_date)->toDateString() > $today => 'Terjadwal',
                    default => 'Aktif',
                },
                'services' => ! $services || $services === 'all' ? 'Semua layanan' : collect(explode(',', $services))
                    ->map(fn (string $id): string => $serviceNames->get((int) $id, 'Layanan dihapus'))->implode(', '),
                'value' => $promo->discount_type === 'percentage'
                    ? rtrim(rtrim(number_format((float) $promo->discount_value, 2, ',', '.'), '0'), ',').'%'
                    : Rupiah::format($promo->discount_value),
                'period' => match (true) {
                    $promo->start_date !== null && $promo->end_date !== null => self::dates(Carbon::parse($promo->start_date), Carbon::parse($promo->end_date)),
                    $promo->end_date !== null => 'Sampai '.Carbon::parse($promo->end_date)->locale('id')->translatedFormat('j M Y'),
                    default => 'Tanpa batas waktu',
                },
                'used' => number_format((int) $promo->used_count, 0, ',', '.'),
                'quota' => $promo->usage_limit > 0 ? number_format((int) $promo->usage_limit, 0, ',', '.') : null,
                'almostOut' => $promo->usage_limit > 0 && $promo->used_count >= $promo->usage_limit * 0.9,
                'limits' => $promo->quietHoursLabel(),
                'terms' => self::terms($promo),
            ];

            return [$promo->id => $card + ['share' => self::shareText($promo, $card, $shareUrl)]];
        });

        // Quiet-hour suggestion (D-026, prototype "Promo untuk jam sepi"): the quietest day and hour of the last 30 days.
        $quiet = $tab === 'active' ? $this->quietest($tenant) : null;

        return compact('vouchers', 'services', 'search', 'promoRoute', 'promoTabs', 'tab', 'tabCounts', 'promoFigures', 'cards', 'quiet');
    }

    /** The first and last day, with both years when they differ. */
    private static function dates(Carbon $start, Carbon $end): string
    {
        return $start->locale('id')->translatedFormat($start->isSameYear($end) ? 'j M' : 'j M Y').' – '.$end->locale('id')->translatedFormat('j M Y');
    }

    /** The minimum spending and the largest cut in words, or null when the promo has neither. */
    private static function terms(Voucher $promo): ?string
    {
        $capped = $promo->max_discount > 0 && ($promo->discount_type === 'percentage' || $promo->max_discount < $promo->discount_value);
        $terms = implode(', ', array_filter([
            $promo->min_spending > 0 ? 'minimal belanja '.Rupiah::format($promo->min_spending) : null,
            $capped ? 'potongan maksimal '.Rupiah::format($promo->max_discount) : null,
        ]));

        return $terms === '' ? null : ucfirst($terms);
    }

    /**
     * What the owner sends to customers: the code with every condition, so nobody is promised more than they get.
     *
     * @param  array{value: string, services: string, limits: ?string, terms: ?string}  $card
     */
    private static function shareText(Voucher $promo, array $card, ?string $shareUrl): string
    {
        return implode('. ', array_filter([
            'Pakai kode '.$promo->code.' untuk '.($promo->discount_type === 'percentage' ? 'diskon ' : 'potongan ').$card['value'],
            $card['terms'],
            $card['services'] === 'Semua layanan' ? null : 'Untuk '.$card['services'],
            $card['limits'] ? 'Hanya '.$card['limits'] : null,
            $promo->end_date ? 'Berlaku sampai '.Carbon::parse($promo->end_date)->locale('id')->translatedFormat('j M Y') : null,
            $shareUrl ? 'Pesan di '.$shareUrl : null,
        ]));
    }

    /** @return array{day: string, dayName: string, hour: string}|null the quietest day and hour of the last 30 days */
    public function quietest(Tenant $tenant): ?array
    {
        $period = ReportPeriod::fromQuery(['periode' => 'kustom', 'dari' => Carbon::today()->subDays(29)->toDateString(), 'sampai' => Carbon::today()->toDateString()]);
        $occupancy = $this->report->execute($tenant, $period, 'okupansi')['occupancy'] ?? null;

        return ($occupancy['quietestDay'] ?? null) !== null ? ['day' => (string) $occupancy['quietestDay'], 'dayName' => self::DAY_NAMES[$occupancy['quietestDay']], 'hour' => (string) $occupancy['quietestHour']] : null;
    }
}
