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
    public function storeBulkSpp(\Illuminate\Http\Request $request, Siswa $siswa, KasMasukService $service)
    {
        $data = $request->validate([
            'periode_spp' => ['required', 'array', 'min:1'],
            'periode_spp.*' => ['required', 'date_format:Y-m-d', 'distinct'],
            'tanggal' => ['required', 'date'],
            'metode_pembayaran' => ['required', 'in:Cash,Transfer'],
            'bukti_transfer' => ['required_if:metode_pembayaran,Transfer', 'nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'tahun' => ['nullable', 'integer', 'min:1900', 'max:2100'],
        ]);

        $periodeTunggakan = $siswa->tagihanSpp()
            ->where('status', 'Tunggakan')
            ->pluck('periode')
            ->all();

        if (!$siswa->aktif || !$siswa->memilikiTagihanSppBelumLunas() || array_diff($data['periode_spp'], $periodeTunggakan)) {
            return back()
                ->withInput()
                ->withErrors(['periode_spp' => 'Pilih hanya bulan tunggakan yang belum dibayar untuk siswa ini.']);
        }

        try {
            $transaksi = $service->simpanBanyakSpp([
                'jenis_sumber' => 'SPP',
                'siswa_id' => $siswa->id,
                'periode_spp' => $data['periode_spp'],
                'tanggal' => $data['tanggal'],
                'nominal' => (float) $siswa->nominal_spp,
                'metode_pembayaran' => $data['metode_pembayaran'],
                'bukti_transfer' => $data['bukti_transfer'] ?? null,
            ], auth()->id());
        } catch (\InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['periode_spp' => $exception->getMessage()]);
        }

        $tahun = $data['tahun'] ?? (int) substr($data['periode_spp'][0], 0, 4);

        return redirect()
            ->route('data-spp.show', ['siswa' => $siswa, 'tahun' => $tahun])
            ->with('berhasil', 'Pembayaran SPP untuk ' . count($transaksi) . ' bulan berhasil dicatat.');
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
