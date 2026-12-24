<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use App\Actions\Tenant\SaveLandingPage;
use App\Domain\Landing\LandingDesign;
use App\Traits\ResolvesOwnerTenant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * One change from the landing page editor (D-036, FR-PUBLIC-007). The draft must name a known template and known
 * sections. LandingDesign completes the rest, and SaveLandingPage drops images, services and promos that are not of
 * this business. Premium is enforced by the route.
 */
class SaveLandingPageRequest extends FormRequest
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
        return [
            'action' => ['required', 'string', Rule::in(SaveLandingPage::ACTIONS)],
            'revision' => ['required', 'integer', 'min:0'],
            'design' => ['nullable', 'required_if:action,save', 'array:version,template,theme,sections'],
            'design.template' => ['required_with:design', 'string', Rule::in(array_keys(LandingDesign::TEMPLATES))],
            'design.theme' => ['nullable', 'array'],
            'design.sections' => ['nullable', 'array', 'max:'.(count(LandingDesign::SECTIONS) + LandingDesign::MAX_FREE_SECTIONS)],
            'design.sections.*.type' => ['required', 'string', Rule::in(array_keys(LandingDesign::SECTIONS))],
        ];
    }

    /** @return array<string, mixed>|null The draft with every value checked, or null when the action needs none. */
    public function design(): ?array
    {
        $design = $this->input('design');

        return is_array($design) ? LandingDesign::normalize($design) : null;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'design.template.in' => 'Pilih salah satu template yang tersedia.',
            'design.sections.*.type.in' => 'Pilih bagian dari daftar yang tersedia.',
        ];
    }
}
