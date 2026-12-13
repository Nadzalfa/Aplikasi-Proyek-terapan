<?php

namespace App\Http\Controllers;

use App\Models\SlipGaji;
use Barryvdh\DomPDF\Facade\Pdf;

class SlipGajiController extends Controller
{
    public function cetakPdf(SlipGaji $slip_gaji)
    {
        $slip_gaji->load('detail.pegawai', 'detail.periode', 'detail.kasKeluar');
        abort_unless($slip_gaji->detail?->pegawai, 404, 'Data pegawai untuk slip gaji tidak ditemukan.');

        $pdf = Pdf::loadView('slip-gaji.pdf', ['slip' => $slip_gaji]);
        $namaPegawai = preg_replace('/[^A-Za-z0-9\-]/', '-', $slip_gaji->detail->pegawai->nama);

        return $pdf->download('slip-gaji-' . $slip_gaji->detail->periode->tahun
            . '-' . $slip_gaji->detail->periode->bulan
            . '-' . $namaPegawai . '.pdf');
    }
}
