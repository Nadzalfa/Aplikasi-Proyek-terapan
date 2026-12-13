<?php

namespace App\Http\Controllers;

use App\Exports\TemplateImporExcel;
use App\Imports\PegawaiImport;
use App\Imports\SiswaImport;
use App\Services\LogAktivitasService;
use App\Services\NomorIndukPegawaiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class ImporDataController extends Controller
{
    public function __construct(private NomorIndukPegawaiService $nomorInduk) {}

    public function templateSiswa()
    {
        return Excel::download(new TemplateImporExcel([
            'NIS',
            'Nama',
            'Jenjang',
            'Kelas',
            'Jenis Kelamin',
            'Alamat',
            'Nama Wali',
            'Nomor Telepon',
            'Periode Mulai',
            'Periode Selesai',
        ]), 'template-impor-siswa.xlsx');
    }

    public function templatePegawai()
    {
        return Excel::download(new TemplateImporExcel([
            'Nama',
            'Jabatan',
            'Metode Pembayaran',
            'Nama Bank',
            'Nomor Rekening',
            'Periode Mulai',
            'Periode Selesai',
        ]), 'template-impor-guru.xlsx');
    }

    public function siswa(Request $request, LogAktivitasService $log)
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:10240'],
        ]);
        $impor = new SiswaImport;

        DB::transaction(function () use ($validated, $impor, $log): void {
            Excel::import($impor, $validated['file']);
            $log->catat('MENGIMPOR', 'Siswa', null, 'Mengimpor '.$impor->jumlahDiimpor().' data siswa dari Excel');
        });

        return redirect()->route('siswa.index')
            ->with('berhasil', $impor->jumlahDiimpor().' data siswa berhasil diimpor.');
    }

    public function pegawai(Request $request, LogAktivitasService $log)
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:10240'],
        ]);
        $impor = new PegawaiImport($this->nomorInduk);

        DB::transaction(function () use ($validated, $impor, $log): void {
            Excel::import($impor, $validated['file']);
            $log->catat('MENGIMPOR', 'Pegawai', null, 'Mengimpor '.$impor->jumlahDiimpor().' data guru/pegawai dari Excel');
        });

        return redirect()->route('pegawai.index')
            ->with('berhasil', $impor->jumlahDiimpor().' data guru/pegawai berhasil diimpor.');
    }
}
