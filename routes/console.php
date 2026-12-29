<?php

use App\Actions\Booking\AskForReviews;
use App\Actions\Booking\CompleteBookings;
use App\Actions\Booking\RemindTomorrowSessions;
use App\Actions\Notifications\SendWeeklySummary;
use App\Actions\Payment\RemindOpenRefundRequests;
use App\Actions\Schedule\OpenAutomaticSlots;
use App\Actions\Subscription\MoveRetiredPlans;
use App\Actions\Tenant\CheckCustomDomain;
use App\Domain\Booking\BookingState;
use App\Domain\Notifications\ReviewRequest;
use App\Domain\Notifications\SessionReminder;
use App\Domain\Subscription\EntitlementRules;
use App\Models\Tenant;
use App\Support\DateIs;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Schedule::call(fn () => Cache::put('ops:scheduler-heartbeat', now()->timestamp, now()->addDay()))
    ->name('ops:scheduler-heartbeat')
    ->everyMinute();

Schedule::call(fn () => Artisan::call('app:check-expired-subscriptions'))
    ->name('app:check-expired-subscriptions')
    ->daily()
    ->withoutOverlapping(120);

// BQ-181 (FR-SUB-016): the notice is sent by hand once, after the Product Lead decides the day; the move follows by itself.
Artisan::command('plans:announce-change {--dry-run : Show who would be told, without sending anything}', function (MoveRetiredPlans $move): void {
    $dryRun = (bool) $this->option('dry-run');
    $changes = $move->announce($dryRun);
    foreach ($changes as $change) {
        $this->line('Bisnis '.$change['tenant'].': '.$change['from'].' ke '.$change['to']);
    }
    $this->info(($dryRun ? 'Akan diberi tahu: ' : 'Sudah diberi tahu: ').count($changes).'.');
})->purpose('Tell Small, Medium and Pro subscribers about their new plan, 30 days ahead');

Artisan::command('plans:apply-change', function (MoveRetiredPlans $move): void {
    $this->info('Dipindahkan: '.$move->apply().'.');
})->purpose('Move announced subscribers to their new plan after the 30-day notice');

Schedule::call(fn () => Artisan::call('plans:apply-change'))
    ->name('plans:apply-change')
    ->dailyAt('00:10')
    ->withoutOverlapping(120);

Schedule::call(fn () => Artisan::call('bookings:expire-payments'))
    ->name('bookings:expire-payments')
    ->everyMinute()
    ->withoutOverlapping(10);

Artisan::command('refunds:remind-open', function (): void {
    app(RemindOpenRefundRequests::class)->execute();
});

Schedule::call(fn () => Artisan::call('refunds:remind-open'))
    ->name('refunds:remind-open')
    ->daily()
    ->withoutOverlapping(120);

// BQ-154: every own domain is re-checked hourly; one that no longer points here stops resolving.
Artisan::command('domains:check', function (CheckCustomDomain $checkCustomDomain): void {
    Tenant::query()->whereNotNull('custom_domain')->select(['id', 'custom_domain', 'custom_domain_verified_at', 'custom_domain_token'])
        ->chunkById(100, function ($tenants) use ($checkCustomDomain): void {
            foreach ($tenants as $tenant) {
                try {
                    $checkCustomDomain->execute($tenant);
                } catch (Throwable $exception) {
                    report($exception);
                }
            }
        });
})->purpose('Check where every custom domain points');

Schedule::call(fn () => Artisan::call('domains:check'))
    ->name('domains:check')
    ->hourly()
    ->withoutOverlapping(50);

Artisan::command('webhooks:prune', function (): void {
    DB::table('webhook_deliveries')->where('created_at', '<', now()->subDays(30))->delete();
})->purpose('Prune webhook delivery logs older than 30 days');

Schedule::call(fn () => Artisan::call('webhooks:prune'))
    ->name('webhooks:prune')
    ->daily()
    ->withoutOverlapping(120);

// BQ-202: expired cache entries, old customer access and old failed jobs.
Schedule::call(fn () => Artisan::call('data:prune'))
    ->name('data:prune')
    ->dailyAt('02:30')
    ->withoutOverlapping(120);

// BQ-162 (FR-BOOKING-024, D-026): paid sessions that ended 6 hours ago are completed for
// tenants that keep automatic completion on. Each booking goes through CompleteBookings.
Artisan::command('bookings:complete-ended', function (CompleteBookings $completeBookings): void {
    $cutoff = now('Asia/Jakarta')->subHours(CompleteBookings::AUTO_COMPLETE_AFTER_HOURS);
    Tenant::query()->where('auto_complete_bookings', true)->whereNotNull('auto_completion_started_at')
        ->select(['id', 'auto_completion_started_at'])
        ->chunkById(100, function ($tenants) use ($completeBookings, $cutoff): void {
            $context = app(TenantContext::class);
            foreach ($tenants as $tenant) {
                // Same pattern as bookings:expire-payments: tenant-scoped relations resolve inside this tenant only.
                $context->setTenantId((int) $tenant->id);
                try {
                    if (EntitlementRules::canAccessFeature($tenant->subscription()->with('plan')->first(), 'automation-basic')['allowed']) {
                        $completeBookings->completeEnded($tenant, 'system', $cutoff, $tenant->auto_completion_started_at);
                    }
                } catch (Throwable $exception) {
                    report($exception);
                } finally {
                    $context->clear();
                }
            }
        });
})->purpose('Complete paid bookings whose session ended at least 6 hours ago');

