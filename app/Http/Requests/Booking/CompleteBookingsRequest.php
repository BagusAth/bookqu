<?php

namespace App\Http\Requests\Booking;

use Illuminate\Foundation\Http\FormRequest;

class CompleteBookingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'all_ended' => ['sometimes', 'boolean'],
            'ids' => ['required_without:all_ended', 'array', 'max:500'],
            'ids.*' => ['integer'],
        ];
    }
}
