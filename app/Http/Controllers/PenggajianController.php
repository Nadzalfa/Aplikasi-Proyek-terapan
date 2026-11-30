<?php

namespace App\Http\Controllers;

use App\Http\Requests\BuatPenggajianRequest;
use App\Models\DetailPenggajian;
use App\Models\PeriodePenggajian;
use App\Services\PenggajianService;
use Illuminate\Http\Request;

class PenggajianController extends Controller
{
    public function index()
    {
        return view('penggajian.index', [
            'detail' => DetailPenggajian::with(['pegawai', 'periode'])
                ->latest()->paginate(20),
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

    public function ajukanBanyak(Request $request, PenggajianService $service)
    {
        $data = $request->validate([
            'detail_ids' => ['required', 'array', 'min:1'],
            'detail_ids.*' => ['required', 'integer', 'distinct', 'exists:detail_penggajian,id'],
        ]);

        try {
            $jumlah = $service->ajukanBanyak($data['detail_ids']);
            return back()->with('berhasil', $jumlah . ' penggajian berhasil diajukan untuk persetujuan.');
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
