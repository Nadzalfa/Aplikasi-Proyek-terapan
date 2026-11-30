<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PeranDanHakAksesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $izin = [
            'kelola siswa',
            'kelola pegawai',
            'kelola komponen gaji',
            'kelola kas masuk',
            'kelola penggajian',
            'setujui penggajian',
            'konfirmasi pembayaran',
            'kelola coa',
            'lihat laporan',
            'lihat log aktivitas',
        ];

        foreach ($izin as $namaIzin) {
            Permission::findOrCreate($namaIzin);
        }
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $admin = Role::findOrCreate('Admin Keuangan');
        $admin->syncPermissions($izin);

        $pimpinan = Role::findOrCreate('Pimpinan');
        $pimpinan->syncPermissions([
            'setujui penggajian',
            'lihat laporan',
            'lihat log aktivitas',
        ]);
    }
}
