<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentProgressLog extends Model
{
    protected $guarded = [];

    protected $casts = [
        'parent_replied_at' => 'datetime',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function parent()
    {
        return $this->belongsTo(User::class, 'parent_id');
    }
}
