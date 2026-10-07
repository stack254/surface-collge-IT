<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;

class CollegeApplication extends Model
{
    use HasFactory;

    protected $fillable = ['intake_id', 'inquiry_id', 'name', 'email', 'phone', 'education', 'statement'];

    public const TRANSITIONS = ['submitted' => ['reviewed', 'declined'], 'reviewed' => ['offered', 'declined'], 'offered' => ['accepted', 'declined'], 'accepted' => ['withdrawn'], 'declined' => [], 'withdrawn' => []];

    protected $hidden = ['name', 'email', 'phone'];

    protected static function booted(): void
    {
        static::creating(function (CollegeApplication $application): void {
            $application->reference = 'SCI-'.now()->format('Y').'-'.Str::upper(Str::random(10));
            $application->email = Str::lower($application->email);
        });
    }

    protected function casts(): array
    {
        return ['consented_at' => 'datetime', 'offered_at' => 'datetime', 'offer_fee_kes' => 'integer', 'admissions_snapshot' => 'array', 'offer_details' => 'array', 'offer_expires_at' => 'datetime', 'offer_accepted_at' => 'datetime'];
    }

    public function offerFingerprint(): string
    {
        return hash('sha256', json_encode([$this->offer_details['terms'] ?? '', $this->offer_details['enrollment_instructions'] ?? '', $this->offer_fee_kes, $this->offer_expires_at?->toIso8601String(), $this->offered_at?->toIso8601String()], JSON_THROW_ON_ERROR));
    }

    public function hasOutstandingRequiredDocuments(): bool
    {
        return $this->documents()->where('is_required', true)->where('status', '!=', 'approved')->exists();
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ApplicationDocument::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ApplicationMessage::class);
    }

    public function enrollment(): HasOne
    {
        return $this->hasOne(Enrollment::class);
    }

    public function intake(): BelongsTo
    {
        return $this->belongsTo(Intake::class);
    }

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class);
    }

    public function notes(): MorphMany
    {
        return $this->morphMany(StaffNote::class, 'notable');
    }
}
