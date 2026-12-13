<?php

namespace Database\Factories;

use App\Models\Application;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Application>
 */
class ApplicationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'company_id' => Company::factory(),
            'position' => fake()->jobTitle(),
            'status' => 'wishlist',
            'location' => fake()->optional()->city(),
            'salary' => fake()->optional()->numerify('####/mo'),
            'link' => fake()->optional()->url(),
            'applied_date' => null,
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
