<?php

declare(strict_types=1);

namespace Tests\Feature\Owner;

use App\Actions\Subscription\GetPlanMatrix;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\GivesPlan;
use Tests\TestCase;

/** Paket & Tagihan (owner-portal.md §8.15): the line of time and the table that compares the plans. */
class PlanOverviewTest extends TestCase
{
    use GivesPlan, RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-28 09:00:00', 'Asia/Jakarta'));
        $this->tenant = Tenant::factory()->create(['iduser' => User::factory()->create(['role' => 'owner', 'email_verified_at' => now()])->id]);
    }

    /** @return array<string, array{int, list<string>}> */
    public static function periods(): array
    {
        return [
            'last day' => [0, ['Hari ini']],
            'days in the last week' => [3, ['Hari ini', 'Sel', 'Rab', '31 Des']],
            'weeks in the last month' => [23, ['Hari ini', '4 Jan', '11 Jan', '20 Jan']],
            'months after that' => [181, ['Hari ini', 'Feb', 'Mar', 'Apr', 'Mei', '27 Jun']],
            'a year keeps at most five stops between the ends' => [365, ['Hari ini', 'Mar', 'Jun', 'Sep', '28 Des']],
        ];
    }

    /** @param list<string> $expected */
    #[DataProvider('periods')]
    public function test_the_timeline_runs_from_today_to_the_end_of_the_plan(int $days, array $expected): void
    {
        $this->givePlan($this->tenant)->update(['langganan_berakhir' => now()->addDays($days)->endOfDay()]);

        $page = $this->actingAs($this->tenant->user)->get(route('owner.subscription'))->assertOk();

        $line = $page->viewData('timeline');
        $this->assertSame($expected, array_column($line, 'label'));
        // Each stop stands at its share of the days, today at the start and the end of the plan at the edge.
        $this->assertSame($days === 0 ? [0.0] : [0.0, 100.0], $days === 0 ? array_column($line, 'at') : [$line[0]['at'], end($line)['at']]);
        if ($days === 23) {
            $this->assertSame([30.4, 60.9], [$line[1]['at'], $line[2]['at']]);
        }
    }

    public function test_the_matrix_follows_the_plan_list_and_hides_features_that_are_switched_off(): void
    {
        config(['plans.basic.limits.services' => 7, 'plans.basic.platform_fee' => 1500]);
        $rows = collect((new GetPlanMatrix)->execute())->pluck('cells', 'label');

        $this->assertSame(['basic' => '7', 'basic-plus' => 'Tanpa batas', 'premium' => 'Tanpa batas'], $rows['Layanan']);
        $this->assertSame('Rp1.500', $rows['Biaya BookQu per pembayaran online']['basic']);
        $this->assertSame(['basic' => false, 'basic-plus' => '2', 'premium' => 'Tanpa batas'], $rows['Akun Kasir']);
        $this->assertSame(['basic' => false, 'basic-plus' => true, 'premium' => true], $rows['Promo, tambahan, dan unit']);

        config(['modules.units' => 'hidden']);
        $this->assertNotContains('Promo, tambahan, dan unit', array_column((new GetPlanMatrix)->execute(), 'label'));
    }

    public function test_an_ended_plan_shows_the_free_plan_without_a_timeline(): void
    {
        $this->givePlan($this->tenant)->update(['langganan_berakhir' => now()->subDays(2)]);

        $page = $this->actingAs($this->tenant->user)->get(route('owner.subscription'))->assertOk()
            ->assertSee('Basic, gratis selamanya')->assertSee('50 booking online lagi');

        $this->assertSame([], $page->viewData('timeline'));
        $this->assertSame(1, Subscription::withoutGlobalScopes()->count());
    }
}
