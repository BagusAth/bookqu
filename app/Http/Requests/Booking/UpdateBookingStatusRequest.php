<?php

namespace App\Http\Requests\Booking;

use App\Domain\Booking\BookingState;
use App\Domain\Payment\PaymentState;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookingStatusRequest extends FormRequest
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
            'reason' => ['nullable', 'string', 'max:500'],
            'metode' => ['nullable', 'string', Rule::in(PaymentState::SETTLEMENT_METHODS)],
            'status' => [
                'required',
                'string',
                'in:'.implode(',', [
                    BookingState::STATUS_PAID,
                    BookingState::STATUS_COMPLETED,
                    BookingState::STATUS_CANCELLED,
                    BookingState::STATUS_NO_SHOW,
                ]),
            ],
        ];
    }
}
