<?php

namespace App\Http\Controllers;

use App\Models\Akun;
use App\Models\DetailJurnal;
use App\Models\KasKeluar;
use App\Models\KasMasuk;
use App\Models\PeriodePenggajian;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;

class LaporanKeuanganController extends Controller
{
    public function index(Request $request)
    {
        $dari = $request->input('dari', now()->startOfMonth()->toDateString());
        $sampai = $request->input('sampai', now()->endOfMonth()->toDateString());
        $dataLaporan = $this->dataPeriode($dari, $sampai);

        return view('laporan.index', [
            'dari' => $dari,
            'sampai' => $sampai,
            ...$dataLaporan,
            'penggajian' => PeriodePenggajian::withCount('detail')->with('kasKeluar')->latest()->limit(12)->get(),
        ]);
    }

    public function cetakPdf(Request $request)
    {
        $dari = $request->input('dari', now()->startOfMonth()->toDateString());
        $sampai = $request->input('sampai', now()->endOfMonth()->toDateString());
        $dataLaporan = $this->dataPeriode($dari, $sampai);
        $pdf = Pdf::loadView('laporan.pdf', [
            'dari' => $dari,
            'sampai' => $sampai,
            ...$dataLaporan,
        ]);
        return $pdf->download('laporan-keuangan-' . $dari . '-' . $sampai . '.pdf');
    }

    private function dataPeriode(string $dari, string $sampai): array
    {
        $saldoPerAkun = Akun::with(['detailJurnal' => function ($q) use ($dari, $sampai) {
            $q->whereHas('jurnal', function ($j) use ($dari, $sampai) {
                $j->where('status', 'Diposting')
                    ->whereDate('tanggal', '>=', $dari)
                    ->whereDate('tanggal', '<=', $sampai);
            });
        }])->orderBy('kode')->get()->map(function ($akun) {
            $debit = (float) $akun->detailJurnal->sum('debit');
            $kredit = (float) $akun->detailJurnal->sum('kredit');
            $akun->setAttribute('debit_periode', $debit);
            $akun->setAttribute('kredit_periode', $kredit);
            $akun->setAttribute('saldo_akhir', $akun->posisi_normal === 'debit' ? $debit - $kredit : $kredit - $debit);
            return $akun;
        });

        $kasMasuk = (float) KasMasuk::whereNull('dibatalkan_pada')->whereBetween('tanggal', [$dari, $sampai])->sum('nominal');
        $kasKeluar = (float) KasKeluar::whereBetween('tanggal', [$dari, $sampai])->sum('nominal');
        $kelompokAkun = [
            'ASET' => $saldoPerAkun->where('jenis', 'aset')->values(),
            'LIABILITAS' => $saldoPerAkun->where('jenis', 'kewajiban')->values(),
            'ASET NETO' => $saldoPerAkun->where('jenis', 'ekuitas')->values(),
            'PENDAPATAN' => $saldoPerAkun->where('jenis', 'pendapatan')->values(),
            'BEBAN' => $saldoPerAkun->where('jenis', 'beban')->values(),
        ];

        $mulai = Carbon::parse($dari)->locale('id');
        $akhir = Carbon::parse($sampai)->locale('id');
        $periodeLaporan = $mulai->format('Y-m') === $akhir->format('Y-m')
            ? 'PERIODE ' . strtoupper($akhir->translatedFormat('F Y'))
            : 'PERIODE ' . strtoupper($mulai->translatedFormat('j F Y')) . ' - ' . strtoupper($akhir->translatedFormat('j F Y'));

        return [
            'saldoPerAkun' => $saldoPerAkun,
            'kelompokAkun' => $kelompokAkun,
            'kasMasuk' => $kasMasuk,
            'kasKeluar' => $kasKeluar,
            'saldoKas' => $kasMasuk - $kasKeluar,
            'totalDebit' => $saldoPerAkun->sum('debit_periode'),
            'totalKredit' => $saldoPerAkun->sum('kredit_periode'),
            'periodeLaporan' => $periodeLaporan,
        ];
    }

    public function cetakExcel(Request $request)
    {
        $dari = $request->input('dari', now()->startOfMonth()->toDateString());
        $sampai = $request->input('sampai', now()->endOfMonth()->toDateString());
        $namaFile = 'laporan-keuangan-' . $dari . '-' . $sampai . '.csv';
        $kasMasuk = KasMasuk::whereNull('dibatalkan_pada')->whereBetween('tanggal', [$dari, $sampai])->get();
        $kasKeluar = KasKeluar::with('detailPenggajian')->whereBetween('tanggal', [$dari, $sampai])->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $namaFile . '"',
        ];
        $callback = function () use ($kasMasuk, $kasKeluar) {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['Jenis', 'Nomor', 'Tanggal', 'Nominal', 'Keterangan']);
            foreach ($kasMasuk as $item) fputcsv($stream, ['Kas Masuk', $item->nomor_transaksi, $item->tanggal->toDateString(), $item->nominal, $item->keterangan]);
            foreach ($kasKeluar as $item) fputcsv($stream, [$item->jenis_pengeluaran_label, $item->nomor_transaksi, $item->tanggal->toDateString(), $item->nominal, $item->keterangan]);
            fclose($stream);
        };
        return response()->streamDownload($callback, $namaFile, $headers);
    }
}
