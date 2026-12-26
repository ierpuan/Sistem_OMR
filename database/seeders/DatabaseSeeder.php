<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Ganti kata sandi setelah login pertama.
        User::updateOrCreate(
            ['email' => 'admin@sekolah.test'],
            [
                'name' => 'Administrator',
                'role' => User::ROLE_ADMIN,
                'password' => 'password',
            ]
        );

        User::updateOrCreate(
            ['email' => 'guru@sekolah.test'],
            [
                'name' => 'Guru Contoh',
                'nip' => '198001012005011001',
                'role' => User::ROLE_GURU,
                'password' => 'password',
            ]
        );
    }
}
