<?php

namespace App\Http\Requests\Booking;

use App\Rules\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CreateBookingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'namapelanggan' => ['required', 'string', 'min:2', 'max:150'],
            'nomorhp' => ['bail', 'required', 'string', new PhoneNumber],
            // Proof and the manage link go here: an address without a full domain can never receive them.
            'email' => ['required', 'email', 'regex:/@[^@\s]+\.[^@\s.]{2,}$/', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:500'],
            // Room for the participants is decided by the claim (FR-BOOKING-021)
            'peserta' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'voucher_code' => ['nullable', 'string', 'max:50'],
            'checkout_fingerprint' => ['nullable', 'string', 'max:128'],
        ] + QuoteBookingRequest::addOnRules();
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['email.regex' => 'Tulis email yang lengkap, misalnya nama@gmail.com.'];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [
            static function (Validator $validator): void {
                if ($validator->errors()->has('selected_addons.*')) {
                    $validator->errors()->add('selected_addons', 'Pilihan add-on tidak valid.');
                }
            },
        ];
    }
}
