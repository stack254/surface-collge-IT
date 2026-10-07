<?php

namespace Database\Factories;

use App\Models\Enrollment;
use App\Models\FeeDiscount;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class FeeDiscountFactory extends Factory
{
    protected $model = FeeDiscount::class;

    public function definition(): array
    {
        return ['enrollment_id' => Enrollment::factory(), 'user_id' => User::factory()->staff(), 'reference_number' => 'DISC-'.Str::upper(Str::random(10)), 'request_key' => Str::uuid()->toString(), 'label' => 'Sample scholarship', 'type' => 'fixed', 'value' => 1000, 'amount_kes' => 1000, 'reason' => 'Approved sample scholarship.'];
    }
}
