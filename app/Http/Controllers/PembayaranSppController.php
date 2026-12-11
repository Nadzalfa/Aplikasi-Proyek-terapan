<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanKasMasukRequest;
use App\Models\KasMasuk;
use App\Models\Siswa;
use App\Services\KasMasukService;
use Illuminate\Http\Request;

class PembayaranSppController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'siswa_id' => ['nullable', 'exists:siswa,id'],
            'jenjang' => ['nullable', 'in:SDLB,SMPLB,SMALB'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);

        return view('pembayaran-spp.index', [
            'transaksi' => KasMasuk::with('siswa')
                ->where('jenis_sumber', 'SPP')
                ->when(isset($data['siswa_id']), fn ($query) => $query->where('siswa_id', $data['siswa_id']))
                ->when(isset($data['jenjang']), fn ($query) => $query->where('jenjang', $data['jenjang']))
                ->when(isset($data['dari']), fn ($query) => $query->whereDate('tanggal', '>=', $data['dari']))
                ->when(isset($data['sampai']), fn ($query) => $query->whereDate('tanggal', '<=', $data['sampai']))
                ->latest('tanggal')
                ->paginate(20)
                ->withQueryString(),
            'siswa' => Siswa::orderBy('nama')->get(),
        ]);
    }

    public function create()
    {
        return view('pembayaran-spp.create', [
            'siswa' => Siswa::where('aktif', true)->orderBy('nama')->get(),
        ]);
    }

    public function store(SimpanKasMasukRequest $request, KasMasukService $service)
    {
        $data = $request->validated();
        $data['jenis_sumber'] = 'SPP';
        $siswa = Siswa::findOrFail($data['siswa_id']);
        if (empty($data['keterangan'])) {
            $data['keterangan'] = 'Pembayaran SPP - ' . $siswa->nama;
        }

        try {
            $transaksi = $service->simpan($data);

            return redirect()
                ->route('pembayaran-spp.index')
                ->with('berhasil', 'Pembayaran SPP ' . $transaksi->nomor_transaksi . ' berhasil dicatat.');
        } catch (\InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['pembayaran_spp' => $exception->getMessage()]);
        }
    }
}
