<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('kas_masuk', 'periode_spp')) {
            Schema::table('kas_masuk', function (Blueprint $table) {
                $table->date('periode_spp')->nullable()->after('jenjang');
            });
        }
        if (!Schema::hasIndex('kas_masuk', ['siswa_id', 'periode_spp'])) {
            Schema::table('kas_masuk', function (Blueprint $table) {
                $table->index(['siswa_id', 'periode_spp']);
            });
        }

        DB::table('kas_masuk')
            ->where('jenis_sumber', 'SPP')
            ->whereNull('periode_spp')
            ->orderBy('id')
            ->chunkById(100, function ($transaksi) {
                foreach ($transaksi as $item) {
                    DB::table('kas_masuk')
                        ->where('id', $item->id)
                        ->update([
                            'periode_spp' => Carbon::parse($item->tanggal)->startOfMonth()->toDateString(),
                        ]);
                }
            });
    }

    public function down(): void
    {
        if (Schema::hasIndex('kas_masuk', ['siswa_id', 'periode_spp'])) {
            Schema::table('kas_masuk', function (Blueprint $table) {
                $table->dropIndex(['siswa_id', 'periode_spp']);
            });
        }
        if (Schema::hasColumn('kas_masuk', 'periode_spp')) {
            Schema::table('kas_masuk', function (Blueprint $table) {
                $table->dropColumn('periode_spp');
            });
        }
    }
};
