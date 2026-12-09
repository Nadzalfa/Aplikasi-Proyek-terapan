<?php

namespace App\Http\Controllers;

use App\Models\Akun;
use App\Models\DetailJurnal;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class BukuBesarController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'akun_id' => ['nullable', 'exists:akun,id'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
        ]);
        $akun = Akun::where('aktif', true)->orderBy('kode')->get();
        $akunDipilih = isset($data['akun_id']) ? Akun::find($data['akun_id']) : null;
        $baris = collect();
        $periodeLaporan = 'SEMUA PERIODE';

        $formatBulan = fn (string $tanggal) => strtoupper(Carbon::parse($tanggal)->locale('id')->translatedFormat('F Y'));
        if (isset($data['dari'], $data['sampai'])) {
            $tanggalDari = Carbon::parse($data['dari']);
            $tanggalSampai = Carbon::parse($data['sampai']);
            $periodeLaporan = $tanggalDari->format('Y-m') === $tanggalSampai->format('Y-m')
                ? 'PERIODE ' . $formatBulan($data['dari'])
                : 'PERIODE ' . $formatBulan($data['dari']) . ' - ' . $formatBulan($data['sampai']);
        } elseif (isset($data['dari'])) {
            $periodeLaporan = 'MULAI ' . $formatBulan($data['dari']);
        } elseif (isset($data['sampai'])) {
            $periodeLaporan = 'SAMPAI ' . $formatBulan($data['sampai']);
        }

        if ($akunDipilih) {
            $baris = DetailJurnal::with('jurnal.detail.akun')
                ->where('akun_id', $akunDipilih->id)
                ->whereHas('jurnal', function ($q) use ($data) {
                    $q->where('status', 'Diposting')
                        ->when(!empty($data['dari']), fn ($q) => $q->whereDate('tanggal', '>=', $data['dari']))
                        ->when(!empty($data['sampai']), fn ($q) => $q->whereDate('tanggal', '<=', $data['sampai']));
                })
                ->get()
                ->sortBy(fn ($item) => $item->jurnal->tanggal->format('Y-m-d') . '-' . str_pad((string) $item->id, 10, '0', STR_PAD_LEFT));
        }

        $saldo = 0;
        $barisSaldo = $baris->map(function ($item) use (&$saldo, $akunDipilih) {
            $perubahan = (float) $item->debit - (float) $item->kredit;
            $saldo += $akunDipilih->posisi_normal === 'debit' ? $perubahan : -$perubahan;
            $item->setAttribute('saldo_berjalan', $saldo);
            $item->setAttribute(
                'saldo_debit',
                $akunDipilih->posisi_normal === 'debit' ? max($saldo, 0) : max(-$saldo, 0)
            );
            $item->setAttribute(
                'saldo_kredit',
                $akunDipilih->posisi_normal === 'kredit' ? max($saldo, 0) : max(-$saldo, 0)
            );

            $keterangan = $item->jurnal->detail
                ->where('akun_id', '!=', $akunDipilih->id)
                ->map(fn ($barisJurnal) => $barisJurnal->akun?->nama)
                ->filter()
                ->implode(', ');
            $item->setAttribute('keterangan_buku_besar', $keterangan ?: $item->jurnal->keterangan);

            return $item;
        });

        return view('buku-besar.index', [
            'akun' => $akun,
            'akunDipilih' => $akunDipilih,
            'baris' => $barisSaldo,
            'periodeLaporan' => $periodeLaporan,
        ]);
    }
}