Schedule::call(fn () => Artisan::call('bookings:complete-ended'))
    ->name('bookings:complete-ended')
    ->hourly()
    ->withoutOverlapping(50);

// BQ-207 (D-039): customers with a paid session tomorrow get one reminder email. Every plan, also after a
// subscription ended, because those bookings are still served. The later runs of the day pick up what is left.
Artisan::command('bookings:remind-tomorrow {--dry-run : Count the reminders without sending anything}', function (RemindTomorrowSessions $remind): void {
    $dryRun = (bool) $this->option('dry-run');
    $deadline = $dryRun ? null : now()->addSeconds(45);
    $total = 0;
    Tenant::query()->whereExists(DB::table('bookings')->selectRaw('1')->whereColumn('bookings.idtenant', 'tenants.id')
        ->where('bookings.status', BookingState::STATUS_PAID)->where(DateIs::on('bookings.tanggalbooking', SessionReminder::day())))
        ->select(['id'])->chunkById(100, function ($tenants) use ($remind, $dryRun, $deadline, &$total): bool {
            foreach ($tenants as $tenant) {
                if ($deadline !== null && now() >= $deadline) {
                    return false;
                }
                try {
                    $count = $remind->execute($tenant, $dryRun, $deadline);
                    $total += $count;
                    if ($dryRun && $count > 0) {
                        $this->line('Bisnis '.$tenant->id.': '.$count);
                    }
                } catch (Throwable $exception) {
                    report($exception);
                }
            }

            return true;
        });
    $this->info(($dryRun ? 'Pengingat yang akan dikirim: ' : 'Pengingat masuk antrean: ').$total.'.');
})->purpose('Email customers about their paid sessions of tomorrow');

Schedule::call(fn () => Artisan::call('bookings:remind-tomorrow'))
    ->name('bookings:remind-tomorrow')
    ->cron('0 '.SessionReminder::FIRST_RUN_HOUR.'-16 * * *')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping(50);

// BQ-216 (D-047): the day after a visit its customer is asked for a review, once, while the plan has reviews.
Artisan::command('bookings:ask-reviews {--dry-run : Count the requests without sending anything}', function (AskForReviews $ask): void {
    $dryRun = (bool) $this->option('dry-run');
    $deadline = $dryRun ? null : now()->addSeconds(45);
    $total = 0;
    Tenant::query()->whereExists(DB::table('bookings')->selectRaw('1')->whereColumn('bookings.idtenant', 'tenants.id')
        ->where('bookings.status', BookingState::STATUS_COMPLETED)->where(DateIs::on('bookings.tanggalbooking', ReviewRequest::day())))
        ->select(['id'])->chunkById(100, function ($tenants) use ($ask, $dryRun, $deadline, &$total): bool {
            foreach ($tenants as $tenant) {
                if ($deadline !== null && now() >= $deadline) {
                    return false;
                }
                try {
                    $total += $ask->execute($tenant, $dryRun, $deadline);
                } catch (Throwable $exception) {
                    report($exception);
                }
            }

            return true;
        });
    $this->info(($dryRun ? 'Permintaan ulasan yang akan dikirim: ' : 'Permintaan ulasan masuk antrean: ').$total.'.');
})->purpose('Ask customers to review the visit that ended yesterday');

Schedule::call(fn () => Artisan::call('bookings:ask-reviews'))
    ->name('bookings:ask-reviews')
    ->cron('0 '.ReviewRequest::FIRST_RUN_HOUR.'-16 * * *')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping(50);

// BQ-162 (FR-SCHEDULE-015, D-026): every night, open the missing slots of services that switched on
// automatic opening, from opening hours up to 30 days ahead.
Artisan::command('slots:open-automatic', function (OpenAutomaticSlots $openAutomaticSlots): void {
    Tenant::query()->whereIn('id', DB::table('services')->where('auto_open_slots', true)->select('idtenant'))
        ->chunkById(100, function ($tenants) use ($openAutomaticSlots): void {
            $context = app(TenantContext::class);
            foreach ($tenants as $tenant) {
                $context->setTenantId((int) $tenant->id);
                try {
                    $openAutomaticSlots->execute($tenant);
                } catch (Throwable $exception) {
                    report($exception);
                } finally {
                    $context->clear();
                }
            }
        });
})->purpose('Open slots automatically from opening hours for services that switched it on');

Schedule::call(fn () => Artisan::call('slots:open-automatic'))
    ->name('slots:open-automatic')
    ->dailyAt('01:00')
    ->withoutOverlapping(120);

// BQ-162 (FR-NOTIFICATION-008, D-026): Monday-morning summary of last week for every Pemilik.
Artisan::command('owners:weekly-summary', function (SendWeeklySummary $sendWeeklySummary): void {
    Tenant::query()->with('user')->chunkById(100, function ($tenants) use ($sendWeeklySummary): void {
        $context = app(TenantContext::class);
        foreach ($tenants as $tenant) {
            $previous = $context->getTenantId();
            $context->setTenantId((int) $tenant->id);
            try {
                $tenant->load('subscription.plan');
                if (EntitlementRules::canAccessFeature($tenant->subscription, 'automation-basic')['allowed']) {
                    $sendWeeklySummary->execute($tenant);
                }
            } catch (Throwable $exception) {
                report($exception);
            } finally {
                $context->setTenantId($previous);
            }
        }
    });
})->purpose('Email the summary of last week to every business owner');

Schedule::call(fn () => Artisan::call('owners:weekly-summary'))
    ->name('owners:weekly-summary')
    ->weeklyOn(1, '07:00')
    ->withoutOverlapping(120);
