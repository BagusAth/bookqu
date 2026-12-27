<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Auth\ResetAdminTwoFactor;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Tech Lead tool for an admin who lost both the authenticator and the recovery codes (BQ-177,
 * D-031 point 4). Runs on the server only, so the reset needs server access, not a web form.
 */
class ResetAdminTwoFactorCommand extends Command
{
    protected $signature = 'admin:two-factor-reset {email : Email of the platform admin}';

    protected $description = 'Reset the two-step verification of a platform admin and sign them out everywhere';

    public function handle(ResetAdminTwoFactor $reset): int
    {
        $user = User::query()->where('email', trim((string) $this->argument('email')))->first();
        if (! $user instanceof User || ! $user->isAdmin()) {
            $this->error('No platform admin with this email.');

            return self::FAILURE;
        }

        if (! $this->confirm('Reset two-step verification for '.$user->email.' and sign them out everywhere?', true)) {
            return self::FAILURE;
        }

        $reset->execute($user);
        Log::warning('Admin two-factor reset from the console', ['user_id' => $user->id]);
        $this->info('Reset. The password alone signs in until the admin turns it on again under Keamanan.');

        return self::SUCCESS;
    }
}
