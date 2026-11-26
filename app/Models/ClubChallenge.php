<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClubChallenge extends Model
{
    protected $fillable = [
        'club_id',
        'title',
        'description',
        'challenge_type',
        'rules_text',
        'hint_steps',
        'correct_answer',
        'xp_reward',
    ];

    protected function casts(): array
    {
        return [
            'hint_steps' => 'array',
        ];
    }

    public function club(): BelongsTo
    {
        return $this->belongsTo(Club::class);
    }

    public function hintProgress(): HasMany
    {
        return $this->hasMany(ClubChallengeHint::class);
    }
}
