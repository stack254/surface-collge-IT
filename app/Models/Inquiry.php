<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Inquiry extends Model
{
    use HasFactory;

    protected $fillable = ['course_id', 'name', 'email', 'phone', 'message', 'consented_at'];

    protected $hidden = ['name', 'email', 'phone', 'message'];

    protected function casts(): array
    {
        return ['consented_at' => 'datetime', 'follow_up_on' => 'date'];
    }

    public const STATUSES = ['new', 'contacted', 'qualified', 'closed'];

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function notes(): MorphMany
    {
        return $this->morphMany(StaffNote::class, 'notable');
    }

    public function application(): HasOne
    {
        return $this->hasOne(CollegeApplication::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
