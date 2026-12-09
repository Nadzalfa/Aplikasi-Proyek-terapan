<?php

namespace App\Services;

use App\Models\Akun;
use App\Models\KasMasuk;
use App\Models\Siswa;
use App\Models\SumberDana;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class KasMasukService
{
    public function __construct(
        private PencatatanJurnalService $jurnal,
        private LogAktivitasService $log
    ) {}

    public function simpan(array $data, ?int $penggunaId = null): KasMasuk
    {
        if ((float) $data['nominal'] <= 0) {
            throw new InvalidArgumentException('Nominal kas masuk harus lebih besar dari nol.');
        }
        $penggunaId ??= auth()->id();
        if ($penggunaId === null) {
            throw new InvalidArgumentException('Pengguna pencatat kas masuk wajib tersedia.');
        }

        $sumberDana = null;
        if ($data['jenis_sumber'] !== 'SPP') {
            $sumberDana = SumberDana::findOrFail($data['sumber_dana_id']);
            if ($sumberDana->jenis !== $data['jenis_sumber']) {
                throw new InvalidArgumentException('Jenis sumber dana tidak sesuai dengan sumber yang dipilih.');
            }
            if (!$sumberDana->aktif) {
                throw new InvalidArgumentException('Sumber dana yang dipilih tidak aktif.');
            }
        }

        return DB::transaction(function () use ($data, $sumberDana, $penggunaId) {
            $kas = Akun::where('kode', '1001')->lockForUpdate()->firstOrFail();
            $siswa = null;

            if ($data['jenis_sumber'] === 'SPP') {
                $siswa = Siswa::whereKey($data['siswa_id'])->lockForUpdate()->firstOrFail();
                if (!$siswa->aktif) {
                    throw new InvalidArgumentException('Pembayaran SPP hanya dapat dicatat untuk siswa aktif.');
                }

                $periodeSpp = Carbon::parse($data['periode_spp'])->startOfMonth();
                $sudahDibayarBulanIni = KasMasuk::where('jenis_sumber', 'SPP')
                    ->where('siswa_id', $siswa->id)
                    ->where(function ($query) use ($periodeSpp) {
                        $query->whereDate('periode_spp', $periodeSpp->toDateString())
                            ->orWhere(function ($legacyQuery) use ($periodeSpp) {
                                $legacyQuery->whereNull('periode_spp')
                                    ->whereYear('tanggal', $periodeSpp->year)
                                    ->whereMonth('tanggal', $periodeSpp->month);
                            });
                    })
                    ->whereNull('dibatalkan_pada')
                    ->exists();
                if ($sudahDibayarBulanIni) {
                    throw new InvalidArgumentException('Pembayaran SPP siswa ini untuk bulan dan tahun tersebut sudah tercatat.');
                }
            } else {
                $duplikat = KasMasuk::where('jenis_sumber', $data['jenis_sumber'])
                    ->where('sumber_dana_id', $data['sumber_dana_id'])
                    ->whereDate('tanggal', $data['tanggal'])
                    ->where('nominal', $data['nominal'])
                    ->where('keterangan', $data['keterangan'] ?? null)
                    ->whereNull('dibatalkan_pada')
                    ->exists();
                if ($duplikat) {
                    throw new InvalidArgumentException('Transaksi kas masuk yang sama pada tanggal tersebut sudah tercatat.');
                }
            }

            $kasMasuk = KasMasuk::create([
                'nomor_transaksi' => 'KM-' . now()->format('YmdHis') . '-' . random_int(100, 999),
                'jenis_sumber' => $data['jenis_sumber'],
                'jenjang' => $siswa?->jenjang,
                'siswa_id' => $data['jenis_sumber'] === 'SPP' ? $data['siswa_id'] : null,
                'periode_spp' => $data['jenis_sumber'] === 'SPP' ? $periodeSpp : null,
                'sumber_dana_id' => $data['jenis_sumber'] === 'SPP' ? null : ($data['sumber_dana_id'] ?? null),
                'nama_sumber' => $data['jenis_sumber'] === 'SPP' ? null : $sumberDana->nama,
                'tanggal' => $data['tanggal'],
                'nominal' => $data['nominal'],
                'keterangan' => $data['keterangan'] ?? null,
                'dibuat_oleh' => $penggunaId,
            ]);

            $kodePendapatan = match ($data['jenis_sumber']) {
                'SPP' => '4001',
                'Dana BOS' => '4002',
                'Donatur' => '4003',
            };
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
                $penggunaId
            );
            $this->log->catat('MENAMBAH', 'Kas Masuk', $kasMasuk->id, 'Mencatat kas masuk ' . $kasMasuk->nomor_transaksi, $penggunaId);
            return $kasMasuk;
        });
    }
}
