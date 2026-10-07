<?php

namespace Database\Factories;

use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

class InquiryFactory extends Factory
{
    public function definition(): array
    {
        return ['course_id' => Course::factory(), 'name' => fake()->name(), 'email' => fake()->safeEmail(), 'phone' => null, 'message' => fake()->sentence(), 'consented_at' => now()];
    }
}
