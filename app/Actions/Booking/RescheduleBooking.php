<?php

namespace App\Actions\Booking;

use App\Actions\CustomerAccess\RequestManagementDelivery;
use App\Actions\CustomerAccess\ResolveCustomerAccess;
use App\Actions\Schedule\ClaimSlots;
use App\Actions\Schedule\SlotClaimRefused;
use App\Actions\Staff\ClaimStaff;
use App\Domain\Booking\BookingRules;
use App\Domain\Booking\BookingState;
use App\Domain\Booking\BookingTimeRange;
use App\Domain\Booking\SlotRun;
use App\Domain\Booking\StaffRoster;
use App\Domain\CustomerAccess\AccessContext;
use App\Domain\CustomerAccess\AccessOperation;
use App\Domain\Payment\PaymentRules;
use App\Domain\Schedule\SlotRefusal;
use App\Models\Booking;
use App\Models\BookingLog;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Staff;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\BookingStatusChangedOwnerNotification;
use App\Support\DateIs;
use App\Support\TenantContext;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class RescheduleBooking
{
    /**
     * Reschedule a booking to a new schedule slot. Every booking of the same payment moves together: the chosen
     * slot is the new start, and the adjacent slots after it are found here (INV-BOOK-06).
     *
     * @param  string  $actor  'customer'|'owner'
     * @param  string|null  $targetDate  Optional date string (required for customer flow validation)
     * @return array{success: bool, error?: string, error_code?: string, booking?: Booking, range?: BookingTimeRange}
     */
    public function execute(
        Booking $booking,
        int $newScheduleId,
        string $actor = 'customer',
        ?string $reason = null,
        ?string $targetDate = null,
        ?AccessContext $access = null
    ): array {
        if ($actor === 'customer') {
            if ($booking->status !== BookingState::STATUS_PAID) {
                return ['success' => false, 'error' => 'Booking tidak dapat dijadwalkan ulang.'];
            }
            if (! BookingRules::canReschedule($booking)) {
                return ['success' => false, 'error' => 'Waktu reschedule telah habis.'];
            }
        } else {
            if ($booking->status === BookingState::STATUS_CANCELLED) {
                return ['success' => false, 'error' => 'Booking dengan status "'.$booking->status.'" tidak dapat dijadwalkan ulang.'];
            }
        }

        $group = $booking->paymentGroup();
        if (! BookingRules::canMoveTogether($group)) {
            return ['success' => false, 'error' => 'Jadwal booking ini tidak dapat dipindah sekaligus.'];
        }
        if ((int) $group->firstOrFail()->idschedule === $newScheduleId) {
            return ['success' => false, 'error' => 'Slot jadwal yang dipilih sama dengan jadwal booking saat ini.'];
        }

        $tenant = $booking->tenant;
        $service = $booking->layanan;

        if (! $tenant instanceof Tenant || ! $service) {
            return ['success' => false, 'error' => 'Data tenant atau layanan tidak valid.'];
        }

        try {
            [$oldRange, $newRange] = DB::transaction(function () use ($booking, $newScheduleId, $tenant, $service, $actor, $reason, $targetDate, $access): array {
                ClaimSlots::lockTenant((int) $booking->idtenant);
                $group = $this->lockedGroup($booking);
                if ($access !== null) {
                    $current = app(ResolveCustomerAccess::class)->underLock($access, AccessOperation::Reschedule, $booking);
                    abort_unless($group->every(fn (Booking $member): bool => $current->allows(AccessOperation::Reschedule, booking: $member)), 404);
                    abort_unless(BookingRules::canReschedule($booking), 422);
                }
                if (! BookingRules::canMoveTogether($group)) {
                    throw new Exception('SLOT_NOT_FOUND');
                }
                $groupIds = $group->map(fn (Booking $member): int => (int) $member->id)->values()->all();

                // Claim the new slots with the rule every booking path uses (ADR-0005)
                $newSlotIds = $this->newSlotIds($group, $newScheduleId, $tenant);
                $newDay = Carbon::parse(app(TenantContext::class)->run((int) $tenant->id,
                    fn () => Schedule::query()->where('idtenant', $tenant->id)->whereKey($newScheduleId)->value('tanggal')) ?? $booking->tanggalbooking)->toDateString();
                // The booking keeps its staff member; a booking without one gets someone who is free
                $roster = StaffRoster::forBooking($booking, $newDay, $newDay, $groupIds);
                try {
                    $schedules = app(ClaimSlots::class)->execute(
                        $tenant,
                        (int) $service->id,
                        $newSlotIds,
                        $targetDate ? Carbon::parse($targetDate)->toDateString() : null,
                        $groupIds,
                        max(1, (int) $booking->peserta),
                        customerReschedule: $actor === 'customer',
                        staff: $roster,
                    );
                    $staffId = app(ClaimStaff::class)->execute($roster, $schedules);
                } catch (SlotClaimRefused $refused) {
                    if ($refused->refusal === SlotRefusal::StaffBusy) {
                        throw new Exception('STAFF_BUSY');
                    }
                    throw new Exception(in_array($refused->refusal, [SlotRefusal::Occupied, SlotRefusal::NotEnoughRoom, SlotRefusal::UnitBusy], true) ? 'SLOT_TAKEN' : 'SLOT_NOT_FOUND');
                }

                // Reload the source bookings after synchronization; they may have changed meanwhile
                $group = $this->lockedGroup($booking);
                if ($group->contains(fn (Booking $member): bool => ! in_array($member->status, [BookingState::STATUS_PAID, BookingState::STATUS_PENDING], true))) {
                    throw new Exception('SLOT_NOT_FOUND');
                }

                $run = array_values($schedules->all());
                $currentService = $run[0]->layanan;
                if (! $currentService instanceof Service) {
                    throw new Exception('SLOT_NOT_FOUND');
                }
                $price = app(QuoteReschedule::class)->execute($group, $tenant, $currentService, $newDay, [$newScheduleId => $run])[$newScheduleId];
                if ($actor === 'customer' && ($price['price_difference'] ?? 0) > 0) {
                    throw new Exception('SLOT_MORE_EXPENSIVE');
                }

                $oldRange = $this->rangeOf($group);
                $this->followFrozenPrices($group, $run);
                $this->move($group, $run, $staffId, $newDay, $actor, $reason, $price);
                $this->followPaymentDeadline($group, $run);
                app(RequestManagementDelivery::class)->execute($booking, 'rescheduled', $access);

                return [$oldRange, SlotRun::rangeOf($run)];
            });

            try {
                $booking->loadMissing(['tenant.user', 'layanan']);
                $owner = $booking->tenant?->user ?? ($tenant->iduser ? User::find($tenant->iduser) : null);
                if ($owner) {
                    $first = $booking->paymentGroup()->first() ?? $booking;
                    $notification = new BookingStatusChangedOwnerNotification(
                        $first,
                        'rescheduled',
                        [
                            'old_date' => $oldRange->start->toDateString(),
                            'old_time' => $oldRange->startTime(),
                            'new_date' => $newRange->start->toDateString(),
                            'new_time' => $first->jam,
                            'updated_by' => $actor,
                            ...($group->count() > 1 ? ['old_range' => $oldRange->displayLabel(), 'new_range' => $newRange->displayLabel()] : []),
                        ]
                    );

                    try {
                        $owner->notify($notification);
                    } catch (\Throwable $mailException) {
                        Log::warning('RescheduleBooking: Mail notification to owner failed, ensuring database notification', [
                            'exception_type' => $mailException::class, 'booking_id' => $booking->id,
                        ]);
                        $owner->notifyNow($notification, ['database']);
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('RescheduleBooking: Failed to notify owner', ['exception_type' => $e::class, 'booking_id' => $booking->id]);
            }

            return ['success' => true, 'booking' => $booking, 'range' => $newRange];

        } catch (HttpExceptionInterface $e) {
            throw $e;
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            if ($msg === 'SLOT_MORE_EXPENSIVE') {
                return ['success' => false, 'error' => 'Harga slot lebih tinggi. Hubungi pemilik.', 'error_code' => $msg];
            }
            if ($msg === 'STAFF_BUSY') {
                $staff = $booking->staff;

                return ['success' => false, 'error_code' => $msg, 'error' => $staff instanceof Staff
                    ? $staff->name.' sudah punya booking lain atau tidak bekerja pada waktu itu. Pilih waktu lain.'
                    : 'Tidak ada staf yang bisa melayani pada waktu itu. Pilih waktu lain.'];
            }
            if ($msg === 'RUN_TOO_SHORT') {
                return ['success' => false, 'error' => 'Jam kosong yang berurutan tidak cukup untuk '.$group->count().' sesi mulai waktu itu. Pilih waktu lain.', 'error_code' => $msg];
            }
            if ($msg === 'SLOT_NOT_FOUND' || $msg === 'SLOT_TAKEN') {
                $userMsg = $actor === 'owner'
                    ? ($msg === 'SLOT_NOT_FOUND' ? 'Slot jadwal baru tidak ditemukan atau statusnya tidak tersedia.' : 'Slot jadwal yang dipilih sudah terisi oleh pelanggan lain.')
                    : 'Slot waktu yang dipilih tidak tersedia. Silakan pilih waktu lain.';

                return ['success' => false, 'error' => $userMsg, 'error_code' => $msg];
            }

            Log::error('RescheduleBooking: Exception', [
                'booking_id' => $booking->id,
                'exception_type' => $e::class, 'exception_file' => $e->getFile(), 'exception_line' => $e->getLine(),
            ]);

            return [
                'success' => false,
                'error' => 'Terjadi kesalahan. Silakan coba lagi.',
            ];
        }
    }

    /** @return Collection<int, Booking> the current rows, with `$booking` itself as one of them */
    private function lockedGroup(Booking $booking): Collection
    {
        $booking->refresh();

        return $booking->paymentGroup()->map(fn (Booking $member): Booking => $member->is($booking) ? $booking->setRelation('schedule', $member->schedule) : $member);
    }

    /**
     * The chosen start slot and the adjacent slots the group needs after it.
     *
     * @param  Collection<int, Booking>  $group
     * @return list<int>
     */
    private function newSlotIds(Collection $group, int $startId, Tenant $tenant): array
    {
        if ($group->count() === 1) {
            return [$startId];
        }

        $slots = app(TenantContext::class)->run((int) $tenant->id, function () use ($group, $startId, $tenant): Collection {
            $open = Schedule::query()->where('idtenant', $tenant->id)->where('idlayanan', $group->firstOrFail()->idlayanan)->where('status', 'tersedia');
            $start = (clone $open)->find($startId);

            return $start === null ? collect() : $open->where(DateIs::on('tanggal', Carbon::parse($start->tanggal)->toDateString()))->orderBy('jam_mulai')->get()->toBase();
        });
        $run = SlotRun::all($slots, $group->count(), SlotRun::minutes($group->map(fn (Booking $member) => $member->schedule)))[$startId]
            ?? throw new Exception($slots->isEmpty() ? 'SLOT_NOT_FOUND' : 'RUN_TOO_SHORT');

        return array_map(fn (Schedule $slot): int => (int) $slot->id, $run);
    }

    /**
     * Keeps each session's frozen amount findable after a group moves; the priced lines and the total stay as paid.
     *
     * @param  Collection<int, Booking>  $group
     * @param  non-empty-list<Schedule>  $run
     */
    private function followFrozenPrices(Collection $group, array $run): void
    {
        $payment = $group->firstOrFail()->payment()->first();
        if ($group->count() === 1 || ! $payment instanceof Payment || ! is_array($payment->price_breakdown)) {
            return;
        }

        $breakdown = $payment->price_breakdown;
        $moved = [];
        foreach ($group->values() as $index => $member) {
            $current = (int) $member->idschedule;
            $moved[(int) $run[$index]->id] = (int) ($breakdown['moved_slots'][$current] ?? $current);
        }
        $payment->update(['price_breakdown' => ['moved_slots' => $moved] + $breakdown]);
    }

    /**
     * A meeting still to be paid at the business keeps its slots until a week after its new time.
     *
     * @param  Collection<int, Booking>  $group
     * @param  non-empty-list<Schedule>  $run
     */
    private function followPaymentDeadline(Collection $group, array $run): void
    {
        $payment = $group->firstOrFail()->payment()->first();
        $end = SlotRun::rangeOf($run)->end;
        if ($payment instanceof Payment && $end !== null && PaymentRules::isPaidAtBusiness($payment)) {
            $payment->update(['expired_at' => CreateRecurringBooking::payUntil($end)]);
        }
    }

    /**
     * Moves every booking to the slot at its own position. A booking whose new slot is still held by another
     * member waits for that member, so an overlapping move never collides with the seat and staff indexes.
     *
     * @param  Collection<int, Booking>  $group
     * @param  non-empty-list<Schedule>  $run
     * @param  array{price: int, price_difference: ?int}  $price
     */
    private function move(Collection $group, array $run, ?int $staffId, string $newDate, string $actor, ?string $reason, array $price): void
    {
        $waiting = $group->values()->all();
        while ($waiting !== []) {
            $held = array_map(fn (Booking $member): int => (int) $member->idschedule, $waiting);
            $index = array_find_key($waiting, fn (Booking $member, int $i): bool => ! in_array((int) $run[$i]->id, array_diff_key($held, [$i => true]), true))
                ?? array_key_first($waiting);
            $member = $waiting[$index];
            unset($waiting[$index]);

            $schedule = $run[$index];
            $from = [
                'from_date' => Carbon::parse($member->tanggalbooking)->toDateString(),
                'from_time' => substr((string) $member->jam, 0, 5),
                'from_schedule' => (int) $member->idschedule,
            ];
            $member->update([
                'idschedule' => (int) $schedule->id,
                'idstaff' => $staffId,
                'tanggalbooking' => $newDate,
                'jam' => $actor === 'customer' ? substr($schedule->jam_mulai, 0, 5) : $schedule->jam_mulai,
                'rescheduled_from_date' => $from['from_date'],
                'rescheduled_from_time' => $from['from_time'],
                'rescheduled_from_schedule' => $from['from_schedule'],
            ]);

            // The group has one price; its first booking carries it and stands for the group in the history.
            BookingLog::record(
                $member->id,
                'rescheduled',
                $actor === 'owner' ? 'Jadwal diubah. Alasan: '.($reason ?? '—') : 'Jadwal booking diubah oleh customer.',
                $from + [
                    'to_date' => $newDate,
                    'to_time' => $schedule->jam_mulai,
                    'to_schedule' => (int) $schedule->id,
                    ...($index === 0
                        ? ['target_price' => $price['price'], 'price_difference' => $price['price_difference']]
                        : ['follows_group' => true]),
                    'actor' => $actor === 'owner' ? (auth()->user()->namalengkap ?? 'Owner') : 'customer',
                    'role' => $actor,
                    ...($actor === 'owner' ? ['reason' => $reason] : []),
                ]
            );
        }
    }

    /** @param Collection<int, Booking> $group */
    private function rangeOf(Collection $group): BookingTimeRange
    {
        $first = $group->firstOrFail();

        return BookingTimeRange::forSlots(Carbon::parse($first->tanggalbooking)->toDateString(), $group->map(fn (Booking $member) => $member->schedule), (string) $first->jam);
    }
}
