<?php

declare(strict_types=1);

namespace App\Actions\Subscription;

use App\Actions\Schedule\ClaimSlots;
use App\Domain\Subscription\EntitlementRules;
use App\Domain\Subscription\PlanPricing;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\PlanChangeNotification;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;

/**
 * Moves Small, Medium and Pro subscribers to the plan that replaces theirs (FR-SUB-016): first a notice, and the
 * move 30 days later. The end date stays the same, and whoever already bought a new plan is left alone.
 */
final class MoveRetiredPlans
{
    public const NOTICE_DAYS = 30;

    public function __construct(private TenantContext $tenantContext) {}

    /** @return list<array{tenant: int, from: string, to: string}> businesses told now, or that would be told in a dry run */
    public function announce(bool $dryRun = false): array
    {
        $announced = [];
        foreach ($this->tenants() as $tenant) {
            $change = $this->locked($tenant, function (?Subscription $current) use ($tenant, $dryRun): ?array {
                $from = EntitlementRules::planKey($current);
                $to = config('plans.'.$from.'.moves_to');
                $owner = $tenant->user;
                if ($to === null || ! $owner instanceof User || DB::table('plan_changes')->where('idtenant', $tenant->id)->exists()) {
                    return null;
                }
                if (! $dryRun) {
                    $effectiveAt = now()->addDays(self::NOTICE_DAYS)->startOfDay();
                    DB::table('plan_changes')->insert([
                        'idtenant' => $tenant->id, 'from_plan' => $from, 'to_plan' => $to,
                        'effective_at' => $effectiveAt, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                    $plan = Plan::query()->where('namapaket', $to)->firstOrFail();
                    $owner->notify(new PlanChangeNotification($from, $to, (int) PlanPricing::monthly($tenant, $plan, $current),
                        (int) $plan->hargabulanan, $effectiveAt->toDateString()));
                }

                return ['tenant' => (int) $tenant->id, 'from' => $from, 'to' => $to];
            });
            if ($change !== null) {
                $announced[] = $change;
            }
        }

        return $announced;
    }

    /** Applies every announced move whose 30 days have passed. */
    public function apply(): int
    {
        $moved = 0;
        $due = DB::table('plan_changes')->whereNull('applied_at')->where('effective_at', '<=', now())->pluck('idtenant')->all();
        foreach ($this->tenants($due) as $tenant) {
            $moved += (int) $this->locked($tenant, function (?Subscription $current) use ($tenant): bool {
                $change = DB::table('plan_changes')->where('idtenant', $tenant->id)->whereNull('applied_at')->lockForUpdate()->first();
                if ($change === null) {
                    return false;
                }
                DB::table('plan_changes')->where('id', $change->id)->update(['applied_at' => now(), 'updated_at' => now()]);
                if ($current === null || EntitlementRules::planKey($current) !== $change->from_plan) {
                    return false;
                }
                PlanPricing::keepPromise($tenant, $current);

                return $current->update(['idplan' => Plan::query()->where('namapaket', $change->to_plan)->valueOrFail('id')]);
            });
        }

        return $moved;
    }

    /**
     * @param  list<int>|null  $ids
     * @return iterable<Tenant>
     */
    private function tenants(?array $ids = null): iterable
    {
        return Tenant::query()->with('user')->when($ids !== null, fn ($query) => $query->whereKey($ids))->lazyById(100);
    }

    /**
     * @template TResult
     *
     * @param  \Closure(?Subscription): TResult  $work
     * @return TResult|null null when this business failed; the others continue
     */
    private function locked(Tenant $tenant, \Closure $work): mixed
    {
        try {
            return $this->tenantContext->run((int) $tenant->id, fn () => DB::transaction(function () use ($tenant, $work): mixed {
                ClaimSlots::lockTenant((int) $tenant->id);

                return $work(Subscription::with('plan')->latest('id')->lockForUpdate()->first());
            }));
        } catch (\Throwable $exception) {
            report($exception);

            return null;
        }
    }
}
