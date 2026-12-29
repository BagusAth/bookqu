<?php

declare(strict_types=1);

namespace App\Http\Requests\Payout;

use App\Domain\Payout\PayoutMinimum;
use App\Support\Rupiah;
use App\Traits\ResolvesOwnerTenant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RequestPayoutRequest extends FormRequest
{
    use ResolvesOwnerTenant;

    public function authorize(): bool
    {
        return $this->resolveTenant() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $tenantId = $this->resolveTenant()?->id;

        return [
            'request_key' => ['required', 'uuid'],
            'payout_account_id' => [
                'required',
                'integer',
                Rule::exists('tenant_payout_accounts', 'id')
                    ->where('idtenant', $tenantId)
                    ->whereNull('deleted_at'),
            ],
            'jumlah' => ['required', 'integer', 'min:'.$this->minAmount()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'request_key.required' => 'Pengajuan tidak dapat dikirim. Muat ulang halaman.',
            'request_key.uuid' => 'Pengajuan tidak dapat dikirim. Muat ulang halaman.',
            'payout_account_id.required' => 'Pilih rekening tujuan.',
            'payout_account_id.exists' => 'Rekening ini tidak ada lagi. Pilih yang lain.',
            'jumlah.required' => 'Jumlah pencairan wajib diisi.',
            'jumlah.integer' => 'Jumlah pencairan harus berupa angka bulat.',
            'jumlah.min' => 'Jumlah pencairan minimal '.Rupiah::format($this->minAmount()).'.',
        ];
    }

    private function minAmount(): int
    {
        return PayoutMinimum::for((float) $this->resolveTenant()?->saldo_platform);
    }
}
