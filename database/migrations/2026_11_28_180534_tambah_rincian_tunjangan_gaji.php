<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('komponen_gaji', function (Blueprint $table) {
            $table->decimal('tunjangan_transportasi', 15, 2)->default(0)->after('tunjangan');
            $table->decimal('tunjangan_bpjs', 15, 2)->default(0)->after('tunjangan_transportasi');
            $table->decimal('tunjangan_lain', 15, 2)->default(0)->after('tunjangan_bpjs');
        });

        Schema::table('detail_penggajian', function (Blueprint $table) {
            $table->decimal('tunjangan_transportasi', 15, 2)->default(0)->after('tunjangan');
            $table->decimal('tunjangan_bpjs', 15, 2)->default(0)->after('tunjangan_transportasi');
            $table->decimal('tunjangan_lain', 15, 2)->default(0)->after('tunjangan_bpjs');
        });

        DB::table('komponen_gaji')->update([
            'tunjangan_lain' => DB::raw('COALESCE(tunjangan, 0)'),
        ]);
        DB::table('detail_penggajian')->update([
            'tunjangan_lain' => DB::raw('COALESCE(tunjangan, 0)'),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('komponen_gaji', function (Blueprint $table) {
            $table->dropColumn(['tunjangan_transportasi', 'tunjangan_bpjs', 'tunjangan_lain']);
        });
        Schema::table('detail_penggajian', function (Blueprint $table) {
            $table->dropColumn(['tunjangan_transportasi', 'tunjangan_bpjs', 'tunjangan_lain']);
        });
    }
};
