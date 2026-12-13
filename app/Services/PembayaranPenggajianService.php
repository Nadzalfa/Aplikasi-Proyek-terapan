<?php

namespace App\Services;

use App\Models\Akun;
use App\Models\DetailPenggajian;
use App\Models\KasKeluar;
use App\Models\PeriodePenggajian;
use App\Models\SlipGaji;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PembayaranPenggajianService
{
    public function __construct(
        private PencatatanJurnalService $jurnal,
        private LogAktivitasService $log,
        private SaldoKasService $saldoKas
    ) {}

    public function hitungSaldoKas(): float
    {
        return $this->saldoKas->tersedia();
    }

    public function bayar(DetailPenggajian $detail): DetailPenggajian
    {
        if ($detail->status !== 'Disetujui') {
            throw new InvalidArgumentException('Gaji pegawai harus berstatus Disetujui sebelum dibayar.');
        }
        if ($detail->kasKeluar()->exists()) {
            throw new InvalidArgumentException('Gaji pegawai ini sudah dibayarkan.');
        }

        return DB::transaction(function () use ($detail) {
            $detail = DetailPenggajian::with('periode', 'pegawai')
                ->whereKey($detail->id)->lockForUpdate()->firstOrFail();
            if ($detail->status !== 'Disetujui' || $detail->kasKeluar()->exists()) {
                throw new InvalidArgumentException('Status gaji pegawai sudah berubah atau sudah dibayar.');
            }
            if (!$detail->pegawai) {
                throw new InvalidArgumentException('Data pegawai untuk penggajian ini tidak ditemukan.');
            }

            $kas = Akun::where('kode', '1001')->lockForUpdate()->firstOrFail();
            if ($this->hitungSaldoKas() < (float) $detail->total_gaji) {
                throw new InvalidArgumentException('Saldo kas tidak mencukupi untuk pembayaran gaji.');
            }

            $periode = $detail->periode;
            $kasKeluar = KasKeluar::create([
                'nomor_transaksi' => 'KK-' . now()->format('YmdHis') . '-' . random_int(100, 999) . '-' . str_pad((string) $detail->id, 5, '0', STR_PAD_LEFT),
                'periode_penggajian_id' => $periode->id,
                'detail_penggajian_id' => $detail->id,
                'jenis_pengeluaran' => 'Biaya Penggajian',
                'tanggal' => now()->toDateString(),
                'nominal' => $detail->total_gaji,
                'keterangan' => 'Pembayaran gaji ' . $detail->pegawai->nama . ' periode ' . $periode->bulan . '/' . $periode->tahun,
                'dibuat_oleh' => auth()->id(),
            ]);

            $beban = Akun::where('kode', '5001')->firstOrFail();
            $this->jurnal->buat(
                now()->toDateString(),
                'Pembayaran gaji ' . $detail->pegawai->nama . ' periode ' . $periode->bulan . '/' . $periode->tahun,
                KasKeluar::class,
                $kasKeluar->id,
                [
                    ['akun_id' => $beban->id, 'debit' => $detail->total_gaji, 'kredit' => 0],
                    ['akun_id' => $kas->id, 'debit' => 0, 'kredit' => $detail->total_gaji],
                ],
                auth()->id()
            );

            $detail->update([
                'status' => 'Dibayarkan',
                'tanggal_pembayaran' => now()->toDateString(),
            ]);
            SlipGaji::firstOrCreate(
                ['detail_penggajian_id' => $detail->id],
                [
                    'nomor_slip' => 'SLIP-' . $periode->tahun . $periode->bulan . '-' . str_pad((string) $detail->id, 6, '0', STR_PAD_LEFT),
                    'dibuat_pada' => now(),
                    'dibuat_oleh' => auth()->id(),
                ]
            );
            $this->log->catat('MEMBAYAR', 'Penggajian Pegawai', $detail->id, 'Membayar gaji ' . $detail->pegawai->nama . ' periode ' . $periode->bulan . '/' . $periode->tahun);
            return $detail->fresh(['periode', 'pegawai', 'kasKeluar', 'slipGaji']);
        });
    }
}
