<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EarlyAccessSignup;
use App\Models\OwnerPayout;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;

class AdminDashboardController extends Controller
{
    public function index()
    {
        // ── Statistik Global ──
        $totalTenant = Tenant::count();
        $totalUser = User::where('role', 'owner')->count();
        // scope-bypass: platform admin aggregates (role:admin route)
        $tenantTrial = Subscription::withoutGlobalScopes()->where('status', 'trial')->count();
        $tenantAktif = Subscription::withoutGlobalScopes()->where('status', 'active')->count();
        // scope-bypass: platform admin aggregates (role:admin route)
        $tenantExpired = Subscription::withoutGlobalScopes()->where('status', 'expired')->count();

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

        // scope-bypass: platform admin aggregates (role:admin route)
        $revenuebulanini = Payment::withoutGlobalScopes()->where('tipe', 'subscription')
            ->where('status', 'sukses')
            ->whereMonth('created_at', Carbon::now()->month)
            ->whereYear('created_at', Carbon::now()->year)
            ->sum('jumlah');

        // ── Daftar tenant terbaru ──
        $tenantTerbaru = Tenant::with(['user', 'subscriptions' => function ($q) {
            // scope-bypass: platform admin aggregates (role:admin route)
            $q->withoutGlobalScopes()->latest()->limit(1);
        }])
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        // ── Grafik revenue langganan 6 bulan ──
        $labelBulan = [];
        $revenuePerBulan = [];
        for ($i = 5; $i >= 0; $i--) {
            $awal = Carbon::now()->subMonths($i)->startOfMonth();
            $akhir = Carbon::now()->subMonths($i)->endOfMonth();
            $labelBulan[] = $awal->translatedFormat('M');
            // scope-bypass: platform admin aggregates (role:admin route)
            $revenuePerBulan[] = round(Payment::withoutGlobalScopes()->where('tipe', 'subscription')
                ->where('status', 'sukses')
                ->whereBetween('created_at', [$awal, $akhir])
                ->sum('jumlah'));
        }

        return view('admin.dashboard', compact(
            'totalTenant',
            'totalUser',
            'tenantTrial',
            'tenantAktif',
            'tenantExpired',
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
}
