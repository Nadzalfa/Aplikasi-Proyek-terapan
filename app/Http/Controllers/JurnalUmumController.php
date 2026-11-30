<?php

namespace App\Http\Controllers;

use App\Models\Akun;
use App\Models\JurnalUmum;
use App\Services\PencatatanJurnalService;
use Illuminate\Http\Request;

class JurnalUmumController extends Controller
{
    public function index(Request $request)
    {
        $jurnal = JurnalUmum::with('detail.akun')
            ->when($request->filled('dari'), fn ($q) => $q->whereDate('tanggal', '>=', $request->dari))
            ->when($request->filled('sampai'), fn ($q) => $q->whereDate('tanggal', '<=', $request->sampai))
            ->latest('tanggal')->paginate(20)->withQueryString();
        return view('jurnal.index', compact('jurnal'));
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
