<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('kas_masuk', 'metode_pembayaran')) {
            Schema::table('kas_masuk', function (Blueprint $table) {
                $table->string('metode_pembayaran', 20)->default('Cash');
            });
        }
        if (!Schema::hasColumn('kas_masuk', 'nama_bank')) {
            Schema::table('kas_masuk', function (Blueprint $table) {
                $table->string('nama_bank', 100)->nullable();
            });
        }
        if (!Schema::hasColumn('kas_masuk', 'nomor_rekening')) {
            Schema::table('kas_masuk', function (Blueprint $table) {
                $table->string('nomor_rekening', 50)->nullable();
            });
        }
        if (!Schema::hasColumn('kas_masuk', 'bukti_transfer')) {
            Schema::table('kas_masuk', function (Blueprint $table) {
                $table->string('bukti_transfer')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::table('kas_masuk', function (Blueprint $table) {
            $table->dropColumn(['metode_pembayaran', 'nama_bank', 'nomor_rekening', 'bukti_transfer']);
        });
    }
};