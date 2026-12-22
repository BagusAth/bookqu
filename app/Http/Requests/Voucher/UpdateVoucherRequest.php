<?php

declare(strict_types=1);

namespace App\Http\Requests\Voucher;

use App\Models\Voucher;
use Illuminate\Validation\Rules\Unique;

class UpdateVoucherRequest extends StoreVoucherRequest
{
    /** Another business's promo is a 404 before its form is validated. */
    public function authorize(): bool
    {
        Voucher::where('idtenant', $this->tenant()->id)->findOrFail($this->voucherId());

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_replace(parent::rules(), ['is_active' => 'required|boolean']);
    }

    protected function uniqueCode(): Unique
    {
        return parent::uniqueCode()->ignore($this->voucherId());
    }

    private function voucherId(): int
    {
        return (int) $this->route('id');
    }
}
