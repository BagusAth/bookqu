<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

/**
 * An authenticator code (6 digits) or a recovery code (BQ-177). Whether it is right is decided
 * by `VerifyAdminTwoFactor`.
 */
class TwoFactorCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:20'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Masukkan kode dari aplikasi authenticator.',
        ];
    }

    public function code(): string
    {
        return (string) $this->validated('code');
    }
}
