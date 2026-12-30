<?php

namespace Database\Seeders;

use App\Models\Supir;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SupirSeeder extends Seeder
{
    /**
     * Seeder akun sopir tambahan berakhiran @gmail.com (idempotent).
     * Password default: "password".
     */
    public function run(): void
    {
        $drivers = [
            ['Agus Santoso',   'agussupir@gmail.com', '081234567803', 'Jl. Magelang Km 6, Sleman',    'Yogyakarta'],
            ['Dedi Kurniawan', 'dedisupir@gmail.com', '081234567804', 'Jl. Parangtritis Km 4, Bantul', 'Yogyakarta'],
            ['Eko Prasetyo',   'ekosupir@gmail.com',  '081234567805', 'Jl. Solo Km 7, Sleman',         'Yogyakarta'],
        ];

        foreach ($drivers as [$name, $email, $noHp, $alamat, $kota]) {
            $user = User::updateOrCreate(['email' => $email], [
                'name'              => $name,
                'password'          => Hash::make('password'),
                'role'              => 3,
                'no_hp'             => $noHp,
                'alamat'            => $alamat,
                'asal_kota'         => $kota,
                'email_verified_at' => now(),
            ]);

            Supir::firstOrCreate(
                ['user_id' => $user->id],
                ['status' => 1, 'status_approval' => 1]
            );
        }

        // Pastikan seluruh user ber-role sopir juga memiliki baris di tabel supirs
        foreach (User::where('role', 3)->get() as $user) {
            Supir::firstOrCreate(
                ['user_id' => $user->id],
                ['status' => 1, 'status_approval' => 1]
            );
        }
    }
}
