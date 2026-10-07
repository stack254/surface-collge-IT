<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'slug', 'subject', 'summary', 'description', 'duration_weeks', 'fee_kes', 'curriculum', 'is_published', 'image_path', 'image_alt', 'requirements'];

    protected function casts(): array
    {
        return ['curriculum' => 'array', 'is_published' => 'boolean', 'fee_kes' => 'integer', 'duration_weeks' => 'integer'];
    }

    #[Scope]
    protected function published(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function intakes(): HasMany
    {
        return $this->hasMany(Intake::class);
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
