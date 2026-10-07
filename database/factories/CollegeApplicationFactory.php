<?php

namespace Database\Factories;

use App\Models\Intake;
use Illuminate\Database\Eloquent\Factories\Factory;

class CollegeApplicationFactory extends Factory
{
    public function definition(): array
    {
        return ['intake_id' => Intake::factory(), 'name' => fake()->name(), 'email' => fake()->safeEmail(), 'phone' => null, 'status' => 'submitted'];
    }
}
