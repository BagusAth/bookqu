<?php

namespace App\Http\Requests\Booking;

use Illuminate\Foundation\Http\FormRequest;

/** Values another page may put in the address of the Catat booking page to fill its form. */
class CreateWalkInBookingPageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'slot' => ['nullable', 'integer', 'min:1'],
            'layanan' => ['nullable', 'integer', 'min:1'],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'dari' => ['nullable', 'in:kalender'],
            'namapelanggan' => ['nullable', 'string', 'max:150'],
            'nomorhp' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'string', 'max:100'],
        ];
    }
}
