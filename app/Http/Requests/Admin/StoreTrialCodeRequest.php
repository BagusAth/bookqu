<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class StoreTrialCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => mb_strtoupper(trim($this->input('code')))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'min:4', 'max:40', 'regex:/\A[A-Z0-9-]+\z/', 'unique:trial_codes,code'],
            'trial_days' => ['required', 'integer', 'between:1,90'],
            'max_uses' => ['required', 'integer', 'between:1,10000'],
            'expires_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'code.regex' => 'Kode hanya boleh berisi huruf, angka, dan tanda hubung.',
            'code.unique' => 'Kode ini sudah ada.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['code' => 'kode', 'trial_days' => 'lama uji coba', 'max_uses' => 'jumlah pemakaian', 'expires_on' => 'tanggal berakhir'];
    }

    /** @return array{code: string, trial_days: int, max_uses: int, expires_at: Carbon, created_by: int} */
    public function trialCode(): array
    {
        return [
            'code' => $this->string('code')->toString(),
            'trial_days' => $this->integer('trial_days'),
            'max_uses' => $this->integer('max_uses'),
            'expires_at' => Carbon::parse($this->string('expires_on')->toString(), 'Asia/Jakarta')->endOfDay()->startOfSecond(),
            'created_by' => (int) $this->user()?->id,
        ];
    }
}
