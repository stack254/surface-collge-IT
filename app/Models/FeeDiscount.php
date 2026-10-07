<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeDiscount extends Model
{
    use HasFactory;

    protected $fillable = ['label', 'type', 'value', 'reason', 'user_id'];

    protected $hidden = ['reason', 'void_reason'];

    protected function casts(): array
    {
        return ['amount_kes' => 'integer', 'value' => 'integer', 'voided_at' => 'datetime'];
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
