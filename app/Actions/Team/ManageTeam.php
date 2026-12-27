<?php

namespace App\Actions\Team;

use App\Actions\Schedule\ClaimSlots;
use App\Domain\Modules\ModuleRelease;
use App\Domain\Subscription\EntitlementRules;
use App\Domain\Team\TenantPermission;
use App\Jobs\SendTeamInvitation;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\TenantMember;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use stdClass;

final class ManageTeam
{
    public function invite(Tenant $tenant, User $actor, string $email, string $role): void
    {
        DB::transaction(function () use ($tenant, $actor, $email, $role): void {
            ClaimSlots::lockTenant($tenant->id);
            $this->assertOwner($tenant, $actor);
            $this->assertSeats($tenant, $role);
            $email = strtolower($email);
            if ($this->pending()->where('idtenant', $tenant->id)->where('email', $email)->exists()
                || strcasecmp($actor->email, $email) === 0
                || DB::table('tenant_members')->join('users', 'users.id', '=', 'tenant_members.iduser')
                    ->where('tenant_members.idtenant', $tenant->id)->whereNotNull('tenant_members.accepted_at')
                    ->whereNull('tenant_members.revoked_at')->whereRaw('LOWER(users.email) = ?', [$email])->exists()) {
                throw ValidationException::withMessages(['email' => 'Akun ini sudah memiliki akses atau undangan.']);
            }

            $selector = bin2hex(random_bytes(16));
            $secret = bin2hex(random_bytes(32));
            $id = DB::table('tenant_invitations')->insertGetId([
                'idtenant' => $tenant->id,
                'invited_by' => $actor->id,
                'email' => $email,
                'role' => $role,
                'selector' => $selector,
                'secret_hash' => hash('sha256', $secret),
                'expires_at' => now()->addDay(),
                'created_at' => now(),
            ]);
            $this->record($tenant->id, $actor->id, 'pemilik', 'team.invited', $id);
            SendTeamInvitation::dispatch($id, $selector.'.'.$secret)->afterCommit();
        });
    }

    public function pending(): Builder
    {
        return DB::table('tenant_invitations')->whereNull('accepted_at')->whereNull('revoked_at')->where('expires_at', '>', now());
    }

    /** The open invitation for an address its owner has just proved, for example through Google. */
    public function pendingFor(string $email): ?stdClass
    {
        $invite = ModuleRelease::state('team') === 'released' ? $this->pending()->where('email', mb_strtolower(trim($email)))->latest('id')->first() : null;

        return $invite instanceof stdClass ? $invite : null;
    }

    public function resolve(string $credential): stdClass
    {
        abort_unless(preg_match('/\A[a-f0-9]{32}\.[a-f0-9]{64}\z/', $credential) === 1, 404);
        [$selector, $secret] = explode('.', $credential);
        $invite = $this->pending()->where('selector', $selector)->first();
        abort_unless($invite && hash_equals((string) $invite->secret_hash, hash('sha256', $secret)), 404);

        return $invite;
    }

    /**
     * A new member brings a password, or the Google account that proved the invited address (BQ-206).
     *
     * @param  array{name?: string, nomorhp?: string, password?: string, google_id?: string}  $data
     */
    public function accept(int $id, ?User $user, array $data): User
    {
        $initial = $this->pending()->find($id);
        abort_unless($initial instanceof stdClass, 404);

        return DB::transaction(function () use ($initial, $id, $user, $data): User {
            $tenantId = (int) $initial->idtenant;
            ClaimSlots::lockTenant($tenantId);
            $invite = $this->pending()->where('idtenant', $tenantId)->lockForUpdate()->find($id);
            abort_unless($invite instanceof stdClass, 404);
            $tenant = Tenant::findOrFail($tenantId);
            $email = (string) $invite->email;
            $this->assertSeats($tenant, (string) $invite->role, $id);

            if ($user === null) {
                if (User::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                    throw ValidationException::withMessages(['email' => 'Masuk dengan akun yang diundang untuk melanjutkan.']);
                }
                $googleId = $data['google_id'] ?? null;
                abort_unless(isset($data['name'], $data['nomorhp']) && (isset($data['password']) || $googleId !== null), 422);
                if ($googleId !== null && User::where('google_id', $googleId)->exists()) {
                    throw ValidationException::withMessages(['email' => 'Akun Google ini sudah terhubung ke akun BookQu lain.']);
                }
                $user = (new User(['namalengkap' => $data['name'], 'nomorhp' => $data['nomorhp'], 'email' => $email, 'password' => $data['password'] ?? null]))
                    ->forceFill(['role' => 'owner', 'google_id' => $googleId]);
                $user->save();
            } else {
                $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                abort_if($user->isAdmin() || strcasecmp($user->email, $email) !== 0, 403);
            }

            if (app(ResolveTenantMembership::class)->hasActiveMembershipForUpdate($user)) {
                throw ValidationException::withMessages(['email' => 'Akun ini sudah menjadi anggota bisnis.']);
            }

            $user->forceFill(['role' => 'owner', 'email_verified_at' => $user->email_verified_at ?? now()])->save();
            app(TenantContext::class)->run($tenantId, fn () => TenantMember::updateOrCreate(['idtenant' => $tenantId, 'iduser' => $user->id], [
                'role' => $invite->role,
                'invited_by' => $invite->invited_by,
                'invited_at' => $invite->created_at,
                'accepted_at' => now(),
                'revoked_at' => null,
            ]));
            DB::table('tenant_invitations')->where('id', $id)->update(['accepted_at' => now()]);
            $this->record($tenantId, $user->id, (string) $invite->role, 'team.accepted', $id);

            return $user;
        });
    }

