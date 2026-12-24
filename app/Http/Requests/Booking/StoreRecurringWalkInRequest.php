<?php

namespace App\Http\Requests\Booking;

use App\Actions\Booking\PlanRecurringBooking;

/** A walk-in that repeats every week; `weeks` counts the first meeting. */
class StoreRecurringWalkInRequest extends StoreWalkInBookingRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = [
            'weeks' => ['required', 'integer', 'min:'.PlanRecurringBooking::MIN_WEEKS, 'max:'.PlanRecurringBooking::MAX_WEEKS],
            'skip_conflicts' => ['nullable', 'boolean'],
        ] + parent::rules();

        // The preview shows the dates before the customer is filled in
        if ($this->routeIs('owner.bookings.recurring.preview')) {
            $rules['namapelanggan'] = ['nullable', 'string', 'max:150'];
            $rules['nomorhp'] = ['nullable', 'string', 'max:30'];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $range = 'Jumlah pertemuan harus '.PlanRecurringBooking::MIN_WEEKS.' sampai '.PlanRecurringBooking::MAX_WEEKS.'.';

        return ['weeks.required' => $range, 'weeks.integer' => $range, 'weeks.min' => $range, 'weeks.max' => $range] + parent::messages();
    }
}
