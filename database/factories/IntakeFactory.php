<?php

namespace Database\Factories;

use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

class IntakeFactory extends Factory
{
    public function definition(): array
    {
        return ['course_id' => Course::factory(), 'name' => 'Upcoming intake', 'starts_on' => today()->addMonth(), 'deadline_on' => today()->addWeeks(2), 'schedule' => 'Monday and Wednesday, 17:00–19:00 EAT', 'format' => 'in_person', 'capacity' => 12, 'status' => 'open'];
    }
}
