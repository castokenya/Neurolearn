<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Club extends Model
{
    protected $fillable = [
        'name',
        'category',
        'description',
        'meeting_schedule',
        'icon',
        'xp_bonus',
    ];

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'club_student')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function posts(): HasMany
    {
        return $this->hasMany(ClubPost::class);
    }

    public function streams(): HasMany
    {
        return $this->hasMany(ClubStream::class);
    }

    public function challenges(): HasMany
    {
        return $this->hasMany(ClubChallenge::class);
    }
}
