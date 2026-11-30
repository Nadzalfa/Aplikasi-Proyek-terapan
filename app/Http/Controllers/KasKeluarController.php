<?php

namespace App\Http\Controllers;

use App\Models\KasKeluar;

class KasKeluarController extends Controller
{
    public function index()
    {
        return view('kas-keluar.index', [
            'kasKeluar' => KasKeluar::with([
                'periode',
                'detailPenggajian.pegawai',
                'jurnal.detail.akun',
            ])->latest('tanggal')->paginate(20),
        ]);
    }

    public function show(KasKeluar $kas_keluar)
    {
        return view('kas-keluar.show', [
            'kasKeluar' => $kas_keluar->load(
                'periode',
                'detailPenggajian.pegawai',
                'pembuat',
                'jurnal.detail.akun'
            ),
        ]);
    }
}
