<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    protected $fillable = [
        'user_id',
        'parent_id',
        'class_id',
        'admission_number',
        'gender',
        'stream',
        'profile_photo_path',
        'guardian_name',
        'guardian_phone',
        'is_active',
        'date_of_birth',
        'learning_track',
        'accessibility_mode',
        'visual_pin',
        'audio_narration',
        'sensory_preferences',
        'points',
        'streak_days',
    ];

    protected function casts(): array
    {
        return [
            'audio_narration' => 'boolean',
            'sensory_preferences' => 'array',
            'date_of_birth' => 'date',
            'is_active' => 'boolean',
        ];
    }

    // ─── Accessors ───────────────────────────────────────────────────────────

    /**
     * Kid-friendly label for the learning track, never shows clinical jargon.
     */
    public function getKidTrackLabelAttribute(): string
    {
        return match ($this->learning_track) {
            'high_challenge_2e' => 'Extra Challenge Mode',
            'visual_step_by_step' => 'Picture & Step Guide',
            'audio_guided' => 'Listen & Learn Mode',
            default => 'My Learning Path',
        };
    }

    /**
     * Age group badge: "Ages 5–9" or "Ages 10–14".
     */
    public function getAgeGroupAttribute(): string
    {
        $age = $this->age;

        return ($age !== null && $age >= 10) ? 'Ages 10–14' : 'Ages 5–9';
    }

    /**
     * Calculated age from date_of_birth.
     */
    public function getAgeAttribute(): ?int
    {
        return $this->date_of_birth
            ? (int) $this->date_of_birth->age
            : null;
    }

    /**
     * First name shortcut for friendly greetings.
     */
    public function getFirstNameAttribute(): string
    {
        return explode(' ', trim($this->user->name ?? 'Learner'))[0];
    }

    /**
     * Whether the student prefers audio read-aloud based on track or setting.
     */
    public function getReadAloudEnabledAttribute(): bool
    {
        return $this->audio_narration || $this->learning_track === 'audio_guided';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function iqAssessments(): HasMany
    {
        return $this->hasMany(IqAssessment::class);
    }

    public function clubs(): BelongsToMany
    {
        return $this->belongsToMany(Club::class, 'club_student')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function feePayments()
    {
        return $this->hasMany(FeePayment::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function iepMilestones(): HasMany
    {
        return $this->hasMany(IepMilestone::class);
    }

    public function progressLogs(): HasMany
    {
        return $this->hasMany(StudentProgressLog::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(Result::class);
    }

    public function activities(): BelongsToMany
    {
        return $this->belongsToMany(Activity::class)
            ->withPivot(['status', 'completed_at'])
            ->withTimestamps();
    }

    public function gazettePosts(): HasMany
    {
        return $this->hasMany(GazettePost::class);
    }
}
