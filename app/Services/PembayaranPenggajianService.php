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

    public function bayar(DetailPenggajian $detail, array $pembayaran = []): DetailPenggajian
    {
        return DB::transaction(fn () => $this->bayarDalamTransaksi($detail, $pembayaran));
    }

    public function bayarBanyak(?array $ids): int
    {
        return DB::transaction(function () use ($ids): int {
            $query = DetailPenggajian::where('status', 'Disetujui')
                ->whereHas('pegawai', fn ($pegawai) => $pegawai->where(
                    fn ($pegawai) => $pegawai->where('metode_pembayaran', 'Cash')->orWhereNull('metode_pembayaran')
                ))
                ->orderBy('id')
                ->lockForUpdate();

            if ($ids !== null) {
                $query->whereIn('id', $ids);
            }

            $details = $query->get();
            if ($details->isEmpty() || ($ids !== null && $details->count() !== count($ids))) {
                throw new InvalidArgumentException('Pilih gaji yang sudah disetujui dan belum dibayar.');
            }

            foreach ($details as $detail) {
                $this->bayarDalamTransaksi($detail, []);
            }

            return $details->count();
        });
    }

    private function bayarDalamTransaksi(DetailPenggajian $detail, array $pembayaran): DetailPenggajian
    {
        $detail = DetailPenggajian::with('periode', 'pegawai')
            ->whereKey($detail->id)->lockForUpdate()->firstOrFail();
        if ($detail->status !== 'Disetujui' || $detail->kasKeluar()->exists()) {
            throw new InvalidArgumentException('Status gaji pegawai sudah berubah atau sudah dibayar.');
        }
        if (!$detail->pegawai) {
            throw new InvalidArgumentException('Data pegawai untuk penggajian ini tidak ditemukan.');
        }

        $metodePembayaran = $detail->pegawai->metode_pembayaran ?? 'Cash';
        if (!in_array($metodePembayaran, ['Cash', 'Transfer'], true)) {
            throw new InvalidArgumentException('Metode pembayaran pegawai belum valid. Periksa data guru/pegawai terlebih dahulu.');
        }
        $buktiPembayaran = $metodePembayaran === 'Transfer'
            ? ($pembayaran['bukti_pembayaran'] ?? null)
            : null;
        if ($metodePembayaran === 'Transfer' && !$buktiPembayaran) {
            throw new InvalidArgumentException('Bukti transfer wajib dilampirkan untuk pembayaran transfer.');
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
            'metode_pembayaran' => $metodePembayaran,
            'bukti_pembayaran' => $buktiPembayaran,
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
    }
}
