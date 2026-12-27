<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Subscription\SubscriptionState;
use App\Http\Controllers\Controller;
use App\Models\EarlyAccessSignup;
use App\Models\OwnerPayout;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Subscription;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        // ── Statistik Global ──
        $totalTenant = Tenant::count();
        // Team accounts have the same user role as owners, so owners are counted from the businesses.
        $totalUser = Tenant::distinct()->count('iduser');
        $tenantStates = $this->subscriptionStates();
        $subscriptionCounts = array_merge(['active' => 0, 'trial' => 0, 'expired' => 0, 'none' => 0], $tenantStates->countBy()->all());

        // scope-bypass: platform admin aggregates pending payouts count
        $pendingPayoutCount = OwnerPayout::withoutGlobalScopes()->where('status', 'pending')->count();

        // Refunds waiting for the admin's transfer (FR-ADMIN-005); refunds carry no tenant scope.
        $pendingRefundCount = Refund::where('status', 'pending')->count();

        // Early access sign-ups (FR-ADMIN-006); platform data without a tenant.
        $earlyAccessTotal = EarlyAccessSignup::count();
        $earlyAccessLastWeek = EarlyAccessSignup::where('created_at', '>=', now()->subDays(7))->count();

        // ── Revenue platform dari langganan ──
        // scope-bypass: platform admin aggregates (role:admin route)
        $totalRevenuePlatform = Payment::withoutGlobalScopes()->where('tipe', 'subscription')
            ->where('status', 'sukses')
            ->sum('jumlah');

        // ── Daftar tenant terbaru ──
        $tenantTerbaru = Tenant::with('user')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        // ── Grafik revenue langganan 6 bulan ──
        $bulan = collect(range(5, 0))->map(fn (int $i): Carbon => Carbon::now()->startOfMonth()->subMonths($i));
        // scope-bypass: platform admin aggregates (role:admin route)
        $perBulan = Payment::withoutGlobalScopes()->where('tipe', 'subscription')
            ->where('status', 'sukses')
            ->where('created_at', '>=', $bulan->firstOrFail())
            ->toBase()->selectRaw('substr(created_at, 1, 7) AS bulan, SUM(jumlah) AS total')->groupBy('bulan')
            ->pluck('total', 'bulan');
        $labelBulan = $bulan->map(fn (Carbon $awal): string => $awal->translatedFormat('M'))->all();
        $revenuePerBulan = $bulan->map(fn (Carbon $awal): float => round((float) ($perBulan[$awal->format('Y-m')] ?? 0)))->all();
        $revenuebulanini = $perBulan[Carbon::now()->format('Y-m')] ?? 0;

        return view('admin.dashboard', compact(
            'totalTenant',
            'totalUser',
            'tenantStates',
            'subscriptionCounts',
            'pendingPayoutCount',
            'pendingRefundCount',
            'earlyAccessTotal',
            'earlyAccessLastWeek',
            'totalRevenuePlatform',
            'revenuebulanini',
            'tenantTerbaru',
            'labelBulan',
            'revenuePerBulan',
        ));
    }

    /**
     * One state per business: its latest subscription, read with its end date. Older subscriptions are history.
     *
     * @return Collection<int, string> tenant id => active, trial, expired or none
     */
    private function subscriptionStates(): Collection
    {
        // scope-bypass: platform admin aggregates (role:admin route)
        $latest = Subscription::withoutGlobalScopes()
            ->whereIn('id', Subscription::withoutGlobalScopes()->selectRaw('MAX(id)')->groupBy('idtenant'))
            ->get(['id', 'idtenant', 'status', 'trial_berakhir', 'langganan_berakhir'])->keyBy('idtenant');

        return Tenant::pluck('id')->mapWithKeys(fn (int $id): array => [$id => match (true) {
            ! $latest->has($id) => 'none',
            ! SubscriptionState::isActive($latest->get($id)) => 'expired',
            $latest->get($id)?->status === SubscriptionState::STATUS_TRIAL => 'trial',
            default => 'active',
        }]);
    }
}
