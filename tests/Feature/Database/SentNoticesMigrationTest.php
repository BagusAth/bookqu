<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Actions\Subscription\CreateTrialSubscription;
use App\Actions\Subscription\SendSubscriptionReminders;
use App\Domain\Subscription\SubscriptionState;
use App\Models\Tenant;
use App\Support\SentNotice;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** BQ-202: receipts of the former tables are carried over, so no owner gets the same message twice. */
class SentNoticesMigrationTest extends TestCase
{
    use DatabaseMigrations;

    public function test_messages_sent_before_the_migration_are_not_sent_again(): void
    {
        $this->travelTo(now('Asia/Jakarta')->setTime(10, 0));
        $migration = ['--path' => [
            'database/migrations/2026_12_27_130000_create_sent_notices_table.php',
            'database/migrations/2026_12_27_140000_drop_former_tables_and_columns.php',
        ]];
        Artisan::call('migrate:rollback', $migration);
        $tenant = Tenant::factory()->create();
        $subscription = app(CreateTrialSubscription::class)->execute($tenant);
        $subscription->update(['trial_berakhir' => now()->addDays(7)]);
        DB::table('subscription_reminders')->insert(['idtenant' => $tenant->id, 'subscription_id' => $subscription->id,
            'period_end_at' => SubscriptionState::periodEnd($subscription->fresh())->toDateTimeString(), 'days_before' => 7, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('booking_quota_notices')->insert(['idtenant' => $tenant->id, 'month' => '2026-12', 'level' => 'near', 'created_at' => now()]);

        Artisan::call('migrate', $migration);

        Notification::fake();
        $this->assertSame(0, app(SendSubscriptionReminders::class)->execute());
        $this->assertFalse(SentNotice::claim((int) $tenant->id, SentNotice::BOOKING_QUOTA, '2026-12:near'));
    }
}
