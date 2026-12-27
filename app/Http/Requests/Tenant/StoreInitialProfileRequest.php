<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use App\Rules\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class StoreInitialProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if (is_scalar($this->nomorhp)) {
            $this->merge(['nomorhp' => PhoneNumber::local((string) $this->nomorhp)]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'namabisnis' => ['required', 'string', 'max:150'],
            'jenisbisnis' => ['required', 'string', 'max:150'],
            'nomorhp' => ['bail', 'required', 'string', new PhoneNumber],
            'alamat' => ['required', 'string', 'max:255'],
        ];
    }
}
