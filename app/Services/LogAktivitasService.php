<?php

namespace App\Services;

class LogAktivitasService
{
    public function catat(
        string $aksi,
        string $entitas,
        int|string|null $entitasId,
        string $deskripsi,
        ?int $penggunaId = null
    ): void
    {
        \App\Models\LogAktivitas::create([
            'pengguna_id' => $penggunaId ?? auth()->id(),
            'aksi' => $aksi,
            'entitas' => $entitas,
            'entitas_id' => $entitasId,
            'deskripsi' => $deskripsi,
            'alamat_ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
