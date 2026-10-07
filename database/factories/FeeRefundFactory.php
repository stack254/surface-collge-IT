<?php

namespace Database\Factories;

use App\Models\FeePayment;
use App\Models\FeeRefund;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class FeeRefundFactory extends Factory
{
    protected $model = FeeRefund::class;

    public function definition(): array
    {
        return ['fee_payment_id' => FeePayment::factory(), 'user_id' => User::factory()->staff(), 'receipt_number' => 'RFND-'.Str::upper(Str::random(10)), 'amount_kes' => 500, 'method' => 'bank', 'reference' => Str::uuid()->toString(), 'active_reference_hash' => hash('sha256', Str::uuid()->toString()), 'refunded_on' => today(), 'reason' => 'Sample partial refund.'];
    }
}
