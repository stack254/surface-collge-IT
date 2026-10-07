<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationDocument extends Model
{
    protected $fillable = ['label', 'instructions', 'requested_by', 'is_required'];

    protected $hidden = ['path', 'original_name'];

    protected function casts(): array
    {
        return ['is_required' => 'boolean'];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(CollegeApplication::class, 'college_application_id');
    }
}
