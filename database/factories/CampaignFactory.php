<?php

namespace Database\Factories;

use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

class CampaignFactory extends Factory
{
    public function definition(): array
    {
        return ['course_id' => Course::factory(), 'title' => 'Course campaign', 'slug' => fake()->unique()->slug(), 'headline' => 'Build your next skill', 'body' => 'Explore the next step in your learning journey.', 'is_published' => false];
    }
}
