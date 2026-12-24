<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use App\Rules\PhoneNumber;
use App\Traits\ResolvesOwnerTenant;
use Illuminate\Foundation\Http\FormRequest;

class UpdateBusinessProfileRequest extends FormRequest
{
    use ResolvesOwnerTenant;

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
            'slug' => ['sometimes', 'required', 'string', 'max:150', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D'],
            'business_email' => ['sometimes', 'nullable', 'email', 'max:150'],
            'map_url' => ['sometimes', 'nullable', 'url:http,https', 'max:2048'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:10240'],
        ];
    }
}
