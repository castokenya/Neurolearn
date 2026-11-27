<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $password = config('admin.password');
        if (!is_string($password) || strlen($password) < 12) {
            throw new RuntimeException('Set ADMIN_PASSWORD to a unique password of at least 12 characters before seeding the admin account.');
        }

        User::updateOrCreate(
            ['email' => 'admin@neurolearn.ac.ke'],
            [
                'name'     => 'School Director',
                'role'     => 'admin',
                'phone'    => '+254 700 000 001',
                'password' => Hash::make($password),
            ]
        );
    }
}
