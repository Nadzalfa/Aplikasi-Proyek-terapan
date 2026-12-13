<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AkunPenggunaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $emailBendahara = config('seeders.bendahara_email');
        $emailKepalaSekolah = config('seeders.kepala_sekolah_email');
        $passwordBendahara = config('seeders.bendahara_password');
        $passwordKepalaSekolah = config('seeders.kepala_sekolah_password');

        if (app()->environment('testing')) {
            $passwordBendahara = $passwordBendahara ?: bin2hex(random_bytes(32));
            $passwordKepalaSekolah = $passwordKepalaSekolah ?: bin2hex(random_bytes(32));
        }

        if (!is_string($passwordBendahara) || $passwordBendahara === ''
            || !is_string($passwordKepalaSekolah) || $passwordKepalaSekolah === '') {
            throw new \RuntimeException(
                'Set BENDAHARA_PASSWORD and KEPALA_SEKOLAH_PASSWORD in .env before seeding users.'
            );
        }

        $admin = User::updateOrCreate(
            ['email' => $emailBendahara],
            ['name' => 'Bendahara', 'password' => Hash::make($passwordBendahara)]
        );
        $admin->syncRoles(['Admin Keuangan']);

        $pimpinan = User::updateOrCreate(
            ['email' => $emailKepalaSekolah],
            ['name' => 'Kepsek', 'password' => Hash::make($passwordKepalaSekolah)]
        );
        $pimpinan->syncRoles(['Pimpinan']);
    }
}
