<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeRefund extends Model
{
    use HasFactory;

    protected $fillable = ['amount_kes', 'method', 'reference', 'refunded_on', 'reason', 'user_id'];

    protected $hidden = ['void_reason'];

    protected function casts(): array
    {
        return ['amount_kes' => 'integer', 'refunded_on' => 'date', 'voided_at' => 'datetime'];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(FeePayment::class, 'fee_payment_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
