<?php

namespace App\Services;

use App\Models\Pegawai;
use App\Models\DetailPenggajian;
use App\Models\PeriodePenggajian;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PenggajianService
{
    public function __construct(private LogAktivitasService $log) {}

    public function buatPeriode(string $bulan, string $tahun): PeriodePenggajian
    {
        return DB::transaction(function () use ($bulan, $tahun) {
            if (PeriodePenggajian::where('bulan', $bulan)->where('tahun', $tahun)->exists()) {
                throw new InvalidArgumentException('Periode penggajian bulan dan tahun tersebut sudah ada.');
            }

            $periode = PeriodePenggajian::create([
                'bulan' => $bulan,
                'tahun' => $tahun,
                'status' => 'Draft',
                'total_gaji' => 0,
                'dibuat_oleh' => auth()->id(),
            ]);

            $pegawaiAktif = Pegawai::where('aktif', true)
                ->with(['komponenGaji' => function ($query) use ($bulan, $tahun) {
                    $tanggalMulai = $tahun . '-' . $bulan . '-01';
                    $query->where('aktif', true)
                        ->where('berlaku_mulai', '<=', $tanggalMulai)
                        ->where(function ($q) use ($tanggalMulai) {
                            $q->whereNull('berlaku_selesai')
                                ->orWhere('berlaku_selesai', '>=', $tanggalMulai);
                        })
                        ->orderByDesc('berlaku_mulai');
                }])
                ->get();

            $total = 0;
            foreach ($pegawaiAktif as $pegawai) {
                $komponen = $pegawai->komponenGaji->first();
                if (!$komponen) {
                    continue;
                }

                $gajiPokok = (float) $komponen->gaji_pokok;
                $transportasi = (float) $komponen->tunjangan_transportasi;
                $bpjs = (float) $komponen->tunjangan_bpjs;
                $lain = (float) $komponen->tunjangan_lain;
                $tunjangan = $transportasi + $bpjs + $lain;
                $totalGaji = $gajiPokok + $tunjangan;

                $indikatorAnomali = $this->deteksiAnomali($pegawai->id, $bulan, $tahun, $totalGaji);

                $periode->detail()->create([
                    'pegawai_id' => $pegawai->id,
                    'gaji_pokok' => $gajiPokok,
                    'tunjangan' => $tunjangan,
                    'tunjangan_transportasi' => $transportasi,
                    'tunjangan_bpjs' => $bpjs,
                    'tunjangan_lain' => $lain,
                    'total_gaji' => $totalGaji,
                    'indikator_anomali' => $indikatorAnomali['indikator_anomali'],
                    'keterangan_anomali' => $indikatorAnomali['keterangan_anomali'],
                ]);
                $total += $totalGaji;
            }

            $periode->update(['total_gaji' => $total]);
            $this->log->catat('MEMBUAT', 'Penggajian', $periode->id, 'Membuat penggajian periode ' . $bulan . '/' . $tahun);
            return $periode;
        });
    }

    public function perbaikiDanAjukanUlang(DetailPenggajian $detail, array $data): void
    {
        DB::transaction(function () use ($detail, $data) {
            $detail = DetailPenggajian::whereKey($detail->id)->lockForUpdate()->firstOrFail();
            if ($detail->status !== 'Ditolak') {
                throw new InvalidArgumentException('Hanya penggajian yang ditolak yang dapat diperbaiki dan diajukan ulang.');
            }
            if (!$detail->pegawai) {
                throw new InvalidArgumentException('Data pegawai untuk penggajian ini tidak ditemukan.');
            }

            $periode = PeriodePenggajian::whereKey($detail->periode_penggajian_id)->lockForUpdate()->firstOrFail();
            $gajiPokok = (float) $data['gaji_pokok'];
            $transportasi = (float) $data['tunjangan_transportasi'];
            $bpjs = (float) $data['tunjangan_bpjs'];
            $lainnya = (float) $data['tunjangan_lain'];
            $tunjangan = $transportasi + $bpjs + $lainnya;
            $totalGaji = $gajiPokok + $tunjangan;
            $indikatorAnomali = $this->deteksiAnomali(
                $detail->pegawai_id,
                $periode->bulan,
                $periode->tahun,
                $totalGaji
            );

            $detail->update([
                'gaji_pokok' => $gajiPokok,
                'tunjangan' => $tunjangan,
                'tunjangan_transportasi' => $transportasi,
                'tunjangan_bpjs' => $bpjs,
                'tunjangan_lain' => $lainnya,
                'total_gaji' => $totalGaji,
                'indikator_anomali' => $indikatorAnomali['indikator_anomali'],
                'keterangan_anomali' => $indikatorAnomali['keterangan_anomali'],
                'status' => 'Menunggu Persetujuan',
                'alasan_penolakan' => null,
                'diproses_oleh' => null,
                'diproses_pada' => null,
            ]);

            $periode->update(['total_gaji' => $periode->detail()->sum('total_gaji')]);
            $this->log->catat(
                'MENGAJUKAN_ULANG',
                'Penggajian Pegawai',
                $detail->id,
                'Memperbaiki dan mengajukan ulang gaji ' . $detail->pegawai->nama
            );
        });
    }

    public function ajukanDetail(DetailPenggajian $detail): void
    {
        if ($detail->status !== 'Draft') {
            throw new InvalidArgumentException('Baris penggajian harus berstatus Draft untuk diajukan.');
        }
        if (!$detail->pegawai) {
            throw new InvalidArgumentException('Data pegawai untuk penggajian ini tidak ditemukan.');
        }
        $detail->update(['status' => 'Menunggu Persetujuan']);
        $this->log->catat('MENGAJUKAN', 'Penggajian Pegawai', $detail->id, 'Mengajukan gaji ' . $detail->pegawai->nama . ' untuk persetujuan');
    }

    public function ajukanBanyak(PeriodePenggajian $periode, ?array $ids = null): int
    {
        return DB::transaction(function () use ($periode, $ids): int {
            $query = $periode->detail()
                ->where('status', 'Draft')
                ->with('pegawai')
                ->orderBy('id')
                ->lockForUpdate();

            if ($ids !== null) {
                $ids = array_map('intval', $ids);
                $query->whereIn('id', $ids);
            }

            $details = $query->get();
            if ($details->isEmpty() || ($ids !== null && $details->count() !== count($ids))) {
                throw new InvalidArgumentException('Pilih gaji berstatus Draft dari periode ini.');
            }

            foreach ($details as $detail) {
                $this->ajukanDetail($detail);
            }

            return $details->count();
        });
    }

    private function deteksiAnomali(int $pegawaiId, string $bulan, string $tahun, float $totalGaji): array
    {
        $anomali = false;
        $keteranganAnomali = null;
        $bulan = str_pad($bulan, 2, '0', STR_PAD_LEFT);
        $detailSebelumnya = DetailPenggajian::query()
            ->join('periode_penggajian', 'periode_penggajian.id', '=', 'detail_penggajian.periode_penggajian_id')
            ->where('detail_penggajian.pegawai_id', $pegawaiId)
            ->where(function ($query) use ($bulan, $tahun) {
                $query->where('periode_penggajian.tahun', '<', $tahun)
                    ->orWhere(function ($query) use ($bulan, $tahun) {
                        $query->where('periode_penggajian.tahun', $tahun)
                            ->where('periode_penggajian.bulan', '<', $bulan);
                    });
            })
            ->orderByDesc('periode_penggajian.tahun')
            ->orderByDesc('periode_penggajian.bulan')
            ->select('detail_penggajian.*')
            ->first();

        if ($detailSebelumnya && (float) $detailSebelumnya->total_gaji > 0) {
            $perubahan = abs($totalGaji - (float) $detailSebelumnya->total_gaji)
                / (float) $detailSebelumnya->total_gaji * 100;
            if ($perubahan > 10) {
                $anomali = true;
                $keteranganAnomali = 'Perubahan nominal melebihi 10% dibanding periode sebelumnya.';
            }
        }

        return [
            'indikator_anomali' => $anomali,
            'keterangan_anomali' => $keteranganAnomali,
        ];
    }
}
