<?php

namespace App\Http\Controllers;

use App\Models\KasKeluar;
use App\Models\KasMasuk;
use App\Models\DetailPenggajian;
use App\Models\Pegawai;
use App\Models\Siswa;
use App\Models\SumberDana;

class DashboardController extends Controller
{
    public function index()
    {
        $kasMasuk = (float) KasMasuk::whereNull('dibatalkan_pada')->sum('nominal');
        $kasKeluar = (float) KasKeluar::sum('nominal');
        return view('dashboard', [
            'kasMasuk' => $kasMasuk,
            'kasKeluar' => $kasKeluar,
            'saldoKas' => $kasMasuk - $kasKeluar,
            'penggajianTerbaru' => DetailPenggajian::with(['pegawai', 'periode'])->latest()->limit(5)->get(),
            'jumlahSiswa' => Siswa::where('aktif', true)->count(),
            'jumlahPegawai' => Pegawai::where('aktif', true)->count(),
            'jumlahSumberDana' => SumberDana::where('aktif', true)->count(),
            'jumlahKomponenGaji' => \App\Models\KomponenGaji::where('aktif', true)->count(),
        ]);
    }
}
