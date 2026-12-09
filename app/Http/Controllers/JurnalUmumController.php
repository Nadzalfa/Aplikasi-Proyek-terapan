<?php

namespace App\Http\Controllers;

use App\Models\Akun;
use App\Models\JurnalUmum;
use App\Services\PencatatanJurnalService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class JurnalUmumController extends Controller
{
    public function index(Request $request)
    {
        $filter = $this->validasiFilterTanggal($request);
        $jurnal = $this->jurnalQuery($filter)->paginate(20)->withQueryString();

        $detailPadaHalaman = $jurnal->getCollection()->flatMap(fn ($item) => $item->detail);

        return view('jurnal.index', [
            'jurnal' => $jurnal,
            'periodeLaporan' => $this->formatPeriode($filter),
            'totalDebit' => $detailPadaHalaman->sum('debit'),
            'totalKredit' => $detailPadaHalaman->sum('kredit'),
        ]);
    }

    public function cetakPdf(Request $request)
    {
        $filter = $this->validasiFilterTanggal($request);
        $jurnal = $this->jurnalQuery($filter)->get();
        $detail = $jurnal->flatMap(fn ($item) => $item->detail);
        $dari = $filter['dari'] ?? 'awal';
        $sampai = $filter['sampai'] ?? 'terbaru';

        return Pdf::loadView('jurnal.pdf', [
            'jurnal' => $jurnal,
            'periodeLaporan' => $this->formatPeriode($filter),
            'totalDebit' => $detail->sum('debit'),
            'totalKredit' => $detail->sum('kredit'),
        ])->setPaper('a4', 'portrait')
            ->download('jurnal-umum-' . $dari . '-' . $sampai . '.pdf');
    }

    private function validasiFilterTanggal(Request $request): array
    {
        return $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
        ]);
    }

    private function jurnalQuery(array $filter): Builder
    {
        return JurnalUmum::with('detail.akun')
            ->when(isset($filter['dari']), fn ($query) => $query->whereDate('tanggal', '>=', $filter['dari']))
            ->when(isset($filter['sampai']), fn ($query) => $query->whereDate('tanggal', '<=', $filter['sampai']))
            ->orderBy('tanggal')
            ->orderBy('id');
    }

    private function formatPeriode(array $filter): string
    {
        $formatTanggal = fn (string $tanggal) => Carbon::parse($tanggal)->locale('id')->translatedFormat('j F Y');
        if (isset($filter['dari'], $filter['sampai'])) {
            $tanggalDari = $formatTanggal($filter['dari']);
            $tanggalSampai = $formatTanggal($filter['sampai']);
            return $tanggalDari === $tanggalSampai
                ? 'Periode ' . $tanggalDari
                : 'Periode ' . $tanggalDari . ' s.d. ' . $tanggalSampai;
        }
        if (isset($filter['dari'])) {
            return 'Mulai ' . $formatTanggal($filter['dari']);
        }
        if (isset($filter['sampai'])) {
            return 'Sampai ' . $formatTanggal($filter['sampai']);
        }

        return 'Semua Periode';
    }
    public function create()
    {
        return view('jurnal.create', [
            'akunPerJenis' => Akun::where('aktif', true)
                ->orderBy('jenis')
                ->orderBy('kode')
                ->get()
                ->groupBy('jenis'),
        ]);
    }
    public function store(Request $request, PencatatanJurnalService $service)
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'keterangan' => ['required', 'string', 'max:255'],
            'baris' => ['required', 'array', 'min:2'],
            'baris.*.akun_id' => ['required', 'exists:akun,id'],
            'baris.*.debit' => ['required', 'numeric', 'min:0'],
            'baris.*.kredit' => ['required', 'numeric', 'min:0'],
        ]);
        try {
            $jurnal = $service->buat($data['tanggal'], $data['keterangan'], 'Manual', random_int(100000, 999999), $data['baris'], auth()->id());
            return redirect()->route('jurnal.index')->with('berhasil', 'Jurnal ' . $jurnal->nomor_jurnal . ' berhasil diposting.');
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['jurnal' => $e->getMessage()]);
        }
    }
    public function show(JurnalUmum $jurnal) { return view('jurnal.show', ['jurnalUmum' => $jurnal->load('detail.akun', 'pembuat')]); }
}
