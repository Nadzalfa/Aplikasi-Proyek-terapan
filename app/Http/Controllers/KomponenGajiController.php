<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanKomponenGajiRequest;
use App\Models\KomponenGaji;
use App\Models\Pegawai;
use App\Services\LogAktivitasService;

class KomponenGajiController extends Controller
{
    public function index() { return redirect()->route('penggajian.index'); }
    public function create() { return view('komponen-gaji.create', ['pegawai' => Pegawai::where('aktif', true)->get()]); }
    public function store(SimpanKomponenGajiRequest $request, LogAktivitasService $log)
    {
        $data = $request->validated();
        $pegawai = Pegawai::findOrFail($data['pegawai_id']);
        $data['berlaku_mulai'] = $pegawai->periode_mulai?->toDateString() ?? $data['berlaku_mulai'];
        if ($pegawai->periode_selesai) {
            $data['berlaku_selesai'] = $pegawai->periode_selesai->toDateString();
        }
        $data['tunjangan'] = (float) $data['tunjangan_transportasi']
            + (float) $data['tunjangan_bpjs']
            + (float) $data['tunjangan_lain'];
        $komponen = KomponenGaji::create($data);
        $log->catat('MENAMBAH', 'Komponen Gaji', $komponen->id, 'Memperbarui komponen gaji pegawai');
        return redirect()->route('penggajian.index')->with('berhasil', 'Komponen gaji berhasil disimpan.');
    }
    public function show(KomponenGaji $komponen_gaji) { return view('komponen-gaji.show', ['komponen' => $komponen_gaji]); }
    public function edit(KomponenGaji $komponen_gaji) { return view('komponen-gaji.edit', ['komponen' => $komponen_gaji, 'pegawai' => Pegawai::where('aktif', true)->get()]); }
    public function update(SimpanKomponenGajiRequest $request, KomponenGaji $komponen_gaji, LogAktivitasService $log)
    {
        $data = $request->validated();
        $pegawai = Pegawai::findOrFail($data['pegawai_id']);
        $data['berlaku_mulai'] = $pegawai->periode_mulai?->toDateString() ?? $data['berlaku_mulai'];
        if ($pegawai->periode_selesai) {
            $data['berlaku_selesai'] = $pegawai->periode_selesai->toDateString();
        }
        $data['tunjangan'] = (float) $data['tunjangan_transportasi']
            + (float) $data['tunjangan_bpjs']
            + (float) $data['tunjangan_lain'];
        $komponen_gaji->update($data);
        $log->catat('MEMPERBARUI', 'Komponen Gaji', $komponen_gaji->id, 'Memperbarui komponen gaji pegawai');
        return redirect()->route('penggajian.index')->with('berhasil', 'Komponen gaji berhasil diperbarui.');
    }
    public function destroy(KomponenGaji $komponen_gaji, LogAktivitasService $log)
    {
        $komponen_gaji->update(['aktif' => false]);
        $log->catat('MENONAKTIFKAN', 'Komponen Gaji', $komponen_gaji->id, 'Menonaktifkan komponen gaji');
        return back()->with('berhasil', 'Komponen gaji dinonaktifkan.');
    }
}
