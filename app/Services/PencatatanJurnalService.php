<?php

namespace App\Services;

use App\Models\Akun;
use App\Models\JurnalUmum;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PencatatanJurnalService
{
    public function buat(
        string $tanggal,
        string $keterangan,
        string $referensiTipe,
        int $referensiId,
        array $baris,
        int $penggunaId
    ): JurnalUmum {
        if (JurnalUmum::where('referensi_tipe', $referensiTipe)->where('referensi_id', $referensiId)->exists()) {
            throw new InvalidArgumentException('Jurnal untuk transaksi ini sudah pernah dibuat.');
        }

        $totalDebit = array_sum(array_map(fn ($baris) => (float) $baris['debit'], $baris));
        $totalKredit = array_sum(array_map(fn ($baris) => (float) $baris['kredit'], $baris));
        if (round($totalDebit, 2) !== round($totalKredit, 2)) {
            throw new InvalidArgumentException('Total debit dan kredit harus seimbang.');
        }

        return DB::transaction(function () use ($tanggal, $keterangan, $referensiTipe, $referensiId, $baris, $penggunaId) {
            $jurnal = JurnalUmum::create([
                'nomor_jurnal' => 'JRN-' . now()->format('YmdHis') . '-' . random_int(100, 999) . '-' . str_pad((string) $referensiId, 6, '0', STR_PAD_LEFT),
                'tanggal' => $tanggal,
                'keterangan' => $keterangan,
                'referensi_tipe' => $referensiTipe,
                'referensi_id' => $referensiId,
                'status' => 'Diposting',
                'dibuat_oleh' => $penggunaId,
                'diposting_pada' => now(),
            ]);
            foreach ($baris as $barisJurnal) {
                Akun::whereKey($barisJurnal['akun_id'])->lockForUpdate()->firstOrFail();
                $jurnal->detail()->create([
                    'akun_id' => $barisJurnal['akun_id'],
                    'debit' => $barisJurnal['debit'],
                    'kredit' => $barisJurnal['kredit'],
                ]);
            }
            return $jurnal;
        });
    }
}
