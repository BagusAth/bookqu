<?php

declare(strict_types=1);

namespace App\Http\Requests\Account;

use App\Rules\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateOwnerAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $userId = $this->user()?->id;

        return [
            'namalengkap' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($userId)],
            'nomorhp' => ['bail', 'required', 'string', new PhoneNumber],
            'password' => ['nullable', 'string', 'confirmed', Password::defaults()],
            'current_password' => ['bail', Rule::requiredIf(fn (): bool => $this->changesAccount()), 'nullable', 'string', 'current_password'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.required' => 'Masukkan kata sandi saat ini untuk menyimpan perubahan akun.',
            'current_password.current_password' => 'Kata sandi saat ini salah.',
        ];
    }

    private function changesAccount(): bool
    {
        $user = $this->user();
        $currentEmail = (string) ($user->email ?? '');
        $text = fn (string $key): string => is_scalar($this->input($key)) ? (string) $this->input($key) : '';

        return $this->filled('password')
            || $text('namalengkap') !== (string) $user?->namalengkap
            || $text('nomorhp') !== (string) $user?->nomorhp
            || strcasecmp(trim($text('email')), trim($currentEmail)) !== 0;
    }
}
