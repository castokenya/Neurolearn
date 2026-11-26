<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IqAssessment extends Model
{
    protected $fillable = [
        'student_id',
        'iq_score',
        'cognitive_breakdown',
        'ai_recommended_track',
    ];

    protected function casts(): array
    {
        return [
            'cognitive_breakdown' => 'array',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
