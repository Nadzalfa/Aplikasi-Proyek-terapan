<?php

namespace App\Services;

class LogAktivitasService
{
    public function catat(string $aksi, string $entitas, int|string|null $entitasId, string $deskripsi): void
    {
        \App\Models\LogAktivitas::create([
            'pengguna_id' => auth()->id(),
            'aksi' => $aksi,
            'entitas' => $entitas,
            'entitas_id' => $entitasId,
            'deskripsi' => $deskripsi,
            'alamat_ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
