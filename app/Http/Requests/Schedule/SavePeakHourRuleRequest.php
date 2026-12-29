<?php

declare(strict_types=1);

namespace App\Http\Requests\Schedule;

use App\Domain\Schedule\ShiftHours;
use Illuminate\Foundation\Http\FormRequest;

class SavePeakHourRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Times may be typed as 17.00, as in the other forms. */
    protected function prepareForValidation(): void
    {
        foreach (['starts_at', 'ends_at'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => ShiftHours::time($this->input($field))]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'days' => ['required', 'array', 'min:1'],
            'days.*' => ['integer', 'between:1,7'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
            'extra_amount' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'service_ids' => ['nullable', 'array'],
            'service_ids.*' => ['integer'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'days.required' => 'Pilih minimal satu hari.',
            'starts_at.date_format' => 'Tulis jam seperti 17.00.',
            'ends_at.date_format' => 'Tulis jam seperti 21.00, paling akhir 23.59.',
            'ends_at.after' => 'Sampai jam harus sesudah dari jam.',
        ];
    }
}
