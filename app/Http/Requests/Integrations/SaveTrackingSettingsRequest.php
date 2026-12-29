<?php

declare(strict_types=1);

namespace App\Http\Requests\Integrations;

use Illuminate\Foundation\Http\FormRequest;

final class SaveTrackingSettingsRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'google_analytics_id' => ['nullable', 'string', 'max:24', 'regex:/^G-[A-Z0-9]+$/D'],
            'meta_pixel_id' => ['nullable', 'string', 'regex:/^[0-9]{8,24}$/D'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'google_analytics_id.regex' => 'ID Google Analytics diawali G-, misalnya G-AB12CD34EF.',
            'meta_pixel_id.regex' => 'ID Meta Pixel berisi 8 sampai 24 angka.',
        ];
    }
}
