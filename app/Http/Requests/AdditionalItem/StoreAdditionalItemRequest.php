<?php

declare(strict_types=1);

namespace App\Http\Requests\AdditionalItem;

use App\Models\Tenant;
use App\Traits\ResolvesOwnerTenant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAdditionalItemRequest extends FormRequest
{
    use ResolvesOwnerTenant;

    private ?Tenant $ownerTenant = null;

    public function authorize(): bool
    {
        $this->tenant();

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:500',
            'price' => 'required|numeric|min:0|max:100000000',
            'stock' => 'nullable|integer|min:0|max:1000000',
            'is_active' => 'nullable|boolean',
            'service_ids' => 'nullable|array',
            'service_ids.*' => ['integer', Rule::exists('services', 'id')->where('idtenant', $this->tenant()->id)],
        ];
    }

    /** The signed-in member's business; a missing one is a 404, before any validation. */
    protected function tenant(): Tenant
    {
        return $this->ownerTenant ??= $this->resolveTenant() ?? abort(404, 'Tenant tidak ditemukan.');
    }
}
