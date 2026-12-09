<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Seed 4 akun pengguna resmi PT DID Grup Indonesia sesuai Subbab 2.3 (User Analysis):
     * 1. Pengambil Keputusan & Penilai Pakar (direktur): Ida Fitriyah & Moh. Ambali
     * 2. Administrator Sistem (admin): Fitri
     * 3. Pengguna Operasional / Referensi Penawaran (marketing): Dodi Purnama
     */
    public function run(): void
    {
        $users = [
            [
                'email' => 'direkturdid@gmail.com',
                'name' => 'Ida Fitriyah',
                'role' => User::ROLE_DIREKTUR,
                'jabatan' => 'Direktur Utama',
                'password' => 'direkturganteng123',
            ],
            [
                'email' => 'pemasarandid@gmail.com',
                'name' => 'Moh. Ambali',
                'role' => User::ROLE_DIREKTUR,
                'jabatan' => 'Direktur Pemasaran',
                'password' => 'direkturganteng123',
            ],
            [
                'email' => 'admindid@gmail.com',
                'name' => 'Fitri',
                'role' => User::ROLE_ADMIN,
                'jabatan' => 'Admin Sistem',
                'password' => 'adminganteng123',
            ],
            [
                'email' => 'marketingdid@gmail.com',
                'name' => 'Dodi Purnama',
                'role' => User::ROLE_MARKETING,
                'jabatan' => 'Marketing',
                'password' => 'marketing123',
            ],
        ];

        foreach ($users as $data) {
            User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'role' => $data['role'],
                    'jabatan' => $data['jabatan'],
                    'password' => Hash::make($data['password']),
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}
