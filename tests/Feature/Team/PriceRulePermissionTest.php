<?php

namespace Tests\Feature\Team;

use App\Actions\Subscription\CreateTrialSubscription;
use App\Models\PeakHourRule;
use App\Models\Plan;
use App\Models\Service;
use App\Models\SpecialDatePrice;
use App\Models\Tenant;
use App\Models\TenantMember;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Routing\UrlRoutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Reflector;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** BQ-182: a Pemilik and a Manajer maintain saved price rules; a Kasir does not (FR-SCHEDULE-012, FR-TEAM-002). */
class PriceRulePermissionTest extends TestCase
{
    use RefreshDatabase;

    private const array RULE = ['name' => 'Baru', 'days' => [1], 'starts_at' => '10:00', 'ends_at' => '11:00', 'extra_amount' => 5000];

    private Tenant $tenant;

    private PeakHourRule $rule;

    private SpecialDatePrice $date;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-02 08:00:00', 'Asia/Jakarta'));
        $owner = User::factory()->create(['role' => 'owner', 'email_verified_at' => now()]);
        $this->tenant = Tenant::factory()->create(['iduser' => $owner->id]);
        app(CreateTrialSubscription::class)->execute($this->tenant);
        $service = Service::factory()->create(['idtenant' => $this->tenant->id]);
        $this->rule = PeakHourRule::create(['idtenant' => $this->tenant->id, 'name' => 'Lama', 'days' => [1], 'starts_at' => '10:00:00', 'ends_at' => '11:00:00', 'extra_amount' => 1000]);
        $this->date = SpecialDatePrice::create(['idtenant' => $this->tenant->id, 'service_id' => $service->id, 'tanggal' => '2026-11-07', 'price' => 1000]);
    }

    /** @return array<string, array{string}> */
    public static function managingRoles(): array
    {
        return ['pemilik' => ['pemilik'], 'manajer' => ['manajer']];
    }

    #[DataProvider('managingRoles')]
    public function test_managing_roles_can_change_and_delete_saved_price_rules(string $role): void
    {
        $this->actingAs($this->userWithRole($role));

        $this->put(route('owner.schedule.peak-rules.update', $this->rule->id), self::RULE)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('Baru', $this->rule->newQueryWithoutScopes()->findOrFail($this->rule->id)->name);
        $this->delete(route('owner.schedule.peak-rules.destroy', $this->rule->id))->assertRedirect();
        $this->delete(route('owner.schedule.special-dates.destroy', $this->date->id))->assertRedirect();

        $this->assertDatabaseCount('peak_hour_rules', 0);
        $this->assertDatabaseCount('special_date_prices', 0);
    }

    public function test_cashier_cannot_change_or_delete_saved_price_rules(): void
    {
        $this->actingAs($this->userWithRole('kasir'));

        $this->put(route('owner.schedule.peak-rules.update', $this->rule->id), self::RULE)->assertForbidden();
        $this->delete(route('owner.schedule.peak-rules.destroy', $this->rule->id))->assertForbidden();
        $this->delete(route('owner.schedule.special-dates.destroy', $this->date->id))->assertForbidden();

        $this->assertDatabaseHas('peak_hour_rules', ['id' => $this->rule->id, 'name' => 'Lama']);
        $this->assertDatabaseCount('special_date_prices', 1);
    }

    public function test_every_model_bound_to_an_owner_route_has_a_policy(): void
    {
        $models = [];
        foreach (app('router')->getRoutes() as $route) {
            if (! str_starts_with((string) $route->getName(), 'owner.')) {
                continue;
            }
            foreach ($route->signatureParameters(['subClass' => UrlRoutable::class]) as $parameter) {
                $class = Reflector::getParameterClassName($parameter);
                if (in_array($parameter->getName(), $route->parameterNames(), true) && is_subclass_of((string) $class, Model::class)) {
                    $models[$class] = $route->getName();
                }
            }
        }
        // Plans are platform data; EnsureTenantPermission skips them.
        unset($models[Plan::class]);

        $this->assertArrayHasKey(PeakHourRule::class, $models);
        foreach ($models as $class => $routeName) {
            $this->assertNotNull(Gate::getPolicyFor($class), $class.' bound in '.$routeName.' has no policy');
        }
    }

    private function userWithRole(string $role): User
    {
        return $role === 'pemilik'
            ? $this->tenant->user
            : TenantMember::factory()->create(['idtenant' => $this->tenant->id, 'role' => $role])->user;
    }
}
