<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanSumberDanaRequest;
use App\Models\SumberDana;
use App\Services\LogAktivitasService;
use App\Services\KasMasukService;
use Illuminate\Support\Facades\DB;

class SumberDanaController extends Controller
{
    public function index()
    {
        return view('sumber-dana.index', [
            'sumberDana' => SumberDana::orderBy('jenis')->orderBy('nama')->paginate(20),
        ]);
    }

    public function show(SumberDana $sumber_dana)
    {
        return view('sumber-dana.show', ['sumberDana' => $sumber_dana]);
    }

    public function create()
    {
        return view('sumber-dana.create');
    }

    public function store(SimpanSumberDanaRequest $request, LogAktivitasService $log, KasMasukService $kasMasuk)
    {
        $data = $request->validated();
        $pathBukti = null;
        if (($data['metode_pembayaran'] ?? 'Cash') === 'Transfer' && $request->hasFile('bukti_transfer')) {
            $pathBukti = $request->file('bukti_transfer')->store('bukti-transfer', 'local');
        }
        return DB::transaction(function () use ($data, $pathBukti, $kasMasuk, $log) {
            $sumberDana = SumberDana::create([
                ...$data,
                'bukti_transfer' => $pathBukti,
            ]);
            $kasMasuk->simpan([
                'jenis_sumber' => $sumberDana->jenis,
                'sumber_dana_id' => $sumberDana->id,
                'tanggal' => $sumberDana->tanggal->toDateString(),
                'nominal' => $sumberDana->nominal,
                'metode_pembayaran' => $sumberDana->metode_pembayaran,
                'nama_bank' => $sumberDana->nama_bank,
                'nomor_rekening' => $sumberDana->nomor_rekening,
                'bukti_transfer' => $pathBukti,
                'keterangan' => 'Kas masuk otomatis dari master sumber dana ' . $sumberDana->nama,
            ]);
            $log->catat('MENAMBAH', 'Sumber Dana', $sumberDana->id, 'Menambah sumber dana ' . $sumberDana->nama);

            return redirect()->route('sumber-dana.index')->with('berhasil', 'Sumber dana berhasil disimpan.');
        });
    }

    public function edit(SumberDana $sumber_dana)
    {
        return view('sumber-dana.edit', ['sumberDana' => $sumber_dana]);
    }

    public function update(SimpanSumberDanaRequest $request, SumberDana $sumber_dana, LogAktivitasService $log)
    {
        $data = $request->validated();
        if (($data['metode_pembayaran'] ?? 'Cash') === 'Transfer' && $request->hasFile('bukti_transfer')) {
            $data['bukti_transfer'] = $request->file('bukti_transfer')->store('bukti-transfer', 'local');
        } elseif (($data['metode_pembayaran'] ?? 'Cash') === 'Cash') {
            $data['bukti_transfer'] = null;
            $data['nama_bank'] = null;
            $data['nomor_rekening'] = null;
        } else {
            unset($data['bukti_transfer']);
        }
        $sumber_dana->update($data);
        $log->catat('MEMPERBARUI', 'Sumber Dana', $sumber_dana->id, 'Memperbarui sumber dana ' . $sumber_dana->nama);
        return redirect()->route('sumber-dana.index')->with('berhasil', 'Sumber dana berhasil diperbarui.');
    }

    public function destroy(SumberDana $sumber_dana)
    {
        if ($sumber_dana->kasMasuk()->exists()) {
            return back()->withErrors(['sumber_dana' => 'Sumber dana yang sudah digunakan tidak dapat dinonaktifkan atau dihapus.']);
        }
        $sumber_dana->update(['aktif' => false]);
        return back()->with('berhasil', 'Sumber dana dinonaktifkan.');
    }
}
