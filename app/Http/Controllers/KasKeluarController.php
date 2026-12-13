<?php

namespace App\Http\Controllers;

use App\Models\KasKeluar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class KasKeluarController extends Controller
{
    public function index(Request $request)
    {
        $jenisPengeluaran = $request->query('jenis_pengeluaran');

        $kasKeluar = KasKeluar::with(['periode', 'detailPenggajian.pegawai', 'jurnal.detail.akun'])
            ->when($jenisPengeluaran === 'Biaya Penggajian', function ($query) {
                $query->where(function ($query) {
                    $query->where('jenis_pengeluaran', 'Biaya Penggajian')
                        ->orWhere(function ($query) {
                            $query->whereNull('jenis_pengeluaran')
                                ->whereNotNull('detail_penggajian_id');
                        });
                });
            })
            ->when($request->filled('jenis_pengeluaran') && $jenisPengeluaran !== 'Biaya Penggajian', function ($query) use ($jenisPengeluaran) {
                $query->where('jenis_pengeluaran', $jenisPengeluaran);
            })
            ->when($request->filled('dari'), fn ($query) => $query->whereDate('tanggal', '>=', $request->input('dari')))
            ->when($request->filled('sampai'), fn ($query) => $query->whereDate('tanggal', '<=', $request->input('sampai')))
            ->latest('tanggal')
            ->paginate(20)
            ->withQueryString();

        return view('kas-keluar.index', compact('kasKeluar', 'jenisPengeluaran'));
    }

    public function show(KasKeluar $kas_keluar)
    {
        return view('kas-keluar.show', [
            'kasKeluar' => $kas_keluar->load('periode', 'detailPenggajian.pegawai', 'pembuat', 'jurnal.detail.akun'),
        ]);
    }

    public function downloadBukti(KasKeluar $kas_keluar)
    {
        abort_unless(
            $kas_keluar->bukti_transaksi && Storage::disk('local')->exists($kas_keluar->bukti_transaksi),
            404
        );

        return Storage::disk('local')->download($kas_keluar->bukti_transaksi);
    }

    public function downloadBuktiPembayaran(KasKeluar $kas_keluar)
    {
        abort_unless(
            $kas_keluar->bukti_pembayaran && Storage::disk('local')->exists($kas_keluar->bukti_pembayaran),
            404
        );

        return Storage::disk('local')->download($kas_keluar->bukti_pembayaran);
    }
}
