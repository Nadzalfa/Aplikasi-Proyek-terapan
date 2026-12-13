<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanPegawaiRequest;
use App\Models\Pegawai;
use App\Services\LogAktivitasService;
use App\Services\NomorIndukPegawaiService;

class PegawaiController extends Controller
{
    public function __construct(private NomorIndukPegawaiService $nomorInduk)
    {
    }

    public function index() { return view('pegawai.index', ['pegawai' => Pegawai::with('komponenGaji')->latest()->paginate(20)]); }

    public function create()
    {
        return view('pegawai.create', [
            'nipsBerikutnya' => $this->nipsUntukForm(),
            'daftarBank' => $this->bankUntukForm(),
        ]);
    }

    public function store(SimpanPegawaiRequest $request, LogAktivitasService $log)
    {
        $data = $request->validated();
        $data = $this->bersihkanRekeningJikaCash($data);
        $data['periode_mulai'] ??= now()->startOfYear()->toDateString();
        $pegawai = Pegawai::create([
            ...$data,
            'nip' => $this->nomorInduk->berikutnya($data['jabatan']),
        ]);
        $log->catat('MENAMBAH', 'Pegawai', $pegawai->id, 'Menambah pegawai ' . $pegawai->nama);
        return redirect()->route('pegawai.index')->with('berhasil', 'Data pegawai berhasil disimpan.');
    }

    public function show(Pegawai $pegawai) { return view('pegawai.show', ['pegawai' => $pegawai->load('komponenGaji', 'detailPenggajian')]); }

    public function edit(Pegawai $pegawai)
    {
        return view('pegawai.edit', [
            'pegawai' => $pegawai,
            'nipsBerikutnya' => $this->nipsUntukForm($pegawai),
            'daftarBank' => $this->bankUntukForm($pegawai),
        ]);
    }

    public function update(SimpanPegawaiRequest $request, Pegawai $pegawai, LogAktivitasService $log)
    {
        $data = $request->validated();
        $data = $this->bersihkanRekeningJikaCash($data);
        $data['periode_mulai'] ??= $pegawai->periode_mulai?->toDateString() ?? now()->startOfYear()->toDateString();
        if ($data['jabatan'] !== $pegawai->jabatan) {
            $data['nip'] = $this->nomorInduk->berikutnya($data['jabatan']);
        }
        $pegawai->update($data);
        $pegawai->komponenGaji()->update([
            'berlaku_mulai' => $pegawai->periode_mulai?->toDateString(),
            'berlaku_selesai' => $pegawai->periode_selesai?->toDateString(),
        ]);
        $log->catat('MEMPERBARUI', 'Pegawai', $pegawai->id, 'Memperbarui pegawai ' . $pegawai->nama);
        return redirect()->route('pegawai.index')->with('berhasil', 'Data pegawai berhasil diperbarui.');
    }

    public function destroy(Pegawai $pegawai, LogAktivitasService $log)
    {
        $pegawai->update(['aktif' => false]);
        $log->catat('MENONAKTIFKAN', 'Pegawai', $pegawai->id, 'Menonaktifkan pegawai ' . $pegawai->nama);
        return back()->with('berhasil', 'Pegawai berhasil dinonaktifkan.');
    }

    private function nipsUntukForm(?Pegawai $pegawai = null): array
    {
        $nips = [];
        foreach (array_keys(NomorIndukPegawaiService::PREFIX_NIP) as $jabatan) {
            $nips[$jabatan] = $pegawai?->jabatan === $jabatan
                ? $pegawai->nip
                : $this->nomorInduk->berikutnya($jabatan);
        }

        return $nips;
    }

    private function bankUntukForm(?Pegawai $pegawai = null): array
    {
        $daftarBank = SimpanPegawaiRequest::BANK_OPTIONS;
        if ($pegawai?->nama_bank && ! in_array($pegawai->nama_bank, $daftarBank, true)) {
            $daftarBank[] = $pegawai->nama_bank;
        }

        return $daftarBank;
    }

    private function bersihkanRekeningJikaCash(array $data): array
    {
        if ($data['metode_pembayaran'] === 'Cash') {
            $data['nama_bank'] = null;
            $data['nomor_rekening'] = null;
        }

        return $data;
    }
}
