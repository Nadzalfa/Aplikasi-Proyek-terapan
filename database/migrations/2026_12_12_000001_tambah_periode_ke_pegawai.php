<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('pegawai', 'periode_mulai')) {
            Schema::table('pegawai', function (Blueprint $table) {
                $table->date('periode_mulai')->nullable()->after('nama_bank');
            });
        }

        if (!Schema::hasColumn('pegawai', 'periode_selesai')) {
            Schema::table('pegawai', function (Blueprint $table) {
                $table->date('periode_selesai')->nullable()->after('periode_mulai');
            });
        }

        DB::table('pegawai')->whereNull('periode_mulai')->orderBy('id')->chunkById(500, function ($pegawai): void {
            foreach ($pegawai as $item) {
                DB::table('pegawai')
                    ->where('id', $item->id)
                    ->update(['periode_mulai' => now()->startOfYear()->toDateString()]);
            }
        });
    }

    public function down(): void
    {
        $kolom = array_values(array_filter(
            ['periode_mulai', 'periode_selesai'],
            fn ($nama) => Schema::hasColumn('pegawai', $nama)
        ));

        if ($kolom !== []) {
            Schema::table('pegawai', function (Blueprint $table) use ($kolom): void {
                $table->dropColumn($kolom);
            });
        }
    }
};
