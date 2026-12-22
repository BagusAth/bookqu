<?php

declare(strict_types=1);

namespace App\Http\Requests\AdditionalItem;

use App\Models\AdditionalItem;

class UpdateAdditionalItemRequest extends StoreAdditionalItemRequest
{
    /** Another business's add-on is a 404 before its form is validated. */
    public function authorize(): bool
    {
        AdditionalItem::where('idtenant', $this->tenant()->id)->findOrFail((int) $this->route('id'));

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_replace(parent::rules(), ['is_active' => 'required|boolean']);
    }
}
