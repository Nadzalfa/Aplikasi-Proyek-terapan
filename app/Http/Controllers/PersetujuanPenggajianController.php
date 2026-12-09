<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProsesPersetujuanRequest;
use App\Models\DetailPenggajian;
use Illuminate\Support\Facades\DB;
use App\Services\LogAktivitasService;

class PersetujuanPenggajianController extends Controller
{
    public function index()
    {
        return view('penggajian.persetujuan', [
            'detail' => DetailPenggajian::with(['pegawai', 'periode'])
                ->where('status', 'Menunggu Persetujuan')->latest()->paginate(20),
        ]);
    }

    public function proses(ProsesPersetujuanRequest $request, DetailPenggajian $detail_penggajian, LogAktivitasService $log)
    {
        if (!auth()->user()->hasRole('Pimpinan')) abort(403);
        $detail_penggajian->loadMissing('periode');
        if ((int) $detail_penggajian->periode->dibuat_oleh === (int) auth()->id()) abort(403, 'Pembuat tidak boleh menyetujui penggajian sendiri.');

        return DB::transaction(function () use ($request, $detail_penggajian, $log) {
            $detail = DetailPenggajian::whereKey($detail_penggajian->id)->lockForUpdate()->firstOrFail();
            if ($detail->status !== 'Menunggu Persetujuan') {
                return back()->withErrors(['penggajian' => 'Status gaji pegawai tidak dapat diproses.']);
            }

            $attributes = [
                'status' => $request->keputusan === 'setujui' ? 'Disetujui' : 'Ditolak',
                'diproses_oleh' => auth()->id(),
                'diproses_pada' => now(),
                'alasan_penolakan' => $request->keputusan === 'tolak' ? $request->alasan_penolakan : null,
            ];
            $detail->update($attributes);
            $aksi = $request->keputusan === 'setujui' ? 'MENYETUJUI' : 'MENOLAK';
            $deskripsi = $request->keputusan === 'setujui'
                ? 'Menyetujui gaji pegawai #' . $detail->pegawai_id
                : 'Menolak gaji pegawai #' . $detail->pegawai_id . ': ' . $request->alasan_penolakan;
            $log->catat($aksi, 'Penggajian Pegawai', $detail->id, $deskripsi);
            return back()->with('berhasil', 'Keputusan gaji pegawai berhasil disimpan.');
        });
    }
}
