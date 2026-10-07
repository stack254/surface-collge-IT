<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Enrollment extends Model
{
    use HasFactory;

    protected $fillable = ['college_application_id', 'user_id', 'fee_kes'];

    public function application(): BelongsTo
    {
        return $this->belongsTo(CollegeApplication::class, 'college_application_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(FeePayment::class);
    }

    public function discounts(): HasMany
    {
        return $this->hasMany(FeeDiscount::class);
    }

    public function refunds(): HasManyThrough
    {
        return $this->hasManyThrough(FeeRefund::class, FeePayment::class);
    }

    public function scopeWithFeeTotals(Builder $query): void
    {
        $query->withSum(['payments as paid_kes' => fn ($query) => $query->whereNull('voided_at')], 'amount_kes')
            ->withSum(['discounts as discounted_kes' => fn ($query) => $query->whereNull('voided_at')], 'amount_kes')
            ->withSum(['refunds as refunded_kes' => fn ($query) => $query->whereNull('fee_refunds.voided_at')], 'fee_refunds.amount_kes');
    }

    public function receivedAmount(): int
    {
        if (array_key_exists('paid_kes', $this->getAttributes())) {
            return (int) $this->paid_kes;
        }
        if ($this->relationLoaded('payments')) {
            return (int) $this->payments->filter(fn (FeePayment $payment): bool => $payment->voided_at === null)->sum('amount_kes');
        }

        return (int) $this->payments()->whereNull('voided_at')->sum('amount_kes');
    }

    public function discountedAmount(): int
    {
        if (array_key_exists('discounted_kes', $this->getAttributes())) {
            return (int) $this->discounted_kes;
        }
        if ($this->relationLoaded('discounts')) {
            return (int) $this->discounts->filter(fn (FeeDiscount $discount): bool => $discount->voided_at === null)->sum('amount_kes');
        }

        return (int) $this->discounts()->whereNull('voided_at')->sum('amount_kes');
    }

    public function refundedAmount(): int
    {
        if (array_key_exists('refunded_kes', $this->getAttributes())) {
            return (int) $this->refunded_kes;
        }
        if ($this->relationLoaded('refunds')) {
            return (int) $this->refunds->filter(fn (FeeRefund $refund): bool => $refund->voided_at === null)->sum('amount_kes');
        }

        return (int) $this->refunds()->whereNull('fee_refunds.voided_at')->sum('fee_refunds.amount_kes');
    }

    public function payableAmount(): int
    {
        return max(0, $this->fee_kes - $this->discountedAmount());
    }

    public function paidAmount(): int
    {
        return max(0, $this->receivedAmount() - $this->refundedAmount());
    }

    public function balance(): int
    {
        return max(0, $this->payableAmount() - $this->paidAmount());
    }

    public function creditAmount(): int
    {
        return max(0, $this->paidAmount() - $this->payableAmount());
    }

    /**
     * @return array{fee: int, discounts: int, payable: int, received: int, refunded: int, net_paid: int, balance: int, credit: int}
     */
    public function financialSummary(): array
    {
        $discounts = $this->discountedAmount();
        $received = $this->receivedAmount();
        $refunded = $this->refundedAmount();
        $payable = max(0, $this->fee_kes - $discounts);
        $netPaid = max(0, $received - $refunded);

        return ['fee' => (int) $this->fee_kes, 'discounts' => $discounts, 'payable' => $payable, 'received' => $received, 'refunded' => $refunded, 'net_paid' => $netPaid, 'balance' => max(0, $payable - $netPaid), 'credit' => max(0, $netPaid - $payable)];
    }
}
