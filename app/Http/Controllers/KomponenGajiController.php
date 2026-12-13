<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanKomponenGajiRequest;
use App\Models\KomponenGaji;
use App\Models\Pegawai;
use App\Services\LogAktivitasService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class KomponenGajiController extends Controller
{
    public function index() { return redirect()->route('penggajian.index'); }
    public function create()
    {
        return view('komponen-gaji.create', [
            'pegawai' => Pegawai::where('aktif', true)
                ->whereDoesntHave('komponenGaji', fn ($query) => $query->where('aktif', true))
                ->get(),
        ]);
    }

    public function store(SimpanKomponenGajiRequest $request, LogAktivitasService $log)
    {
        $data = $request->validated();
        try {
            DB::transaction(function () use ($data, $log): void {
                $pegawai = Pegawai::whereKey($data['pegawai_id'])->lockForUpdate()->firstOrFail();
                if (!$pegawai->aktif) {
                    throw new InvalidArgumentException('Hanya pegawai aktif yang dapat diberi komponen gaji.');
                }
                if ($pegawai->komponenGaji()->where('aktif', true)->exists()) {
                    throw new InvalidArgumentException('Pegawai ini sudah memiliki komponen gaji aktif. Edit komponen yang ada atau nonaktifkan terlebih dahulu.');
                }

                $attributes = [...$data, ...$this->periodeKomponen($pegawai)];
                $attributes['tunjangan'] = (float) $data['tunjangan_transportasi']
                    + (float) $data['tunjangan_bpjs']
                    + (float) $data['tunjangan_lain'];
                $komponen = KomponenGaji::create($attributes);
                $log->catat('MENAMBAH', 'Komponen Gaji', $komponen->id, 'Memperbarui komponen gaji pegawai');
            });

            return redirect()->route('penggajian.index')->with('berhasil', 'Komponen gaji berhasil disimpan.');
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['pegawai_id' => $e->getMessage()]);
        }
    }

    public function show(KomponenGaji $komponen_gaji) { return view('komponen-gaji.show', ['komponen' => $komponen_gaji]); }
    public function edit(KomponenGaji $komponen_gaji) { return view('komponen-gaji.edit', ['komponen' => $komponen_gaji, 'pegawai' => Pegawai::where('aktif', true)->get()]); }
    public function update(SimpanKomponenGajiRequest $request, KomponenGaji $komponen_gaji, LogAktivitasService $log)
    {
        $data = $request->validated();
        try {
            DB::transaction(function () use ($data, $komponen_gaji, $log): void {
                $pegawai = Pegawai::whereKey($data['pegawai_id'])->lockForUpdate()->firstOrFail();
                $aktif = $data['aktif'] ?? $komponen_gaji->aktif;
                if ($aktif && $pegawai->komponenGaji()
                    ->where('aktif', true)
                    ->where('id', '!=', $komponen_gaji->id)
                    ->exists()) {
                    throw new InvalidArgumentException('Pegawai ini sudah memiliki komponen gaji aktif lainnya.');
                }

                $attributes = [...$data, ...$this->periodeKomponen($pegawai, $komponen_gaji)];
                $attributes['tunjangan'] = (float) $data['tunjangan_transportasi']
                    + (float) $data['tunjangan_bpjs']
                    + (float) $data['tunjangan_lain'];
                $komponen_gaji->update($attributes);
                $log->catat('MEMPERBARUI', 'Komponen Gaji', $komponen_gaji->id, 'Memperbarui komponen gaji pegawai');
            });

            return redirect()->route('penggajian.index')->with('berhasil', 'Komponen gaji berhasil diperbarui.');
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['pegawai_id' => $e->getMessage()]);
        }
    }
    public function destroy(KomponenGaji $komponen_gaji, LogAktivitasService $log)
    {
        $komponen_gaji->update(['aktif' => false]);
        $log->catat('MENONAKTIFKAN', 'Komponen Gaji', $komponen_gaji->id, 'Menonaktifkan komponen gaji');
        return back()->with('berhasil', 'Komponen gaji dinonaktifkan.');
    }

    private function periodeKomponen(Pegawai $pegawai, ?KomponenGaji $komponen = null): array
    {
        $periodeMulai = $pegawai->periode_mulai?->toDateString();
        if (!$periodeMulai) {
            $periodeMulai = $komponen && (int) $komponen->pegawai_id === (int) $pegawai->id
                ? $komponen->berlaku_mulai?->toDateString()
                : $pegawai->komponenGaji()->oldest('berlaku_mulai')->value('berlaku_mulai');
        }

        return [
            'berlaku_mulai' => $periodeMulai ?? $pegawai->created_at?->toDateString() ?? now()->toDateString(),
            'berlaku_selesai' => $pegawai->periode_selesai?->toDateString(),
        ];
    }
}
