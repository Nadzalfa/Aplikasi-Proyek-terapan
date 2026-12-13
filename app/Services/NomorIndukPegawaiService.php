<?php

namespace App\Services;

use App\Models\Pegawai;
use InvalidArgumentException;

class NomorIndukPegawaiService
{
    public const PREFIX_NIP = [
        'Guru SDLB' => 'GSD',
        'Guru SMPLB' => 'GSMP',
        'Guru SMALB' => 'GSMA',
        'Bendahara' => 'BDH',
        'Kepala Sekolah' => 'KPL',
        'Guru Shadow' => 'GSH',
        'Staf' => 'STF',
    ];

    public function berikutnya(string $jabatan): string
    {
        $prefix = self::PREFIX_NIP[$jabatan] ?? throw new InvalidArgumentException('Jabatan pegawai tidak valid.');
        $nomorTerakhir = Pegawai::query()
            ->where('nip', 'like', $prefix.'-%')
            ->pluck('nip')
            ->map(static function (string $nip) use ($prefix): ?int {
                $pola = '/^'.preg_quote($prefix, '/').'-(\d+)$/';

                return preg_match($pola, $nip, $cocok) === 1 ? (int) $cocok[1] : null;
            })
            ->filter(static fn (?int $nomor): bool => $nomor !== null)
            ->max() ?? 0;

        return $prefix.'-'.str_pad((string) ($nomorTerakhir + 1), 3, '0', STR_PAD_LEFT);
    }
}
