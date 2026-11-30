<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanAkunRequest;
use App\Models\Akun;
use App\Services\LogAktivitasService;

class AkunController extends Controller
{
    public function index() { return view('akun.index', ['akun' => Akun::with('induk')->orderBy('kode')->paginate(50)]); }
    public function create() { return view('akun.create', ['induk' => Akun::where('aktif', true)->orderBy('kode')->get()]); }
    public function store(SimpanAkunRequest $request, LogAktivitasService $log)
    {
        $akun = Akun::create($request->validated());
        $log->catat('MENAMBAH', 'Akun', $akun->id, 'Menambah akun COA ' . $akun->kode);
        return redirect()->route('akun.index')->with('berhasil', 'Akun berhasil disimpan.');
    }
    public function edit(Akun $akun) { return view('akun.edit', ['akun' => $akun, 'induk' => Akun::where('aktif', true)->where('id', '!=', $akun->id)->orderBy('kode')->get()]); }
    public function update(SimpanAkunRequest $request, Akun $akun, LogAktivitasService $log)
    {
        $akun->update($request->validated());
        $log->catat('MEMPERBARUI', 'Akun', $akun->id, 'Memperbarui akun COA ' . $akun->kode);
        return redirect()->route('akun.index')->with('berhasil', 'Akun berhasil diperbarui.');
    }
    public function destroy(Akun $akun)
    {
        if ($akun->detailJurnal()->exists()) return back()->withErrors(['akun' => 'Akun yang sudah digunakan jurnal tidak dapat dinonaktifkan.']);
        $akun->update(['aktif' => false]);
        return back()->with('berhasil', 'Akun berhasil dinonaktifkan.');
    }
}
