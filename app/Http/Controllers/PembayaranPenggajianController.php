<?php

namespace App\Http\Controllers;

use App\Models\DetailPenggajian;
use App\Services\PembayaranPenggajianService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class PembayaranPenggajianController extends Controller
{
    public function index(Request $request, PembayaranPenggajianService $service)
    {
        $metodePembayaran = in_array($request->query('metode_pembayaran'), ['Cash', 'Transfer'], true)
            ? $request->query('metode_pembayaran')
            : '';

        return view('penggajian.pembayaran', [
            'detail' => DetailPenggajian::with(['pegawai', 'periode'])
                ->where('status', 'Disetujui')
                ->when($metodePembayaran, fn ($query) => $query->whereHas(
                    'pegawai',
                    fn ($pegawai) => $metodePembayaran === 'Cash'
                        ? $pegawai->where(fn ($pegawai) => $pegawai->where('metode_pembayaran', 'Cash')->orWhereNull('metode_pembayaran'))
                        : $pegawai->where('metode_pembayaran', $metodePembayaran)
                ))
                ->latest()
                ->paginate(20)
                ->withQueryString(),
            'saldoKas' => $service->hitungSaldoKas(),
            'metodePembayaran' => $metodePembayaran,
        ]);
    }

    public function konfirmasi(Request $request, DetailPenggajian $detail_penggajian, PembayaranPenggajianService $service)
    {
        if (!auth()->user()->hasRole('Admin Keuangan')) abort(403);

        $pembayaran = $this->validasiPembayaran($request, $detail_penggajian);
        $pathBukti = $pembayaran['metode_pembayaran'] === 'Transfer'
            ? $this->simpanBukti($request)
            : null;
        $pembayaran['bukti_pembayaran'] = $pathBukti;

        try {
            $service->bayar($detail_penggajian, $pembayaran);
            return back()->with('berhasil', 'Pembayaran gaji pegawai berhasil dikonfirmasi.');
        } catch (InvalidArgumentException $e) {
            if ($pathBukti) {
                Storage::disk('local')->delete($pathBukti);
            }
            return back()->withErrors(['pembayaran' => $e->getMessage()]);
        }
    }

    public function bulk(Request $request, PembayaranPenggajianService $service)
    {
        if (!auth()->user()->hasRole('Admin Keuangan')) abort(403);

        $data = $request->validate([
            'semua' => ['sometimes', 'accepted'],
            'detail_penggajian_ids' => ['required_without:semua', 'array', 'min:1'],
            'detail_penggajian_ids.*' => ['required', 'integer', 'distinct', 'exists:detail_penggajian,id'],
        ]);

        $semua = (bool) ($data['semua'] ?? false);
        $ids = $semua ? null : array_map('intval', $data['detail_penggajian_ids']);

        try {
            $jumlah = $service->bayarBanyak($ids);

            return back()->with('berhasil', "{$jumlah} pembayaran gaji berhasil dicatat.");
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['pembayaran' => $e->getMessage()]);
        }
    }

    private function validasiPembayaran(Request $request, DetailPenggajian $detail): array
    {
        $detail->loadMissing('pegawai');
        $metodePembayaran = $detail->pegawai?->metode_pembayaran;
        if (!in_array($metodePembayaran, ['Cash', 'Transfer'], true)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'pembayaran' => 'Metode pembayaran pegawai belum valid. Periksa data guru/pegawai terlebih dahulu.',
            ]);
        }

        $data = $request->validate([
            'bukti_pembayaran' => [
                $metodePembayaran === 'Transfer' ? 'required' : 'nullable',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:5120',
            ],
        ]);

        $data['metode_pembayaran'] = $metodePembayaran;
        return $data;
    }

    private function simpanBukti(Request $request): ?string
    {
        return $request->file('bukti_pembayaran')?->store('bukti-pembayaran-gaji', 'local');
    }
}
