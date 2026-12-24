<?php

declare(strict_types=1);

namespace App\Http\Requests\Service;

use App\Domain\Booking\BookingMode;
use App\Domain\Modules\ModuleRelease;
use App\Domain\Subscription\EntitlementRules;
use App\Traits\ResolvesOwnerTenant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreServiceRequest extends FormRequest
{
    use ResolvesOwnerTenant;

    public function authorize(): bool
    {
        $tenant = $this->resolveTenant();

        return $tenant !== null && (! $this->has('additional_item_ids')
            || (ModuleRelease::state('add-ons') === 'released'
                && EntitlementRules::canAccessFeature($tenant->subscription, 'add-ons')['allowed']));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $tenant = $this->resolveTenant();
        $tenantId = $tenant?->id;

        return [
            'namalayanan' => ['required', 'string', 'max:255'],
            'harga' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'durasi' => ['required', 'integer', 'min:5', 'max:480', 'multiple_of:5'],
            'idcategory' => ['nullable', Rule::exists('categories', 'id')->where('idtenant', $tenantId)],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'satuan_harga' => ['nullable', 'string', 'max:20'],
            'satuan_durasi' => ['nullable', 'string', 'max:20'],
            'is_popular' => ['nullable', 'boolean'],
            'auto_open_slots' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            // BQ-142 (FR-ASSET-005): an image of this business's gallery, or a new upload into it.
            'image_asset_id' => ['nullable', 'integer', Rule::exists('assets', 'id')->where('idtenant', $tenantId)],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:10240'],
            // FR-BOOKING-021: capacity per slot; FR-UNIT-002: units this service uses
            'kapasitas' => ['nullable', 'integer', 'min:1', 'max:9999'],
            ...$this->bookingModeRules(),
            'unit_ids' => ['nullable', 'array'],
            'unit_ids.*' => ['integer', Rule::exists('units', 'id')->where('idtenant', $tenantId)],
            'additional_item_ids' => ['nullable', 'array'],
            'additional_item_ids.*' => ['integer', Rule::exists('additional_items', 'id')->where('idtenant', $tenantId)],
        ];
    }

    /**
     * How the service is sold (BQ-194). The form always sends the field, empty when an older service has no choice yet.
     *
     * @return array<string, mixed>
     */
    protected function bookingModeRules(): array
    {
        return [
            'booking_mode' => ['sometimes', 'required', Rule::enum(BookingMode::class)],
            'max_people' => ['nullable', 'integer', 'min:1', 'max:9999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['booking_mode.required' => 'Pilih cara layanan ini dijual.'];
    }
}
