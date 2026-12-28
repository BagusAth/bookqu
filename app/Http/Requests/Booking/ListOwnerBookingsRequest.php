<?php

namespace App\Http\Requests\Booking;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The filter row of the owner booking list, read from the query string only.
 */
class ListOwnerBookingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function validationData(): array
    {
        return $this->query->all();
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'katakunci' => ['nullable', 'string', 'max:150'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'service' => ['nullable', 'integer', 'min:1'],
            'source' => ['nullable', 'in:online,walkin'],
            'sort' => ['nullable', 'in:asc,desc,near'],
            'tab' => ['nullable', 'string'],
            'status' => ['nullable', 'string'],
            'range' => ['nullable', 'in:today,next7,month'],
        ];
    }

    /**
     * The validated filters, with a date preset (BQ-162) turned into the from/to filter.
     *
     * @return array<string, mixed>
     */
    public function filters(): array
    {
        $filters = $this->validated();

        $today = Carbon::today('Asia/Jakarta');
        [$from, $to] = match ($filters['range'] ?? null) {
            'today' => [$today, $today],
            'next7' => [$today, $today->copy()->addDays(6)],
            'month' => [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()],
            default => [null, null],
        };
        if ($from !== null) {
            $filters['from'] = $from->toDateString();
            $filters['to'] = $to->toDateString();
        }

        return $filters;
    }
}
