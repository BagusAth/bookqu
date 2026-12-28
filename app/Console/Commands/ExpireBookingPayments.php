<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Payment\PaymentOutcomeIntake;
use App\Domain\Payment\PaymentRules;
use App\Domain\Payment\PaymentState;
use App\Models\Booking;
use App\Models\Payment;
use App\Support\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ExpireBookingPayments extends Command
{
    /** Shorter than the minute between two runs, so a long queue never holds the scheduler. */
    public const MAX_SECONDS = 45;

    /** How long a payment that could not be checked waits for its next try. */
    public const PAUSE_MINUTES = 5;

    protected $signature = 'bookings:expire-payments
                            {--dry-run : Show what would be expired without making changes}';

    protected $description = 'Reclaim booking and subscription payments past their deadline: ask the provider first, then expire them and free their slots.';

    public function handle(PaymentOutcomeIntake $intake): int
    {
        $isDryRun = $this->option('dry-run');

        $this->info($isDryRun ? '[DRY RUN] Checking expired booking payments...' : 'Checking expired booking payments...');

        // scope-bypass: the sweep covers every tenant; each payment is reclaimed in its own tenant-locked transaction.
        // Booking and subscription payments past their deadline plus the settlement margin (ADR-0009)
        $expiredPayments = Payment::withoutGlobalScopes()
            ->whereIn('tipe', ['booking', 'subscription'])
            ->where(fn ($due) => $due
                ->where(fn ($open) => $open->where('status', PaymentState::STATUS_PENDING)
                    ->where('expired_at', '<', PaymentRules::settlementCutoff())
                    ->where(fn ($planned) => $planned->whereNull('provider_check_at')->orWhere('provider_check_at', '<=', now())))
                // Closed by BookQu without a final answer: ask whether money arrived after all (ADR-0027)
                ->orWhere(fn ($closed) => $closed->where('status', PaymentState::STATUS_GAGAL)->where('provider_check_at', '<=', now())))
            ->orderBy('expired_at')
            ->orderBy('id')
            ->get(['id', 'idtenant']);

        if ($expiredPayments->isEmpty()) {
            $this->info('No expired booking payments found.');

            return Command::SUCCESS;
        }

        $this->info("Found {$expiredPayments->count()} expired payment(s).");

        $processed = 0;
        $deadline = now()->addSeconds(self::MAX_SECONDS);

        foreach ($expiredPayments as $candidate) {
            if (! $isDryRun && now()->greaterThanOrEqualTo($deadline)) {
                $this->info('Time is up; the next run continues with the oldest payment.');
                break;
            }
            $pause = 'payment-check-paused:'.$candidate->id;
            if (! $isDryRun && Cache::has($pause)) {
                continue;
            }

            app(TenantContext::class)->run((int) $candidate->idtenant, function () use ($candidate, $pause, $isDryRun, $intake, &$processed): void {
                $payment = Payment::query()->find($candidate->id);
                if ($payment === null) {
                    return;
                }

                $closed = $payment->status === PaymentState::STATUS_GAGAL;

                // Load all pending bookings linked to this payment
                $bookings = Booking::query()
                    ->where('idpayment', $payment->id)
                    ->where('status', 'pending')
                    ->get();

                if ($isDryRun && $closed) {
                    $this->line(" [DRY] Would ask the provider again about closed Payment #{$payment->id} (order: {$payment->order_id})");

                    return;
                }

                if ($isDryRun) {
                    $this->line(" [DRY] Would cancel Payment #{$payment->id} (order: {$payment->order_id}) and {$bookings->count()} booking(s)");

                    return;
                }

                try {
                    if ($closed) {
                        $intake->recheck($payment);
                        $this->line("  Asked the provider again about closed Payment #{$payment->id}");

                        return;
                    }

                    // Ask the payment's own provider first, then expire it if it is still pending (ADR-0007)
                    $result = $intake->check($payment);

                    if ($result->status() === 'sukses') {
                        $this->line("  Payment #{$payment->id} verified as successful by its provider. Skipped cancellation.");

                        return;
                    }

                    if ($result->status() === PaymentState::STATUS_PENDING) {
                        $this->line("  Payment #{$payment->id} kept: its provider gave no answer yet.");

                        return;
                    }

                    $this->line("  Cancelled Payment #{$payment->id} and {$bookings->count()} Booking(s)");
                    $processed++;

                } catch (\Throwable $e) {
                    // One payment that keeps failing must not take the time of the others every minute.
                    Cache::put($pause, true, now()->addMinutes(self::PAUSE_MINUTES));
                    // BQ-077: the exception message can carry SQL, credentials or provider payloads; log only its type and location.
                    Log::error('ExpireBookingPayments: Failed to expire payment', [
                        'payment_id' => $payment->id,
                        'tenant_id' => $payment->idtenant,
                        'exception_type' => $e::class,
                        'exception_file' => $e->getFile(),
                        'exception_line' => $e->getLine(),
                    ]);
                    $this->error("  Failed to expire Payment #{$payment->id} (".class_basename($e).'). See the application log.');
                }
            });
        }

        if (! $isDryRun) {
            $this->info("Done. Cancelled {$processed} expired booking payment(s).");
        }

        return Command::SUCCESS;
    }
}
