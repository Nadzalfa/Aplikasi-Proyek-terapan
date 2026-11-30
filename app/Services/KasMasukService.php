<?php

namespace App\Services;

use App\Models\Akun;
use App\Models\KasMasuk;
use App\Models\Siswa;
use App\Models\SumberDana;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class KasMasukService
{
    public function __construct(
        private PencatatanJurnalService $jurnal,
        private LogAktivitasService $log
    ) {}

    public function simpan(array $data): KasMasuk
    {
        if ((float) $data['nominal'] <= 0) {
            throw new InvalidArgumentException('Nominal kas masuk harus lebih besar dari nol.');
        }
        if ($data['jenis_sumber'] !== 'SPP') {
            $sumberDana = SumberDana::findOrFail($data['sumber_dana_id']);
            if ($sumberDana->jenis !== $data['jenis_sumber']) {
                throw new InvalidArgumentException('Jenis sumber dana tidak sesuai dengan sumber yang dipilih.');
            }
            if (!$sumberDana->aktif) {
                throw new InvalidArgumentException('Sumber dana yang dipilih tidak aktif.');
            }
        }

        return DB::transaction(function () use ($data) {
            $siswa = null;
            if ($data['jenis_sumber'] === 'SPP') {
                $siswa = Siswa::whereKey($data['siswa_id'])->lockForUpdate()->firstOrFail();
                if (!$siswa->jenjang) {
                    throw new InvalidArgumentException('Atur jenjang pendidikan siswa sebelum mencatat pembayaran SPP.');
                }
            }

            $kasMasuk = KasMasuk::create([
                'nomor_transaksi' => 'KM-' . now()->format('YmdHis') . '-' . random_int(100, 999),
                'jenis_sumber' => $data['jenis_sumber'],
                'siswa_id' => $data['jenis_sumber'] === 'SPP' ? $data['siswa_id'] : null,
                'jenjang' => $siswa?->jenjang,
                'sumber_dana_id' => $data['jenis_sumber'] === 'SPP' ? null : ($data['sumber_dana_id'] ?? null),
                'nama_sumber' => $data['jenis_sumber'] === 'SPP' ? null : SumberDana::findOrFail($data['sumber_dana_id'])->nama,
                'tanggal' => $data['tanggal'],
                'nominal' => $data['nominal'],
                'keterangan' => $data['keterangan'] ?? null,
                'dibuat_oleh' => auth()->id(),
            ]);

            $kodePendapatan = match ($data['jenis_sumber']) {
                'SPP' => '4001',
                'Dana BOS' => '4002',
                'Donatur' => '4003',
            };
            $kas = Akun::where('kode', '1001')->firstOrFail();
            $pendapatan = Akun::where('kode', $kodePendapatan)->firstOrFail();
            $this->jurnal->buat(
                $data['tanggal'],
                'Kas masuk ' . $data['jenis_sumber'] . ' - ' . $kasMasuk->nomor_transaksi,
                KasMasuk::class,
                $kasMasuk->id,
                [
                    ['akun_id' => $kas->id, 'debit' => $data['nominal'], 'kredit' => 0],
                    ['akun_id' => $pendapatan->id, 'debit' => 0, 'kredit' => $data['nominal']],
                ],
                auth()->id()
            );
            $this->log->catat('MENAMBAH', 'Kas Masuk', $kasMasuk->id, 'Mencatat kas masuk ' . $kasMasuk->nomor_transaksi);
            return $kasMasuk;
        });
    }
}
