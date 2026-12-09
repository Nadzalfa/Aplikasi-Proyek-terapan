<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanSiswaRequest;
use App\Models\KasMasuk;
use App\Models\Siswa;
use App\Services\LogAktivitasService;
use Illuminate\Http\Request;

class SiswaController extends Controller
{
    public function index() { return view('siswa.index', ['siswa' => Siswa::latest()->paginate(20)]); }
    public function spp(Request $request)
    {
        $daftarSiswa = Siswa::query()
            ->when($request->filled('jenjang'), fn ($query) => $query->where('jenjang', $request->jenjang))
            ->when($request->filled('siswa_id'), fn ($query) => $query->whereKey($request->siswa_id))
            ->orderBy('nama')
            ->paginate(20, ['*'], 'siswa_page')
            ->withQueryString();

        $siswa = Siswa::orderBy('nama')->get();

        return view('siswa.spp', compact('siswa', 'daftarSiswa'));
    }

    public function showSpp(Siswa $siswa, Request $request)
    {
        $tahunMulai = $siswa->periode_mulai?->year;
        $tahunSelesai = $siswa->periode_selesai?->year;
        $tahunOptions = $tahunMulai && $tahunSelesai && $tahunMulai <= $tahunSelesai
            ? range($tahunMulai, $tahunSelesai)
            : [];
        $tahunDefault = in_array(now()->year, $tahunOptions, true)
            ? now()->year
            : ($tahunSelesai ?? now()->year);
        $tahun = (int) $request->query('tahun', $tahunDefault);
        if (!in_array($tahun, $tahunOptions, true)) {
            $tahun = $tahunDefault;
        }

        $tagihan = $this->tagihanSpp($siswa)
            ->filter(fn ($item) => (int) substr($item['periode'], 0, 4) === $tahun)
            ->values();
        $tunggakan = $tagihan->where('status', 'Tunggakan');

        return view('siswa.spp-detail', [
            'siswa' => $siswa,
            'riwayatSpp' => compact('tagihan', 'tunggakan', 'tahun', 'tahunOptions'),
        ]);
    }

    public function sppInfo(Siswa $siswa)
    {
        if (!$siswa->dapatBayarSpp()) {
            return response()->json([
                'message' => 'Siswa tidak dapat membayar SPP: periksa status aktif, periode, dan nominal SPP.',
            ], 422);
        }

        return response()->json([
            'nominal_spp' => $siswa->nominal_spp,
            'tagihan' => $this->tagihanSpp($siswa)
                ->where('status', '!=', 'Lunas')
                ->map(fn ($item) => ['periode' => $item['periode'], 'label' => $item['label']])
                ->values(),
        ]);
    }

    private function tagihanSpp(Siswa $siswa)
    {
        if (!$siswa->periode_mulai || !$siswa->periode_selesai) {
            return collect();
        }

        $pembayaran = KasMasuk::where('siswa_id', $siswa->id)
            ->where('jenis_sumber', 'SPP')
            ->whereNull('dibatalkan_pada')
            ->get()
            ->keyBy(fn ($item) => ($item->periode_spp ?? $item->tanggal)->format('Y-m'));

        $bulanMulai = $siswa->periode_mulai->copy()->startOfMonth();
        $bulanSelesai = $siswa->periode_selesai->copy()->startOfMonth();
        $bulanIni = now()->startOfMonth();
        $tagihan = collect();

        for ($bulan = $bulanMulai->copy(); $bulan->lte($bulanSelesai); $bulan->addMonth()) {
            $pembayaranBulan = $pembayaran->get($bulan->format('Y-m'));
            $status = $pembayaranBulan
                ? 'Lunas'
                : ($bulan->lt($bulanIni) ? 'Tunggakan' : 'Belum Dibayar');

            $tagihan->push([
                'periode' => $bulan->toDateString(),
                'label' => $bulan->copy()->locale('id')->translatedFormat('F Y'),
                'status' => $status,
                'pembayaran' => $pembayaranBulan,
            ]);
        }

        return $tagihan;
    }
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
