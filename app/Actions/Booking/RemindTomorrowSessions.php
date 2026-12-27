<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\CustomerAccess\RequestManagementDelivery;
use App\Actions\Schedule\ClaimSlots;
use App\Domain\Booking\BookingRules;
use App\Domain\Booking\BookingState;
use App\Domain\Notifications\SessionReminder;
use App\Models\Booking;
use App\Models\Tenant;
use App\Support\DateIs;
use App\Support\SentNotice;
use App\Support\TenantContext;
use DateTimeInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Emails the customers of one business about their sessions of tomorrow (BQ-207, D-039): one mail per payment and
 * day. The mail goes through the customer access delivery, so its link is minted when the queued job sends it.
 */
final class RemindTomorrowSessions
{
    private const CHUNK = 200;

    public function __construct(private TenantContext $context, private RequestManagementDelivery $delivery) {}

    /** @return int the reminders queued, or those that would be with `$dryRun` */
    public function execute(Tenant $tenant, bool $dryRun = false, ?DateTimeInterface $deadline = null): int
    {
        return $this->context->run((int) $tenant->id, function () use ($tenant, $dryRun, $deadline): int {
            $tenantId = (int) $tenant->id;
            $day = SessionReminder::day()->toDateString();
            if (! $dryRun) {
                SentNotice::forgetBefore($tenantId, SentNotice::SESSION_REMINDER, now('Asia/Jakarta')->toDateString());
            }
            $handled = array_fill_keys(SentNotice::references($tenantId, SentNotice::SESSION_REMINDER, $day.':'), true);
            $count = 0;

            Booking::query()->where('idtenant', $tenantId)->where('status', BookingState::STATUS_PAID)
                ->where(DateIs::on('tanggalbooking', $day))->whereNotNull('email')->where('email', '!=', '')
                ->select(['id', 'idtenant', 'idpayment', 'idschedule', 'tanggalbooking', 'jam', 'status', 'email', 'created_at'])
                ->with('schedule:id,idtenant,jam_mulai,jam_selesai')
                ->chunkById(self::CHUNK, function (Collection $bookings) use (&$handled, &$count, $dryRun, $deadline): bool {
                    foreach ($bookings as $booking) {
                        if ($deadline !== null && now() >= $deadline) {
                            return false;
                        }
                        $reference = SessionReminder::reference($booking);
                        if (isset($handled[$reference]) || ! SessionReminder::madeInTime($booking)) {
                            continue;
                        }
                        $handled[$reference] = true;
                        try {
                            $count += (int) ($dryRun ? ! BookingRules::hasUndecidedRequest($booking) : $this->remind($booking, $reference));
                        } catch (Throwable $exception) {
                            // One booking that fails must not keep the others from their reminder.
                            report($exception);
                        }
                    }

                    return true;
                });

            return $count;
        });
    }

    private function remind(Booking $candidate, string $reference): bool
    {
        $tenantId = (int) $candidate->idtenant;
        $queued = false;

        DB::transaction(function () use ($candidate, $reference, $tenantId, &$queued): void {
            ClaimSlots::lockTenant($tenantId);
            // Read again under the lock: the booking may have been moved, cancelled or completed since the scan.
            $sessions = $candidate->paymentGroup()->filter(fn (Booking $booking): bool => SessionReminder::covers($booking));
            if (! $sessions->contains(fn (Booking $booking): bool => SessionReminder::madeInTime($booking))
                || BookingRules::hasUndecidedRequest($candidate)
                || ! SentNotice::claim($tenantId, SentNotice::SESSION_REMINDER, $reference)) {
                return;
            }

            $queued = true;
            $giveBack = function () use ($tenantId, $reference, &$queued): void {
                $queued = false;
                SentNotice::release($tenantId, SentNotice::SESSION_REMINDER, $reference);
            };
            if (! $this->delivery->execute($sessions->firstOrFail(), RequestManagementDelivery::REMINDER, onQueueFailure: $giveBack)) {
                $giveBack();
            }
        });

        return $queued;
    }
}
