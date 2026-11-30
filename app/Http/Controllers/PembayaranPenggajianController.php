<?php

namespace App\Http\Controllers;

use App\Models\DetailPenggajian;
use App\Services\PembayaranPenggajianService;

class PembayaranPenggajianController extends Controller
{
    public function index(PembayaranPenggajianService $service)
    {
        return view('penggajian.pembayaran', [
            'detail' => DetailPenggajian::with(['pegawai', 'periode'])
                ->where('status', 'Disetujui')->latest()->paginate(20),
            'saldoKas' => $service->hitungSaldoKas(),
        ]);
    }

    public function konfirmasi(DetailPenggajian $detail_penggajian, PembayaranPenggajianService $service)
    {
        if (!auth()->user()->hasRole('Admin Keuangan')) abort(403);
        try {
            $service->bayar($detail_penggajian);
            return back()->with('berhasil', 'Pembayaran gaji pegawai berhasil dikonfirmasi.');
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['pembayaran' => $e->getMessage()]);
        }
    }
}
