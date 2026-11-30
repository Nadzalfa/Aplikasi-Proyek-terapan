<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanPegawaiRequest;
use App\Models\Pegawai;
use App\Services\LogAktivitasService;

class PegawaiController extends Controller
{
    private const PREFIX_NIP = [
        'Guru' => 'GR',
        'Staf' => 'STF',
        'Kepala Sekolah' => 'KPL',
    ];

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
        $pegawai = Pegawai::create([
            ...$data,
            'nip' => $this->nipBerikutnya(self::PREFIX_NIP[$data['jabatan']]),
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
        if ($data['jabatan'] !== $pegawai->jabatan) {
            $data['nip'] = $this->nipBerikutnya(self::PREFIX_NIP[$data['jabatan']]);
        }
        $pegawai->update($data);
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
        foreach (self::PREFIX_NIP as $jabatan => $prefix) {
            $nips[$jabatan] = $pegawai?->jabatan === $jabatan
                ? $pegawai->nip
                : $this->nipBerikutnya($prefix);
        }
        return $nips;
    }

    private function nipBerikutnya(string $prefix): string
    {
        $nomorTerakhir = Pegawai::query()
            ->where('nip', 'like', $prefix . '-%')
            ->pluck('nip')
            ->map(static function (string $nip) use ($prefix): ?int {
                $pola = '/^' . preg_quote($prefix, '/') . '-(\d+)$/';
                return preg_match($pola, $nip, $cocok) === 1 ? (int) $cocok[1] : null;
            })
            ->filter(static fn (?int $nomor): bool => $nomor !== null)
            ->max() ?? 0;

        return $prefix . '-' . str_pad((string) ($nomorTerakhir + 1), 3, '0', STR_PAD_LEFT);
    }

    private function bankUntukForm(?Pegawai $pegawai = null): array
    {
        $daftarBank = SimpanPegawaiRequest::BANK_OPTIONS;
        if ($pegawai?->nama_bank && ! in_array($pegawai->nama_bank, $daftarBank, true)) {
            $daftarBank[] = $pegawai->nama_bank;
        }
        return $daftarBank;
    }
}
