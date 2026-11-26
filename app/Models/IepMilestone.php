<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IepMilestone extends Model
{
    protected $guarded = [];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
