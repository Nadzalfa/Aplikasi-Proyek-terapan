<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Akun;
use App\Models\KasMasuk;
use App\Models\KomponenGaji;
use App\Models\Pegawai;
use App\Models\Siswa;
use App\Models\SumberDana;
use App\Models\User;
use App\Services\KasMasukService;

class DataAwalSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $akun = [
            ['kode' => '1001', 'nama' => 'Kas', 'jenis' => 'aset', 'posisi_normal' => 'debit'],
            ['kode' => '3001', 'nama' => 'Ekuitas Awal', 'jenis' => 'ekuitas', 'posisi_normal' => 'kredit'],
            ['kode' => '4001', 'nama' => 'Pendapatan SPP', 'jenis' => 'pendapatan', 'posisi_normal' => 'kredit'],
            ['kode' => '4002', 'nama' => 'Pendapatan Dana BOS', 'jenis' => 'pendapatan', 'posisi_normal' => 'kredit'],
            ['kode' => '4003', 'nama' => 'Pendapatan Donatur', 'jenis' => 'pendapatan', 'posisi_normal' => 'kredit'],
            ['kode' => '5001', 'nama' => 'Beban Penggajian', 'jenis' => 'beban', 'posisi_normal' => 'debit'],

        ];
        foreach ($akun as $data) {
            Akun::updateOrCreate(['kode' => $data['kode']], $data);
        }

        $sumberDanaBos = SumberDana::updateOrCreate(
            ['jenis' => 'Dana BOS', 'nama' => 'Dana BOS'],
            ['keterangan' => 'Sumber dana bantuan operasional sekolah', 'tanggal' => now()->toDateString(), 'nominal' => 50000000, 'aktif' => true]
        );
        $sumberDanaDonatur = SumberDana::updateOrCreate(
            ['jenis' => 'Donatur', 'nama' => 'Donatur Umum'],
            ['keterangan' => 'Sumber dana donatur umum', 'tanggal' => now()->toDateString(), 'nominal' => 50000000, 'aktif' => true]
        );

        $penggunaId = User::where('email', 'bendahara@slbminibakti.sch.id')->value('id');
        if ($penggunaId === null) {
            throw new \RuntimeException('Akun pengguna harus disemai sebelum DataAwalSeeder.');
        }

        $kasMasukService = app(KasMasukService::class);
        foreach ([$sumberDanaBos, $sumberDanaDonatur] as $sumberDana) {
            if (KasMasuk::where('sumber_dana_id', $sumberDana->id)->exists()) {
                continue;
            }

            $kasMasukService->simpan([
                'jenis_sumber' => $sumberDana->jenis,
                'sumber_dana_id' => $sumberDana->id,
                'tanggal' => $sumberDana->tanggal->toDateString(),
                'nominal' => $sumberDana->nominal,
                'keterangan' => 'Kas masuk otomatis dari master sumber dana ' . $sumberDana->nama,
            ], (int) $penggunaId);
        }

        Siswa::updateOrCreate(
            ['nis' => '2026001'],
            ['nama' => 'Ahmad Rizki', 'jenjang' => 'SMALB', 'kelas' => '1', 'jenis_kelamin' => 'Laki-laki', 'nominal_spp' => 625000, 'periode_mulai' => '2026-01-01', 'periode_selesai' => '2027-12-31', 'aktif' => true]
        );
        Siswa::updateOrCreate(
            ['nis' => '2026002'],
            ['nama' => 'Siti Aminah', 'jenjang' => 'SMALB', 'kelas' => '2', 'jenis_kelamin' => 'Perempuan', 'nominal_spp' => 625000, 'periode_mulai' => '2026-01-01', 'periode_selesai' => '2027-12-31', 'aktif' => true]
        );

        $pegawai = Pegawai::updateOrCreate(
            ['nip' => '198501012010011001'],
            ['nama' => 'Budi Santoso', 'jabatan' => 'Staf', 'aktif' => true]
        );
        KomponenGaji::updateOrCreate(
            ['pegawai_id' => $pegawai->id, 'berlaku_mulai' => '2026-01-01'],
            ['gaji_pokok' => 3500000, 'tunjangan' => 750000, 'tunjangan_transportasi' => 300000, 'tunjangan_bpjs' => 150000, 'tunjangan_lain' => 300000, 'aktif' => true]
        );

        $pegawai = Pegawai::updateOrCreate(
            ['nip' => '199002022015021002'],
            ['nama' => 'Dewi Lestari', 'jabatan' => 'Guru', 'aktif' => true]
        );
        KomponenGaji::updateOrCreate(
            ['pegawai_id' => $pegawai->id, 'berlaku_mulai' => '2026-01-01'],
            ['gaji_pokok' => 4200000, 'tunjangan' => 900000, 'tunjangan_transportasi' => 350000, 'tunjangan_bpjs' => 200000, 'tunjangan_lain' => 350000, 'aktif' => true]
        );
    }
}
