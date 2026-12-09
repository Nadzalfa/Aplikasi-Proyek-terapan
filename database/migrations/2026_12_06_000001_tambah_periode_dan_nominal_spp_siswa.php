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
        if (!Schema::hasColumn('siswa', 'nominal_spp')) {
            Schema::table('siswa', function (Blueprint $table) {
                $table->decimal('nominal_spp', 15, 2)->nullable()->after('nomor_telepon');
            });
        }
        if (!Schema::hasColumn('siswa', 'periode_mulai')) {
            Schema::table('siswa', function (Blueprint $table) {
                $table->date('periode_mulai')->nullable()->after('nominal_spp');
            });
        }
        if (!Schema::hasColumn('siswa', 'periode_selesai')) {
            Schema::table('siswa', function (Blueprint $table) {
                $table->date('periode_selesai')->nullable()->after('periode_mulai');
            });
        }

        if (!Schema::hasColumn('kas_masuk', 'periode_spp')) {
            Schema::table('kas_masuk', function (Blueprint $table) {
                $table->date('periode_spp')->nullable()->after('jenjang');
            });
        }

        if (Schema::hasColumn('kas_masuk', 'periode_spp')) {
            DB::table('kas_masuk')
                ->where('jenis_sumber', 'SPP')
                ->whereNull('periode_spp')
                ->orderBy('id')
                ->chunkById(500, function ($transaksi) {
                    foreach ($transaksi as $item) {
                        DB::table('kas_masuk')
                            ->where('id', $item->id)
                            ->update(['periode_spp' => Carbon::parse($item->tanggal)->startOfMonth()->toDateString()]);
                    }
                });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('kas_masuk', 'periode_spp')) {
            Schema::table('kas_masuk', function (Blueprint $table) {
                $table->dropColumn('periode_spp');
            });
        }

        $columnsToDrop = array_values(array_filter(
            ['nominal_spp', 'periode_mulai', 'periode_selesai'],
            fn ($column) => Schema::hasColumn('siswa', $column)
        ));
        if ($columnsToDrop !== []) {
            Schema::table('siswa', function (Blueprint $table) use ($columnsToDrop) {
                $table->dropColumn($columnsToDrop);
            });
        }
    }
};
