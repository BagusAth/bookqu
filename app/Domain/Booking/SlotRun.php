<?php

declare(strict_types=1);

namespace App\Domain\Booking;

use App\Models\Schedule;
use Carbon\Carbon;

/**
 * Finds where a booking of several slots can move as a whole (INV-BOOK-06, BQ-194). The lists and the locked claim
 * use this one rule, so a time that is offered is the time that is claimed.
 */
final class SlotRun
{
    /**
     * Every start slot followed by enough adjacent slots on the same date. A booking of one slot may move to a slot
     * of another length; a group keeps its total duration.
     *
     * @param  iterable<Schedule>  $slots  open slots of one service
     * @param  ?int  $minutes  the group's total duration; null offers nothing to a group
     * @return array<int, non-empty-list<Schedule>> the run per start slot id, in the given order
     */
    public static function all(iterable $slots, int $count, ?int $minutes): array
    {
        $runs = $ranges = $byStart = [];
        foreach ($slots as $slot) {
            $runs[(int) $slot->id] = [$slot];
            $range = $ranges[(int) $slot->id] = self::rangeOf([$slot]);
            $byStart[self::key($slot, $range->start)] ??= $slot;
        }
        if ($count === 1) {
            return $runs;
        }

        foreach ($runs as $id => $run) {
            $first = $run[0];
            $end = $ranges[$id]->end;
            while (count($run) < $count && $end !== null && isset($byStart[self::key($first, $end)])) {
                $next = $byStart[self::key($first, $end)];
                $run[] = $next;
                $end = $ranges[(int) $next->id]->end;
            }
            if (count($run) === $count && $end !== null && $minutes !== null
                && (int) $ranges[$id]->start->diffInMinutes($end) === $minutes) {
                $runs[$id] = $run;
            } else {
                unset($runs[$id]);
            }
        }

        return $runs;
    }

    /**
     * Total duration of a group's slots, or null when a slot is missing.
     *
     * @param  iterable<mixed>  $slots
     */
    public static function minutes(iterable $slots): ?int
    {
        $total = 0;
        foreach ($slots as $slot) {
            $minutes = $slot instanceof Schedule ? self::rangeOf([$slot])->durationMinutes() : null;
            if ($minutes === null) {
                return null;
            }
            $total += $minutes;
        }

        return $total;
    }

    /** @param non-empty-list<Schedule> $run */
    public static function rangeOf(array $run): BookingTimeRange
    {
        return BookingTimeRange::forSlots(Carbon::parse($run[0]->tanggal)->toDateString(), $run);
    }

    private static function key(Schedule $slot, \DateTimeInterface $time): string
    {
        return Carbon::parse($slot->tanggal)->toDateString().'|'.$time->format('Y-m-d H:i');
    }
}
