<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Seed akun admin resmi PT DID Grup Indonesia.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admindid@gmail.com'],
            [
                'name' => 'Admin PT DID Grup',
                'password' => Hash::make('adminganteng123'),
                'email_verified_at' => now(),
            ]
        );
    }
}
