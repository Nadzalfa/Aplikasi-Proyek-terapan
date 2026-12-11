<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const JENJANG_LAMA_KE_BARU = [
        'SD' => 'SDLB',
        'SMP' => 'SMPLB',
        'SMA' => 'SMALB',
    ];

    public function up(): void
    {
        foreach (self::JENJANG_LAMA_KE_BARU as $lama => $baru) {
            $tarifLamaAda = DB::table('nominal_spp_jenjang')->where('jenjang', $lama)->exists();
            $tarifBaruAda = DB::table('nominal_spp_jenjang')->where('jenjang', $baru)->exists();

            if ($tarifLamaAda && $tarifBaruAda) {
                DB::table('nominal_spp_jenjang')->where('jenjang', $lama)->delete();
            } elseif ($tarifLamaAda) {
                DB::table('nominal_spp_jenjang')->where('jenjang', $lama)->update(['jenjang' => $baru]);
            }

            DB::table('siswa')->where('jenjang', $lama)->update(['jenjang' => $baru]);
            DB::table('kas_masuk')->where('jenjang', $lama)->update(['jenjang' => $baru]);
        }
    }

    public function down(): void
    {
        foreach (array_flip(self::JENJANG_LAMA_KE_BARU) as $baru => $lama) {
            DB::table('nominal_spp_jenjang')->where('jenjang', $baru)->update(['jenjang' => $lama]);
            DB::table('siswa')->where('jenjang', $baru)->update(['jenjang' => $lama]);
            DB::table('kas_masuk')->where('jenjang', $baru)->update(['jenjang' => $lama]);
        }
    }
};
