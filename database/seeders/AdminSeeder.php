<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Seeder akun admin utama (idempotent).
     * Password default: "password".
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'adminharkat@gmail.com'],
            [
                'name'              => 'Admin Harkat',
                'password'          => Hash::make('password'),
                'role'              => 2,
                'no_hp'             => null,
                'alamat'            => null,
                'asal_kota'         => null,
                'email_verified_at' => now(),
            ]
        );
    }
}
