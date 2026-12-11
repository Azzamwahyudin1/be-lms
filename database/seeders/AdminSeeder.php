<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('users')->updateOrInsert(
            ['email' => 'lolease941@gmail.com'],
            [
                'nama_lengkap' => 'Super Administrator',
                'password_hash' => Hash::make('lmstugas21@'),
                'role' => 'admin',
                'status_akun' => 'aktif',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }
}
