<?php

namespace Database\Factories;

use App\Models\Staff;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Staff>
 */
class StaffFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'idtenant' => Tenant::factory(),
            'name' => fake()->firstName(),
            'is_active' => true,
            'position' => 0,
        ];
    }
}
