<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Applicant extends Authenticatable
{
    use HasFactory;

    protected $fillable = ['email', 'email_verified_at'];

    protected $hidden = ['email'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime'];
    }

    public function applications(): HasMany
    {
        return $this->hasMany(CollegeApplication::class);
    }
}
