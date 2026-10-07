<?php

namespace Database\Factories;

use App\Models\CollegeApplication;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class EnrollmentFactory extends Factory
{
    protected $model = Enrollment::class;

    public function definition(): array
    {
        return ['college_application_id' => CollegeApplication::factory()->state(['status' => 'accepted']), 'user_id' => User::factory()->staff(), 'student_number' => 'SC-'.Str::upper(Str::random(10)), 'fee_kes' => 10000];
    }
}
