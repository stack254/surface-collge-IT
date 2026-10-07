<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class CourseFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->unique()->sentence(3);

        return ['title' => $title, 'slug' => Str::slug($title), 'subject' => 'Web Development', 'summary' => fake()->sentence(), 'description' => fake()->paragraph(), 'duration_weeks' => 12, 'fee_kes' => 25000, 'curriculum' => [['title' => 'Foundations', 'description' => 'Learn the fundamentals.']], 'is_published' => true];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes): array => ['is_published' => false]);
    }
}
