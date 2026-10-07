<?php

namespace Database\Factories;

use App\Models\Enrollment;
use App\Models\FeePayment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class FeePaymentFactory extends Factory
{
    protected $model = FeePayment::class;

    public function definition(): array
    {
        return ['enrollment_id' => Enrollment::factory(), 'user_id' => User::factory()->staff(), 'receipt_number' => 'RCT-'.Str::upper(Str::random(10)), 'amount_kes' => 1000, 'method' => 'bank', 'reference' => Str::uuid()->toString(), 'paid_on' => today()];
    }
}
