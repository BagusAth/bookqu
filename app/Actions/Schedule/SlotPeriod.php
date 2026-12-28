<?php

declare(strict_types=1);

namespace App\Actions\Schedule;

use Carbon\CarbonImmutable;

/** The seven days the Slot tab shows, from today unless the owner stepped to another week. */
final readonly class SlotPeriod
{
    private function __construct(public CarbonImmutable $from, public CarbonImmutable $to, public CarbonImmutable $today) {}

    public static function from(?CarbonImmutable $from): self
    {
        $today = CarbonImmutable::today('Asia/Jakarta')->locale('id');
        $from = $from?->startOfDay()->locale('id') ?? $today;

        return new self($from, $from->addDays(6), $today);
    }

    /** @return array{label: string, from: string, until: string, isNow: bool, isOver: bool, previous: string, next: string} */
    public function navigation(): array
    {
        return [
            'label' => ($this->from->month === $this->to->month ? $this->from->format('j') : $this->from->translatedFormat('j M')).' sampai '.$this->to->translatedFormat('j M'),
            'from' => $this->from->toDateString(),
            'until' => $this->to->toDateString(),
            'isNow' => $this->from->isSameDay($this->today),
            'isOver' => $this->to->lt($this->today),
            'previous' => $this->from->subWeek()->toDateString(),
            'next' => $this->from->addWeek()->toDateString(),
        ];
    }

    /** @return list<array{date: string, label: string, full: string, weekday: string, number: int, today: bool, past: bool}> */
    public function days(): array
    {
        return array_map(function (int $offset): array {
            $day = $this->from->addDays($offset);

            return [
                'date' => $day->toDateString(),
                'label' => $day->translatedFormat('D j'),
                'full' => $day->translatedFormat('l, j F'),
                'weekday' => $day->translatedFormat('D'),
                'number' => $day->day,
                'today' => $day->isSameDay($this->today),
                'past' => $day->lt($this->today),
            ];
        }, range(0, 6));
    }
}
