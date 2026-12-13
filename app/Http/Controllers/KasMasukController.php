<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanKasMasukRequest;
use App\Models\KasMasuk;
use App\Models\Siswa;
use App\Models\SumberDana;
use App\Services\KasMasukService;

class KasMasukController extends Controller
{
    public function index(\Illuminate\Http\Request $request)
    {
        $kasMasuk = KasMasuk::with('siswa')->latest('tanggal')
            ->when($request->filled('jenis_sumber'), fn ($q) => $q->where('jenis_sumber', $request->jenis_sumber))
            ->when($request->filled('jenjang'), fn ($q) => $q->where('jenjang', $request->jenjang))
            ->when($request->filled('dari'), fn ($q) => $q->whereDate('tanggal', '>=', $request->dari))
            ->when($request->filled('sampai'), fn ($q) => $q->whereDate('tanggal', '<=', $request->sampai))
            ->paginate(20)->withQueryString();
        return view('kas-masuk.index', compact('kasMasuk'));
    }
    public function create(\Illuminate\Http\Request $request)
    {
        $jenisTerpilih = $request->query('jenis_sumber');
        if (!in_array($jenisTerpilih, ['SPP', 'Dana BOS', 'Donatur'], true)) {
            $jenisTerpilih = 'SPP';
        }

        return view('kas-masuk.create', [
            'siswa' => Siswa::where('aktif', true)
                ->with(['kasMasuk' => fn ($query) => $query
                    ->where('jenis_sumber', 'SPP')
                    ->whereNull('dibatalkan_pada')])
                ->orderBy('nama')
                ->get()
                ->filter(fn (Siswa $siswa) => $siswa->memilikiTagihanSppBelumLunas())
                ->values(),
            'sumberDana' => SumberDana::where('aktif', true)->orderBy('jenis')->orderBy('nama')->get(),
            'jenisTerpilih' => $jenisTerpilih,
            'siswaTerpilih' => $request->query('siswa_id'),
        ]);
    }
    public function store(SimpanKasMasukRequest $request, KasMasukService $service)
    {
        try {
            $kasMasuk = $service->simpan($request->validated());
            $route = $kasMasuk->jenis_sumber === 'SPP' ? 'data-spp.index' : 'kas-masuk.index';

            return redirect()->route($route)->with('berhasil', 'Kas masuk ' . $kasMasuk->nomor_transaksi . ' berhasil dicatat.');
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['nominal' => $e->getMessage()]);
        }
    }
    public function show(KasMasuk $kas_masuk) { return view('kas-masuk.show', ['kasMasuk' => $kas_masuk->load('siswa', 'pembuat')]); }
    public function downloadBuktiTransfer(KasMasuk $kas_masuk)
    {
        if (!$kas_masuk->bukti_transfer) {
            abort(404);
        }

        return \Illuminate\Support\Facades\Storage::disk('local')->download($kas_masuk->bukti_transfer);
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
