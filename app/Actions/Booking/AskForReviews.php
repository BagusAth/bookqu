<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\CustomerAccess\RequestManagementDelivery;
use App\Actions\Schedule\ClaimSlots;
use App\Actions\Subscription\TenantHasFeature;
use App\Domain\Booking\BookingState;
use App\Domain\Notifications\ReviewRequest;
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
 * Asks the customers of one business for a review of the visit that ended yesterday (BQ-216, D-047): one mail per
 * payment, only while the plan of the business has reviews. The link is minted when the queued job sends the mail.
 */
final class AskForReviews
{
    private const CHUNK = 200;

    public function __construct(
        private TenantContext $context,
        private TenantHasFeature $hasFeature,
        private RequestManagementDelivery $delivery,
    ) {}

    /** @return int the requests queued, or those that would be with `$dryRun` */
    public function execute(Tenant $tenant, bool $dryRun = false, ?DateTimeInterface $deadline = null): int
    {
        return $this->context->run((int) $tenant->id, function () use ($tenant, $dryRun, $deadline): int {
            if (! $this->hasFeature->execute($tenant, 'reviews')) {
                return 0;
            }
            $tenantId = (int) $tenant->id;
            $day = ReviewRequest::day()->toDateString();
            if (! $dryRun) {
                SentNotice::forgetBefore($tenantId, SentNotice::REVIEW_REQUEST, $day);
            }
            $handled = array_fill_keys(SentNotice::references($tenantId, SentNotice::REVIEW_REQUEST, $day.':'), true);
            $count = 0;

            Booking::query()->where('idtenant', $tenantId)->where('status', BookingState::STATUS_COMPLETED)
                ->where(DateIs::on('tanggalbooking', $day))->whereNotNull('email')->where('email', '!=', '')
                ->chunkById(self::CHUNK, function (Collection $bookings) use (&$handled, &$count, $dryRun, $deadline): bool {
                    foreach ($bookings as $booking) {
                        if ($deadline !== null && now() >= $deadline) {
                            return false;
                        }
                        $reference = ReviewRequest::reference($booking);
                        if (isset($handled[$reference])) {
                            continue;
                        }
                        $handled[$reference] = true;
                        try {
                            $count += (int) ($dryRun ? ReviewRequest::waits($booking->paymentGroup()) : $this->ask($booking, $reference));
                        } catch (Throwable $exception) {
                            // One visit that fails must not keep the others from their mail.
                            report($exception);
                        }
                    }

                    return true;
                });

            return $count;
        });
    }

    private function ask(Booking $booking, string $reference): bool
    {
        $tenantId = (int) $booking->idtenant;
        $queued = false;

        DB::transaction(function () use ($booking, $reference, $tenantId, &$queued): void {
            ClaimSlots::lockTenant($tenantId);
            if (! ReviewRequest::waits($booking->paymentGroup()) || ! SentNotice::claim($tenantId, SentNotice::REVIEW_REQUEST, $reference)) {
                return;
            }

            $queued = true;
            $giveBack = function () use ($tenantId, $reference, &$queued): void {
                $queued = false;
                SentNotice::release($tenantId, SentNotice::REVIEW_REQUEST, $reference);
            };
            if (! $this->delivery->execute($booking, RequestManagementDelivery::REVIEW, onQueueFailure: $giveBack)) {
                $giveBack();
            }
        });

        return $queued;
    }
}
