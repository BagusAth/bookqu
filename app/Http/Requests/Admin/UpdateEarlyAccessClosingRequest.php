<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

/**
 * New closing time of early access sign-ups (FR-ADMIN-006). A past time closes them at once.
 */
final class UpdateEarlyAccessClosingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['closes_at' => ['required', 'date_format:Y-m-d\TH:i', 'before:2100-01-01']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['closes_at.*' => 'Isi tanggal dan jam tutup yang benar.'];
    }

    public function closesAt(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->string('closes_at')->toString(), 'Asia/Jakarta');
    }
}
