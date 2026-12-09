<?php

namespace App\Http\Controllers;

use App\Http\Requests\BuatPenggajianRequest;
use App\Models\DetailPenggajian;
use App\Models\KomponenGaji;
use App\Models\PeriodePenggajian;
use App\Services\PenggajianService;
use Illuminate\Http\Request;

class PenggajianController extends Controller
{
    public function index(Request $request)
    {
        $statusPembayaran = in_array($request->query('status_pembayaran'), [
            'semua',
            'sudah_dibayarkan',
            'belum_dibayarkan',
        ], true) ? $request->query('status_pembayaran') : 'semua';
        $tahunOptions = PeriodePenggajian::query()
            ->select('tahun')
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->map(fn ($tahun) => (int) $tahun);
        $tahunDefault = $tahunOptions->contains(now()->year)
            ? now()->year
            : $tahunOptions->first();
        $tahun = $request->filled('tahun') ? (int) $request->query('tahun') : $tahunDefault;
        if ($tahun && !$tahunOptions->contains($tahun)) {
            $tahun = $tahunDefault;
        }

        return view('penggajian.index', [
            'komponen' => KomponenGaji::with('pegawai')
                ->latest()
                ->paginate(20, ['*'], 'komponen_page')
                ->withQueryString(),
            'detail' => DetailPenggajian::with(['pegawai', 'periode'])
                ->when($tahun, fn ($query) => $query->whereHas('periode', fn ($periode) => $periode->where('tahun', $tahun)))
                ->when($statusPembayaran === 'sudah_dibayarkan', fn ($query) => $query->where('status', 'Dibayarkan'))
                ->when($statusPembayaran === 'belum_dibayarkan', fn ($query) => $query->where('status', '!=', 'Dibayarkan'))
                ->latest()
                ->paginate(20, ['*'], 'penggajian_page')
                ->withQueryString(),
            'statusPembayaran' => $statusPembayaran,
            'tahunOptions' => $tahunOptions,
            'tahun' => $tahun,
        ]);
    }
    public function create() { return view('penggajian.create'); }
    public function store(BuatPenggajianRequest $request, PenggajianService $service)
    {
        try {
            $periode = $service->buatPeriode($request->bulan, $request->tahun);
            return redirect()->route('penggajian.show', $periode)->with('berhasil', 'Penggajian berhasil digenerate.');
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['periode' => $e->getMessage()]);
        }
    }
    public function show(PeriodePenggajian $penggajian)
    {
        return view('penggajian.show', ['periode' => $penggajian->load('detail.pegawai', 'detail.slipGaji', 'detail.kasKeluar', 'pembuat')]);
    }
    public function ajukan(DetailPenggajian $detail_penggajian, PenggajianService $service)
    {
        try {
            $service->ajukanDetail($detail_penggajian);
            return back()->with('berhasil', 'Gaji pegawai diajukan untuk persetujuan.');
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['penggajian' => $e->getMessage()]);
        }
    }

    public function editDetail(DetailPenggajian $detail_penggajian)
    {
        abort_unless($detail_penggajian->status === 'Ditolak', 403);

        return view('penggajian.edit-detail', [
            'detail' => $detail_penggajian->load(['pegawai', 'periode']),
        ]);
    }

    public function updateDetail(
        Request $request,
        DetailPenggajian $detail_penggajian,
        PenggajianService $service
    ) {
        $data = $request->validate([
            'gaji_pokok' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'tunjangan_transportasi' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'tunjangan_bpjs' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'tunjangan_lain' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
        ]);

        try {
            $service->perbaikiDanAjukanUlang($detail_penggajian, $data);
            return redirect()
                ->route('penggajian.show', $detail_penggajian->periode_penggajian_id)
                ->with('berhasil', 'Penggajian berhasil diperbaiki dan diajukan ulang untuk persetujuan.');
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['penggajian' => $e->getMessage()]);
        }
    }
}
