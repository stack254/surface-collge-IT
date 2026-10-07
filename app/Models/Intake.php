<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Intake extends Model
{
    use HasFactory;

    protected $fillable = ['course_id', 'name', 'starts_on', 'deadline_on', 'schedule', 'format', 'capacity', 'status', 'offer_deadline_on'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'deadline_on' => 'date', 'capacity' => 'integer', 'is_demo' => 'boolean', 'admissions_policy' => 'array', 'offer_deadline_on' => 'date'];
    }

    public const STATUSES = ['draft', 'open', 'closed'];

    public function scopeVisibleToApplicants(Builder $query): void
    {
        if (! app()->environment('local') || ! config('college.demo')) {
            $query->where('is_demo', false);
        }
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(CollegeApplication::class);
    }
}
