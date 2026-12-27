<?php

namespace App\Http\Requests\Booking;

use App\Rules\PhoneNumber;
use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWalkInBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * `schedule_id` is accepted as another name for `idschedule`. It is mapped here, not merged into
     * the request, so the old input of a refused form stays exactly what was sent.
     *
     * @return array<string, mixed>
     */
    public function validationData(): array
    {
        $data = $this->all();
        if (! isset($data['idschedule']) && isset($data['schedule_id'])) {
            $data['idschedule'] = $data['schedule_id'];
        }

        return $data;
    }

    /** @return non-empty-list<int> the chosen slots, whichever field carried them */
    public function scheduleIds(): array
    {
        $validated = $this->validated();

        return array_map('intval', ($validated['schedule_ids'] ?? null) ?: [$validated['idschedule']]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $ownSlot = Rule::exists('schedules', 'id')->where('idtenant', app(TenantContext::class)->getTenantId());

        return [
            'idschedule' => ['nullable', 'required_without:schedule_ids', 'integer', $ownSlot],
            // Several contiguous slots in one booking; the claim decides whether they are free and connected
            'schedule_ids' => ['nullable', 'array', 'list', 'max:24'],
            'schedule_ids.*' => ['required', 'integer', 'distinct', $ownSlot],
            // Whether this person does the service and is free is decided by the claim (D-032 point 9)
            'idstaff' => ['nullable', 'integer', Rule::exists('staff', 'id')->where('idtenant', app(TenantContext::class)->getTenantId())],
            'namapelanggan' => ['required', 'string', 'max:150'],
            'nomorhp' => ['bail', 'required', 'string', new PhoneNumber],
            'email' => ['nullable', 'email', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'metode' => ['nullable', 'string', 'in:cash,transfer,manual,qris'],
            // Room for the participants is decided by the claim (FR-BOOKING-021)
            'peserta' => ['nullable', 'integer', 'min:1', 'max:9999'],
        ] + QuoteBookingRequest::addOnRules();
    }
}
