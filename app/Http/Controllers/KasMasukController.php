<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanKasMasukRequest;
use App\Models\KasMasuk;
use App\Models\SumberDana;
use App\Services\KasMasukService;

class KasMasukController extends Controller
{
    public function index(\Illuminate\Http\Request $request)
    {
        $kasMasuk = KasMasuk::with(['siswa', 'jurnal.detail.akun'])->latest('tanggal')
            ->when($request->filled('jenis_sumber'), fn ($q) => $q->where('jenis_sumber', $request->jenis_sumber))
            ->when($request->filled('dari'), fn ($q) => $q->whereDate('tanggal', '>=', $request->dari))
            ->when($request->filled('sampai'), fn ($q) => $q->whereDate('tanggal', '<=', $request->sampai))
            ->paginate(20)->withQueryString();
        return view('kas-masuk.index', compact('kasMasuk'));
    }
    public function create()
    {
        return view('kas-masuk.create', [
            'sumberDana' => SumberDana::where('aktif', true)->orderBy('jenis')->orderBy('nama')->get(),
        ]);
    }
    public function store(SimpanKasMasukRequest $request, KasMasukService $service)
    {
        try {
            $kasMasuk = $service->simpan($request->validated());
            return redirect()->route('kas-masuk.index')->with('berhasil', 'Kas masuk ' . $kasMasuk->nomor_transaksi . ' berhasil dicatat.');
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['nominal' => $e->getMessage()]);
        }
    }
    public function show(KasMasuk $kas_masuk)
    {
        return view('kas-masuk.show', [
            'kasMasuk' => $kas_masuk->load('siswa', 'pembuat', 'jurnal.detail.akun'),
        ]);
    }
    public function destroy(KasMasuk $kas_masuk)
    {
        if ($kas_masuk->dibatalkan_pada) {
            return back()->withErrors(['kas_masuk' => 'Transaksi sudah dibatalkan.']);
        }
        $kas_masuk->update(['dibatalkan_pada' => now(), 'dibatalkan_oleh' => auth()->id()]);
        return back()->with('berhasil', 'Kas masuk dibatalkan.');
    }
}
