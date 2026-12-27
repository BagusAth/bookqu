<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

/**
 * Turning two-step verification off needs the password and a code (BQ-193).
 */
class DisableTwoFactorRequest extends StartTwoFactorRequest
{
    public const ERROR_BAG = 'disableTwoFactor';

    protected $errorBag = self::ERROR_BAG;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return parent::rules() + [
            'code' => ['required', 'string', 'max:20'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return parent::messages() + [
            'code.required' => 'Masukkan kode dari aplikasi authenticator atau kode cadangan.',
        ];
    }

    public function code(): string
    {
        return (string) $this->validated('code');
    }
}
