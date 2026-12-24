<?php

declare(strict_types=1);

namespace App\Http\Requests\Schedule;

use App\Domain\Schedule\ShiftHours;
use Illuminate\Foundation\Http\FormRequest;

class SaveOpeningHoursRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'days' => ['present', 'array'],
            'days.*' => ['array', 'max:6'],
            'days.*.*.opens_at' => ['required', 'date_format:H:i'],
            'days.*.*.closes_at' => ['required', 'string', 'regex:'.ShiftHours::CLOSING_PATTERN],
            'slot_open_days_ahead' => ['nullable', 'integer', 'min:1', 'max:365'],
            'auto_open_slots' => ['sometimes', 'nullable', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'days.*.*.opens_at.*' => 'Isi jam buka dengan benar, misalnya 08.00.',
            'days.*.*.closes_at.*' => 'Isi jam tutup dengan benar, misalnya 17.00 atau 24.00.',
        ];
    }

    /**
     * @return array<int, list<array{opens_at: string, closes_at: string}>>
     */
    public function days(): array
    {
        $days = [];
        foreach ((array) $this->validated('days') as $day => $intervals) {
            if ((int) $day >= 1 && (int) $day <= 7) {
                $days[(int) $day] = array_values((array) $intervals);
            }
        }

        return $days;
    }
}
