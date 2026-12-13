<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('pegawai', 'metode_pembayaran')) {
            Schema::table('pegawai', function (Blueprint $table) {
                $table->string('metode_pembayaran', 20)->default('Cash')->after('nama_bank');
            });
        }

        DB::table('pegawai')
            ->where(function ($query) {
                $query->whereNotNull('nama_bank')
                    ->orWhereNotNull('nomor_rekening');
            })
            ->where('metode_pembayaran', 'Cash')
            ->update(['metode_pembayaran' => 'Transfer']);
    }

    public function down(): void
    {
        if (Schema::hasColumn('pegawai', 'metode_pembayaran')) {
            Schema::table('pegawai', function (Blueprint $table) {
                $table->dropColumn('metode_pembayaran');
            });
        }
    }
};
