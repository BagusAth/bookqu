<?php

declare(strict_types=1);

namespace App\Actions\Admin;

use App\Domain\PublicSite\PublicEvent;
use App\Domain\PublicSite\VisitSource;
use App\Models\EarlyAccessSignup;
use App\Models\PublicPageCount;
use App\Models\Tenant;
use App\Models\User;
use App\Support\DateIs;
use Carbon\CarbonImmutable;

/**
 * The way from the public pages to an account over the last 30 days, today included, for the platform admin.
 */
final class GetPublicVisitSummary
{
    public const DAYS = 30;

    /**
     * @return array{hasVisits: bool, steps: list<array{label: string, total: int}>, demoPage: int, sources: list<array{label: string, total: int}>}
     */
    public function execute(): array
    {
        $firstDay = CarbonImmutable::now('Asia/Jakarta')->subDays(self::DAYS - 1);

        // At most one row per event and source.
        $rows = PublicPageCount::query()->where(DateIs::from('day', $firstDay))
            ->toBase()->select('event', 'source')->selectRaw('SUM(total) AS amount')
            ->groupBy('event', 'source')->get();

        $count = fn (PublicEvent $event): int => (int) $rows->where('event', $event->value)->sum('amount');
        $visits = $rows->whereIn('event', array_column(PublicEvent::visits(), 'value'));

        return [
            'hasVisits' => $rows->isNotEmpty(),
            'steps' => [
                ['label' => 'Membuka halaman depan', 'total' => $count(PublicEvent::VisitHome)],
                ['label' => 'Mencoba demo', 'total' => $count(PublicEvent::DemoBooking)],
                ['label' => 'Membuka early access', 'total' => $count(PublicEvent::VisitEarlyAccess)],
                ['label' => 'Mendaftar early access', 'total' => EarlyAccessSignup::query()->where(DateIs::from('created_at', $firstDay))->count()],
                // Team members have the owner role too, so only users with a business of their own count.
                ['label' => 'Membuat akun', 'total' => User::query()->where('role', 'owner')->where(DateIs::from('created_at', $firstDay))
                    ->whereIn('id', Tenant::query()->select('iduser'))->count()],
            ],
            'demoPage' => $count(PublicEvent::VisitDemo),
            'sources' => collect(VisitSource::cases())
                ->map(fn (VisitSource $source): array => ['label' => $source->label(), 'total' => (int) $visits->where('source', $source->value)->sum('amount')])
                ->where('total', '>', 0)->sortByDesc('total')->values()->all(),
        ];
    }
}
