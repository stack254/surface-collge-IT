<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeePayment extends Model
{
    use HasFactory;

    protected $fillable = ['amount_kes', 'method', 'reference', 'paid_on', 'user_id'];

    protected function casts(): array
    {
        return ['paid_on' => 'date', 'voided_at' => 'datetime'];
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(FeeRefund::class);
    }

    public function refundableAmount(): int
    {
        if ($this->voided_at) {
            return 0;
        }
        $refunded = $this->relationLoaded('refunds') ? $this->refunds->filter(fn (FeeRefund $refund): bool => $refund->voided_at === null)->sum('amount_kes') : $this->refunds()->whereNull('voided_at')->sum('amount_kes');

        return max(0, $this->amount_kes - (int) $refunded);
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
