<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Actions\Payout\GetBalanceLedger;
use App\Models\Booking;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Database\Seeders\DemoAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    /** One test, because seeding the demo businesses takes several seconds. */
    public function test_demo_accounts_open_their_pages_and_a_second_run_adds_nothing(): void
    {
        $this->seed(DemoAdminSeeder::class);

        foreach (['lapangan' => 'arena-juara', 'cukur' => 'pangkas-rapi', 'yoga' => 'selaras-yoga'] as $account => $slug) {
            $tenant = Tenant::where('slug', $slug)->firstOrFail();
            $ledger = app(TenantContext::class)->run((int) $tenant->id, fn (): array => app(GetBalanceLedger::class)->execute($tenant));
            $this->assertGreaterThan(0, $ledger['total'], $slug);
            $this->assertSame($ledger['total'], (float) $tenant->saldo_platform, "{$slug} balance differs from its ledger");

            $owner = User::where('email', $account.'@bookqu.test')->firstOrFail();
            foreach (['owner.dashboard', 'owner.bookings', 'owner.payments'] as $page) {
                $this->actingAs($owner)->get(route($page))->assertOk();
            }
        }

        // Every booking holds its seats, so the seat index guards demo slots too.
        $this->assertSame(0, Booking::withoutGlobalScopes()->whereNotExists(fn ($seat) => $seat->selectRaw('1')->from('booking_seats')
            ->whereColumn('booking_seats.idbooking', 'bookings.id'))->count());

        $count = fn (): array => array_map(fn (string $table): int => DB::table($table)->count(),
            ['users', 'tenants', 'subscriptions', 'bookings', 'payments', 'refunds', 'owner_payouts', 'early_access_signups', 'trial_codes']);
        $before = $count();
        $this->seed(DemoAdminSeeder::class);
        $this->assertSame($before, $count());
    }
}
