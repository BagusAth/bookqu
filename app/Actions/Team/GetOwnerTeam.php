<?php

declare(strict_types=1);

namespace App\Actions\Team;

use App\Domain\Subscription\EntitlementRules;
use App\Domain\Team\TenantPermission;
use App\Models\Tenant;
use App\Models\TenantMember;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;

final class GetOwnerTeam
{
    /** One row per job the owner may want to hand over, answered by TenantPermission. */
    private const JOBS = [
        'Mencatat booking' => 'bookings.walkin',
        'Memindahkan jadwal' => 'bookings.reschedule',
        'Melihat pelanggan' => 'customers.view',
        'Membatalkan dan refund' => 'bookings.cancel',
        'Harga, jadwal, promo' => 'schedule.manage',
        'Laporan' => 'reports.view',
        'Mencairkan saldo' => 'payouts.manage',
        'Paket dan tim' => 'team.manage',
    ];

    private const ROLE_SUMMARIES = [
        'kasir' => 'Mencatat booking, menandai datang, dan melihat pelanggan.',
        'manajer' => 'Mengatur layanan, jadwal, promo, refund, dan laporan. Tidak mencairkan saldo, mengatur paket, atau tim.',
    ];

    public function __construct(private ResolveTenantMembership $membership) {}

    /** @return array<string, mixed> */
    public function execute(Tenant $tenant, ManageTeam $team): array
    {
        $members = TenantMember::where('idtenant', $tenant->id)->with('user')
            ->whereNotNull('accepted_at')->whereNull('revoked_at')->orderBy('id')->get();
        $activity = $this->activity($tenant);
        $invitations = $team->pending()->where('idtenant', $tenant->id)->get(['id', 'email', 'role', 'expires_at']);

        return [
            'roleSummaries' => self::ROLE_SUMMARIES,
            'roleTable' => [
                'roles' => array_map(TenantPermission::label(...), TenantPermission::teamRoles()),
                'rows' => array_map(fn (string $ability): array => array_map(
                    fn (string $role): bool => TenantPermission::allowsRole($role, $ability),
                    TenantPermission::teamRoles(),
                ), self::JOBS),
            ],
            'members' => $members,
            'invitations' => $invitations,
            'seatUsage' => $team->seatsUsed($tenant),
            'activity' => $activity,
            'activityGroups' => $activity->getCollection()
                ->chunkWhile(fn (object $entry, int $key, Collection $chunk): bool => $entry->event === $chunk->last()->event && $entry->iduser === $chunk->last()->iduser)
                ->map(fn (Collection $chunk): array => ['entry' => $chunk->first(), 'times' => $chunk->count()])->values()->all(),
            'seatLimit' => EntitlementRules::teamLimit($tenant->subscription),
            'availableRoles' => collect(TenantPermission::teamRoles())
                ->reject(fn (string $role): bool => EntitlementRules::roleLimit($tenant->subscription, $role) === 0)
                ->mapWithKeys(fn (string $role): array => [$role => TenantPermission::label($role)])->all(),
            'pausedMemberIds' => $members->reject(fn (TenantMember $member): bool => $this->membership->isIncludedInPlan($member))->pluck('id')->all(),
        ];
    }

    /** @return LengthAwarePaginator<int, object> */
    private function activity(Tenant $tenant): LengthAwarePaginator
    {
        return DB::table('tenant_activity_logs')->leftJoin('users', 'users.id', '=', 'tenant_activity_logs.iduser')
            ->where('tenant_activity_logs.idtenant', $tenant->id)->orderByDesc('tenant_activity_logs.id')
            ->paginate(8, ['tenant_activity_logs.*', 'users.namalengkap as actor_name'])
            ->through(function (object $entry): object {
                $eventKey = 'tenant_activity.events.'.$entry->event;
                [$subject, $verb] = array_pad(explode('.', $entry->event, 2), 2, '');
                $subjectKey = 'tenant_activity.subjects.'.$subject;
                $verbKey = 'tenant_activity.verbs.'.$verb;
                $entry->label = match (true) {
                    Lang::has($eventKey) => __($eventKey),
                    Lang::has($subjectKey) && Lang::has($verbKey) => __($verbKey, ['subject' => __($subjectKey)]),
                    default => __('tenant_activity.unknown'),
                };
                $entry->local_time = Carbon::parse($entry->created_at, config('app.timezone'))->locale('id')->translatedFormat('j M Y, H.i');

                return $entry;
            });
    }
}
