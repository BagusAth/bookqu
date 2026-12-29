<?php

declare(strict_types=1);

namespace App\Http\Requests\Schedule;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAvailabilityRequest extends FormRequest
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
        $dates = [
            'tanggal_block' => ['nullable', 'date'],
            'alasan' => ['nullable', 'string', 'max:200'],
        ];
        // A rule that would make the weekend free is not applied by SlotPricing, so it is refused (BQ-214).
        $lowest = match ($this->input('weekend_price_type')) {
            'multiplier' => '0.01', 'fixed' => '1', default => '0'
        };
        $pricing = [
            'weekend_price_type' => ['required', 'in:none,multiplier,fixed'],
            'weekend_price_value' => ['nullable', 'required_if:weekend_price_type,multiplier,fixed', 'numeric', 'min:'.$lowest, 'max:100000000'],
        ];

        return match ($this->query('tab')) {
            'closed' => array_replace($dates, ['tanggal_block' => ['required', 'date']]),
            'prices' => $pricing,
            default => $dates + $pricing,
        };
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $fixed = $this->input('weekend_price_type') === 'fixed';

        return [
            'weekend_price_value.required_if' => $fixed ? 'Isi harga akhir pekan.' : 'Isi persen untuk akhir pekan.',
            'weekend_price_value.min' => $fixed ? 'Harga akhir pekan paling sedikit Rp1.' : 'Potongan akhir pekan paling banyak 99%.',
        ];
    }
}
