<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanSiswaRequest;
use App\Models\Siswa;
use App\Services\LogAktivitasService;

class SiswaController extends Controller
{
    public function index() { return view('siswa.index', ['siswa' => Siswa::latest()->paginate(20)]); }
    public function create() { return view('siswa.create'); }
    public function store(SimpanSiswaRequest $request, LogAktivitasService $log)
    {
        $siswa = Siswa::create($request->validated());
        $log->catat('MENAMBAH', 'Siswa', $siswa->id, 'Menambah data siswa ' . $siswa->nama);
        return redirect()->route('siswa.index')->with('berhasil', 'Data siswa berhasil disimpan.');
    }
    public function show(Siswa $siswa) { return view('siswa.show', compact('siswa')); }
    public function edit(Siswa $siswa) { return view('siswa.edit', compact('siswa')); }
    public function update(SimpanSiswaRequest $request, Siswa $siswa, LogAktivitasService $log)
    {
        $siswa->update($request->validated());
        $log->catat('MEMPERBARUI', 'Siswa', $siswa->id, 'Memperbarui data siswa ' . $siswa->nama);
        return redirect()->route('siswa.index')->with('berhasil', 'Data siswa berhasil diperbarui.');
    }
    public function destroy(Siswa $siswa, LogAktivitasService $log)
    {
        $siswa->update(['aktif' => false]);
        $log->catat('MENONAKTIFKAN', 'Siswa', $siswa->id, 'Menonaktifkan siswa ' . $siswa->nama);
        return back()->with('berhasil', 'Siswa berhasil dinonaktifkan.');
    }
}
