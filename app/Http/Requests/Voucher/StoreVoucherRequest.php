<?php

declare(strict_types=1);

namespace App\Http\Requests\Voucher;

use App\Models\Tenant;
use App\Traits\ResolvesOwnerTenant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class StoreVoucherRequest extends FormRequest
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
            'code' => ['required', 'string', 'max:50', 'alpha_dash', $this->uniqueCode()],
            'discount_type' => 'required|in:fixed,percentage',
            'discount_value' => ['required', 'numeric', 'min:1', 'max:'.($this->input('discount_type') === 'percentage' ? 100 : 100000000)],
            'min_order_amount' => 'nullable|numeric|min:0|max:100000000',
            'max_discount_amount' => 'nullable|numeric|min:0|max:100000000',
            'usage_limit' => 'nullable|integer|min:1|max:1000000',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'is_active' => 'nullable|boolean',
            'applicable_services' => 'nullable|array',
            'applicable_services.*' => ['integer', Rule::exists('services', 'id')->where('idtenant', $this->tenant()->id)],
            // Optional day and time limits of a quiet-hour promo (FR-VOUCHER-006).
            'valid_days' => 'nullable|array',
            'valid_days.*' => 'integer|between:1,7',
            'valid_from_time' => 'nullable|date_format:H:i|required_with:valid_until_time',
            'valid_until_time' => 'nullable|date_format:H:i|required_with:valid_from_time|after:valid_from_time',
        ];
    }

    protected function uniqueCode(): Unique
    {
        return Rule::unique('vouchers', 'code')->where('idtenant', $this->tenant()->id);
    }

    /** The signed-in member's business; a missing one is a 404, before any validation. */
    protected function tenant(): Tenant
    {
        return $this->ownerTenant ??= $this->resolveTenant() ?? abort(404, 'Tenant tidak ditemukan.');
    }
}
