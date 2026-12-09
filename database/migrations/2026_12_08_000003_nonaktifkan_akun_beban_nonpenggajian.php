<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('akun')
            ->where('jenis', 'beban')
            ->where('kode', '!=', '5001')
            ->update(['aktif' => false]);

        Schema::create('rincian_renovasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kas_keluar_id')->constrained('kas_keluar')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('jenis_renovasi');
            $table->text('deskripsi_pekerjaan');
            $table->decimal('nominal', 15, 2);
            $table->timestamps();
        });

        Schema::create('rincian_pemeliharaan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kas_keluar_id')->constrained('kas_keluar')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('nama_aset');
            $table->string('jenis_pemeliharaan');
            $table->text('deskripsi_pemeliharaan');
            $table->decimal('nominal', 15, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rincian_pemeliharaan');
        Schema::dropIfExists('rincian_renovasi');
        DB::table('akun')
            ->where('jenis', 'beban')
            ->whereIn('kode', ['5002', '5003', '5004'])
            ->update(['aktif' => true]);
    }
};