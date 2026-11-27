<?php

namespace Database\Seeders;

use App\Models\SchoolClass;
use Illuminate\Database\Seeder;

class GradeClassSeeder extends Seeder
{
    public function run(): void
    {
        foreach (SchoolClass::GRADE_NAMES as $grade) {
            SchoolClass::firstOrCreate(
                ['name' => $grade],
                ['support_tier' => 'Inclusive'],
            );
        }
    }
}