    public function change(Tenant $tenant, User $actor, int $id, ?string $role): void
    {
        DB::transaction(function () use ($tenant, $actor, $id, $role): void {
            ClaimSlots::lockTenant($tenant->id);
            $this->assertOwner($tenant, $actor);
            $member = TenantMember::where('idtenant', $tenant->id)->whereNotNull('accepted_at')->whereNull('revoked_at')->findOrFail($id);
            abort_if(TenantPermission::isOwnerRole((string) $member->role), 403);
            if ($role !== null && $role !== $member->role) {
                $this->assertSeats($tenant, $role, changingRole: true);
            }
            $member->update($role === null ? ['revoked_at' => now()] : ['role' => $role]);
            $this->record($tenant->id, $actor->id, 'pemilik', $role === null ? 'team.revoked' : 'team.role_changed', $id);
        });
    }

    public function revokeInvitation(Tenant $tenant, User $actor, int $id): void
    {
        DB::transaction(function () use ($tenant, $actor, $id): void {
            ClaimSlots::lockTenant($tenant->id);
            $this->assertOwner($tenant, $actor);
            abort_unless($this->pending()->where('idtenant', $tenant->id)->where('id', $id)->update(['revoked_at' => now()]) === 1, 404);
            $this->record($tenant->id, $actor->id, 'pemilik', 'team.invitation_revoked', $id);
        });
    }

    public function record(int $tenant, ?int $user, string $role, string $event, ?int $subject = null): void
    {
        DB::table('tenant_activity_logs')->insert([
            'idtenant' => $tenant, 'iduser' => $user, 'role' => $role, 'event' => $event,
            'subject_id' => $subject, 'created_at' => now(),
        ]);
    }

    private function assertOwner(Tenant $tenant, User $actor): void
    {
        abort_unless((int) $tenant->iduser === $actor->id, 403);
    }

    /** Seats in use: accepted members other than the owner, plus open invitations (BQ-146). */
    public function seatsUsed(Tenant $tenant, ?int $excludingInvitation = null, ?string $role = null): int
    {
        // The public accept route has no tenant context, so both counts explicitly use the given tenant.
        $members = DB::table('tenant_members')->where('idtenant', $tenant->id)->where('iduser', '!=', $tenant->iduser)
            ->whereNotNull('accepted_at')->whereNull('revoked_at')->when($role !== null, fn (Builder $query) => $query->where('role', $role))->count();

        return $members + $this->pending()->where('idtenant', $tenant->id)
            ->when($role !== null, fn (Builder $query) => $query->where('role', $role))
            ->when($excludingInvitation !== null, fn (Builder $query) => $query->where('id', '!=', $excludingInvitation))->count();
    }

    private function assertSeats(Tenant $tenant, string $role, ?int $excludingInvitation = null, bool $changingRole = false): void
    {
        $subscription = app(TenantContext::class)->run((int) $tenant->id,
            fn (): ?Subscription => Subscription::with('plan')->latest('id')->first());

        if (EntitlementRules::hasSharedTeamLimit($subscription)) {
            if (! $changingRole && $this->seatsUsed($tenant, $excludingInvitation) >= EntitlementRules::teamLimit($subscription)) {
                throw ValidationException::withMessages(['email' => 'Kursi tim pada paket ini sudah penuh.']);
            }

            return;
        }

        $limit = EntitlementRules::roleLimit($subscription, $role);
        $label = TenantPermission::label($role);
        if ($limit === 0) {
            throw ValidationException::withMessages(['email' => 'Akun '.$label.' tidak termasuk paket '.EntitlementRules::planLabel($subscription).'.']);
        }
        if ($limit !== null && $this->seatsUsed($tenant, $excludingInvitation, $role) >= $limit) {
            throw ValidationException::withMessages(['email' => 'Paket '.EntitlementRules::planLabel($subscription).' mencakup paling banyak '.$limit.' akun '.$label.'.']);
        }
    }
}
