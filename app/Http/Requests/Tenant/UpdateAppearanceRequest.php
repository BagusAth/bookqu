<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use App\Support\HeaderPattern;
use App\Support\StorefrontBranding;
use App\Traits\ResolvesOwnerTenant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Halaman Booking → Tampilan (BQ-142, owner-portal.md §8.9). Values reach the storefront's style
 * block, so each one is an exact allowed value; images come from this business's gallery only.
 */
class UpdateAppearanceRequest extends FormRequest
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
        $ownAsset = Rule::exists('assets', 'id')->where('idtenant', $this->resolveTenant()?->id);

        return [
            'theme_color' => ['nullable', 'string', 'regex:'.StorefrontBranding::COLOR_PATTERN],
            'button_style' => ['nullable', 'string', Rule::in(array_keys(StorefrontBranding::BUTTON_STYLES))],
            'card_style' => ['nullable', 'string', Rule::in(array_keys(StorefrontBranding::CARD_STYLES))],
            'font_family' => ['nullable', 'string', Rule::in(StorefrontBranding::FONTS)],
            'header_pattern' => ['nullable', 'string', Rule::in([HeaderPattern::AUTOMATIC, ...array_keys(HeaderPattern::PATTERNS)])],
            'logo_asset_id' => ['nullable', 'integer', $ownAsset],
            'cover_asset_id' => ['nullable', 'integer', $ownAsset],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'theme_color.regex' => 'Kode warna ditulis dengan tanda # dan 6 angka atau huruf A sampai F, misalnya #5746D9.',
            'header_pattern.in' => 'Pilih salah satu pola header yang tersedia.',
            'logo_asset_id.exists' => 'Pilih logo dari galeri bisnis Anda.',
            'cover_asset_id.exists' => 'Pilih sampul dari galeri bisnis Anda.',
        ];
    }
}
