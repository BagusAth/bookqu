<?php

namespace Database\Factories;

use App\Domain\Landing\LandingDesign;
use App\Models\Tenant;
use App\Models\TenantLandingPage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TenantLandingPage>
 */
class TenantLandingPageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'idtenant' => Tenant::factory(),
            'draft' => LandingDesign::default('arena'),
            'published' => null,
            'published_at' => null,
        ];
    }

    /** @param array<string, mixed> $design settings, completed by LandingDesign */
    public function design(array $design): static
    {
        return $this->state(fn (): array => ['draft' => LandingDesign::normalize($design)]);
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes): array => ['published' => $attributes['draft'], 'published_at' => now()]);
    }
}
