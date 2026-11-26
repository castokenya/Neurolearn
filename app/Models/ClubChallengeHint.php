<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClubChallengeHint extends Model
{
    protected $fillable = [
        'club_challenge_id',
        'student_id',
        'hint_level',
    ];

    public function challenge(): BelongsTo
    {
        return $this->belongsTo(ClubChallenge::class, 'club_challenge_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
