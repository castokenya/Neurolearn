<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@neurolearn.ac.ke'],
            [
                'name'     => 'School Director',
                'role'     => 'admin',
                'phone'    => '+254 700 000 001',
                'password' => Hash::make('password123'),
            ]
        );
    }
}
