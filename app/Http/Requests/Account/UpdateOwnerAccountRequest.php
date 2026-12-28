<?php

declare(strict_types=1);

namespace App\Http\Requests\Account;

use App\Rules\PhoneNumber;
use Closure;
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
        // An account that only uses Google has nothing to repeat: name and phone are free, the rest waits for a password.
        $hasPassword = $this->user()?->hasPassword() ?? true;

        return [
            'namalengkap' => ['required', 'string', 'max:100'],
            'email' => ['bail', 'required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($userId), function (string $attribute, mixed $value, Closure $fail) use ($hasPassword): void {
                if (! $hasPassword && $this->changesEmail()) {
                    $fail('Buat kata sandi dulu di bagian Cara masuk, baru email bisa diganti.');
                }
            }],
            'nomorhp' => ['bail', 'required', 'string', new PhoneNumber],
            'password' => $hasPassword ? ['nullable', 'string', Password::defaults()] : ['prohibited'],
            // Its own rule instead of `confirmed`, so the message stands at the field that differs.
            'password_confirmation' => $hasPassword ? ['nullable', 'required_with:password', 'same:password'] : ['nullable'],
            'current_password' => $hasPassword
                ? ['bail', Rule::requiredIf(fn (): bool => $this->changesAccount()), 'nullable', 'string', 'current_password']
                : ['nullable'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'password_confirmation.required_with' => 'Ulangi kata sandi baru di sini.',
            'password_confirmation.same' => 'Belum sama dengan kata sandi baru. Ketik lagi.',
            'password.prohibited' => 'Buat kata sandi lewat bagian Cara masuk.',
            'current_password.required' => 'Masukkan kata sandi saat ini untuk menyimpan perubahan akun.',
            'current_password.current_password' => 'Kata sandi saat ini salah.',
        ];
    }

    private function changesAccount(): bool
    {
        $user = $this->user();
        $text = fn (string $key): string => is_scalar($this->input($key)) ? (string) $this->input($key) : '';

        return $this->filled('password')
            || $text('namalengkap') !== (string) $user?->namalengkap
            || $text('nomorhp') !== (string) $user?->nomorhp
            || $this->changesEmail();
    }

    private function changesEmail(): bool
    {
        $email = $this->input('email');

        return strcasecmp(is_scalar($email) ? trim((string) $email) : '', trim((string) $this->user()?->email)) !== 0;
    }
}
