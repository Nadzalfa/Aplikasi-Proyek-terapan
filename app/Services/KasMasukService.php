<?php

namespace App\Services;

use App\Models\Akun;
use App\Models\KasMasuk;
use App\Models\Siswa;
use App\Models\SumberDana;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class KasMasukService
{
    public function __construct(
        private PencatatanJurnalService $jurnal,
        private LogAktivitasService $log
    ) {}

    public function simpanBanyakSpp(array $data, ?int $penggunaId = null): array
    {
        $penggunaId ??= auth()->id();
        if ($penggunaId === null) {
            throw new InvalidArgumentException('Pengguna pencatat kas masuk wajib tersedia.');
        }

        $pathBukti = null;
        $buktiDisimpan = false;
        $buktiTransfer = $data['bukti_transfer'] ?? null;
        if (($data['metode_pembayaran'] ?? 'Cash') === 'Transfer') {
            if ($buktiTransfer instanceof UploadedFile) {
                $pathBukti = $buktiTransfer->store('bukti-transfer', 'local');
                if (!is_string($pathBukti)) {
                    throw new RuntimeException('Bukti transfer gagal disimpan.');
                }
                $buktiDisimpan = true;
            } elseif (is_string($buktiTransfer)) {
                $pathBukti = $buktiTransfer;
            }
        }

        try {
            return DB::transaction(function () use ($data, $penggunaId, $pathBukti) {
                $transaksi = [];
                foreach ($data['periode_spp'] as $periode) {
                    $transaksi[] = $this->simpan([
                        ...$data,
                        'jenis_sumber' => 'SPP',
                        'periode_spp' => $periode,
                        'bukti_transfer' => $pathBukti,
                    ], $penggunaId);
                }

                return $transaksi;
            });
        } catch (Throwable $exception) {
            if ($buktiDisimpan && !Storage::disk('local')->delete($pathBukti)) {
                report(new RuntimeException('Bukti transfer gagal dibersihkan setelah pembayaran SPP massal gagal.'));
            }

            throw $exception;
        }
    }

    public function simpan(array $data, ?int $penggunaId = null): KasMasuk
    {
        if ($data['jenis_sumber'] === 'SPP' && empty($data['periode_spp'])) {
            throw new InvalidArgumentException('Periode SPP wajib diisi.');
        }

        if ($data['jenis_sumber'] !== 'SPP' && (float) ($data['nominal'] ?? 0) <= 0) {
            throw new InvalidArgumentException('Nominal kas masuk harus lebih besar dari nol.');
        }
        $pathBukti = null;
        if (($data['metode_pembayaran'] ?? 'Cash') === 'Transfer') {
            if (isset($data['bukti_transfer']) && $data['bukti_transfer'] instanceof \Illuminate\Http\UploadedFile) {
                $pathBukti = $data['bukti_transfer']->store('bukti-transfer', 'local');
            } elseif (is_string($data['bukti_transfer'] ?? null)) {
                $pathBukti = $data['bukti_transfer'];
            }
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

        return DB::transaction(function () use ($data, $sumberDana, $penggunaId, $pathBukti) {
            $kas = Akun::where('kode', '1001')->lockForUpdate()->firstOrFail();
            $siswa = null;

            if ($data['jenis_sumber'] === 'SPP') {
                $siswa = Siswa::whereKey($data['siswa_id'])->lockForUpdate()->firstOrFail();
                if (!$siswa->aktif) {
                    throw new InvalidArgumentException('Pembayaran SPP hanya dapat dicatat untuk siswa aktif.');
                }
                $nominalSpp = $siswa->nominal_spp !== null
                    ? (float) $siswa->nominal_spp
                    : (float) ($data['nominal'] ?? 0);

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
                'nomor_transaksi' => 'KM-' . (string) Str::ulid(),
                'jenis_sumber' => $data['jenis_sumber'],
                'jenjang' => $siswa?->jenjang,
                'siswa_id' => $data['jenis_sumber'] === 'SPP' ? $data['siswa_id'] : null,
                'sumber_dana_id' => $data['jenis_sumber'] === 'SPP' ? null : ($data['sumber_dana_id'] ?? null),
                'nama_sumber' => $data['jenis_sumber'] === 'SPP' ? null : $sumberDana->nama,
                'tanggal' => $data['tanggal'],
                'nominal' => $data['jenis_sumber'] === 'SPP' ? $nominalSpp : $data['nominal'],
                'keterangan' => $data['keterangan'] ?? null,
                'metode_pembayaran' => $data['metode_pembayaran'] ?? 'Cash',
                'nama_bank' => ($data['metode_pembayaran'] ?? 'Cash') === 'Transfer' ? ($data['nama_bank'] ?? null) : null,
                'nomor_rekening' => ($data['metode_pembayaran'] ?? 'Cash') === 'Transfer' ? ($data['nomor_rekening'] ?? null) : null,
                'bukti_transfer' => $pathBukti,
                'dibuat_oleh' => $penggunaId,
            ]);
            if ($data['jenis_sumber'] === 'SPP') {
                DB::table('kas_masuk')
                    ->where('id', $kasMasuk->id)
                    ->update(['periode_spp' => $periodeSpp->toDateString()]);
                $kasMasuk->periode_spp = $periodeSpp;
            }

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
                    ['akun_id' => $kas->id, 'debit' => $kasMasuk->nominal, 'kredit' => 0],
                    ['akun_id' => $pendapatan->id, 'debit' => 0, 'kredit' => $kasMasuk->nominal],
                ],
                $penggunaId
            );
            $this->log->catat('MENAMBAH', 'Kas Masuk', $kasMasuk->id, 'Mencatat kas masuk ' . $kasMasuk->nomor_transaksi, $penggunaId);
            return $kasMasuk;
        });
    }
}
