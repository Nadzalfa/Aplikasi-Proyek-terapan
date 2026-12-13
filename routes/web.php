<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AutentikasiPenggunaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SiswaController;
use App\Http\Controllers\PegawaiController;
use App\Http\Controllers\ImporDataController;
use App\Http\Controllers\KomponenGajiController;
use App\Http\Controllers\KasMasukController;
use App\Http\Controllers\PenggajianController;
use App\Http\Controllers\PersetujuanPenggajianController;
use App\Http\Controllers\PembayaranPenggajianController;
use App\Http\Controllers\KasKeluarController;
use App\Http\Controllers\AkunController;
use App\Http\Controllers\JurnalUmumController;
use App\Http\Controllers\BukuBesarController;
use App\Http\Controllers\LaporanKeuanganController;
use App\Http\Controllers\SlipGajiController;
use App\Http\Controllers\SumberDanaController;

Route::get('/login', [AutentikasiPenggunaController::class, 'tampilkanLogin'])->middleware('guest')->name('login');
Route::post('/login', [AutentikasiPenggunaController::class, 'login'])->middleware('guest');
Route::post('/logout', [AutentikasiPenggunaController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('role:Admin Keuangan')->group(function () {
        Route::post('data-spp/nominal', [SiswaController::class, 'updateNominalSpp'])->name('data-spp.nominal.update');
        Route::post('data-spp/{siswa}/bulk-payment', [KasMasukController::class, 'storeBulkSpp'])->name('data-spp.bulk-payment');
        Route::get('kas-masuk/spp-info/{siswa}', [SiswaController::class, 'sppInfo'])->name('kas-masuk.spp-info');
        Route::get('siswa/template-import', [ImporDataController::class, 'templateSiswa'])->name('siswa.template');
        Route::post('siswa/import', [ImporDataController::class, 'siswa'])->name('siswa.import');
        Route::get('pegawai/template-import', [ImporDataController::class, 'templatePegawai'])->name('pegawai.template');
        Route::post('pegawai/import', [ImporDataController::class, 'pegawai'])->name('pegawai.import');
        Route::resource('siswa', SiswaController::class)->except(['index', 'show']);
        Route::resource('pegawai', PegawaiController::class)->except(['index', 'show']);
        Route::resource('komponen-gaji', KomponenGajiController::class);
        Route::resource('sumber-dana', SumberDanaController::class)->except(['index', 'show']);
        Route::resource('kas-masuk', KasMasukController::class)->except(['index', 'show', 'edit', 'update']);
        Route::resource('penggajian', PenggajianController::class)->except(['edit', 'update', 'destroy']);
        Route::get('penggajian/detail/{detail_penggajian}', [PenggajianController::class, 'showRiwayatPegawai'])->name('penggajian.detail.show');
        Route::post('penggajian/{penggajian}/ajukan-massal', [PenggajianController::class, 'ajukanMassal'])->name('penggajian.ajukan-massal');
        Route::post('penggajian/{detail_penggajian}/ajukan', [PenggajianController::class, 'ajukan'])->name('penggajian.ajukan');
        Route::get('penggajian/detail/{detail_penggajian}/edit', [PenggajianController::class, 'editDetail'])->name('penggajian.detail.edit');
        Route::put('penggajian/detail/{detail_penggajian}', [PenggajianController::class, 'updateDetail'])->name('penggajian.detail.update');
        Route::get('pembayaran-penggajian', [PembayaranPenggajianController::class, 'index'])->name('pembayaran-penggajian.index');
        Route::post('pembayaran-penggajian/bulk', [PembayaranPenggajianController::class, 'bulk'])->name('pembayaran-penggajian.bulk');
        Route::post('pembayaran-penggajian/{detail_penggajian}/konfirmasi', [PembayaranPenggajianController::class, 'konfirmasi'])->name('pembayaran-penggajian.konfirmasi');
        Route::resource('akun', AkunController::class)->except(['show']);
    });

    Route::middleware('role:Admin Keuangan')->group(function () {
        Route::get('slip-gaji/{slip_gaji}/pdf', [SlipGajiController::class, 'cetakPdf'])->name('slip-gaji.pdf');
    });

    Route::middleware('role:Pimpinan')->group(function () {
        Route::get('persetujuan-penggajian', [PersetujuanPenggajianController::class, 'index'])->name('persetujuan-penggajian.index');
        Route::post('persetujuan-penggajian/bulk', [PersetujuanPenggajianController::class, 'bulk'])->name('persetujuan-penggajian.bulk');
        Route::post('persetujuan-penggajian/{detail_penggajian}', [PersetujuanPenggajianController::class, 'proses'])->name('persetujuan-penggajian.proses');
    });

    Route::middleware('role:Pimpinan|Admin Keuangan')->group(function () {
        Route::get('siswa', [SiswaController::class, 'index'])->name('siswa.index');
        Route::get('siswa/{siswa}', [SiswaController::class, 'show'])->name('siswa.show');
        Route::get('data-spp', [SiswaController::class, 'spp'])->name('data-spp.index');
        Route::get('data-spp/{siswa}', [SiswaController::class, 'showSpp'])->name('data-spp.show');
        Route::get('pegawai', [PegawaiController::class, 'index'])->name('pegawai.index');
        Route::get('pegawai/{pegawai}', [PegawaiController::class, 'show'])->name('pegawai.show');
        Route::get('sumber-dana', [SumberDanaController::class, 'index'])->name('sumber-dana.index');
        Route::get('sumber-dana/{sumber_dana}', [SumberDanaController::class, 'show'])->name('sumber-dana.show');
        Route::get('kas-masuk', [KasMasukController::class, 'index'])->name('kas-masuk.index');
        Route::get('kas-masuk/{kas_masuk}/bukti-transfer', [KasMasukController::class, 'downloadBuktiTransfer'])->name('kas-masuk.bukti-transfer');
        Route::get('kas-masuk/{kas_masuk}', [KasMasukController::class, 'show'])->name('kas-masuk.show');
        Route::get('kas-keluar', [KasKeluarController::class, 'index'])->name('kas-keluar.index');
        Route::get('kas-keluar/{kas_keluar}/bukti', [KasKeluarController::class, 'downloadBukti'])->name('kas-keluar.bukti');
        Route::get('kas-keluar/{kas_keluar}/bukti-pembayaran', [KasKeluarController::class, 'downloadBuktiPembayaran'])->name('kas-keluar.bukti-pembayaran');
        Route::get('kas-keluar/{kas_keluar}', [KasKeluarController::class, 'show'])->name('kas-keluar.show');
        Route::get('jurnal', [JurnalUmumController::class, 'index'])->name('jurnal.index');
        Route::get('jurnal/pdf', [JurnalUmumController::class, 'cetakPdf'])->name('jurnal.pdf');
        Route::get('jurnal/{jurnal}', [JurnalUmumController::class, 'show'])->name('jurnal.show');
        Route::get('buku-besar', [BukuBesarController::class, 'index'])->name('buku-besar.index');
        Route::get('laporan-keuangan', [LaporanKeuanganController::class, 'index'])->name('laporan-keuangan.index');
        Route::get('laporan-keuangan/pdf', [LaporanKeuanganController::class, 'cetakPdf'])->name('laporan-keuangan.pdf');
        Route::get('laporan-keuangan/excel', [LaporanKeuanganController::class, 'cetakExcel'])->name('laporan-keuangan.excel');
    });

    Route::middleware('role:Admin Keuangan')->group(function () {
        Route::get('jurnal/buat/manual', [JurnalUmumController::class, 'create'])->name('jurnal.create');
        Route::post('jurnal/buat/manual', [JurnalUmumController::class, 'store'])->name('jurnal.store');
    });
});
