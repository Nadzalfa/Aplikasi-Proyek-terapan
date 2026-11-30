<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('detail_penggajian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_penggajian_id')->constrained('periode_penggajian')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('pegawai_id')->constrained('pegawai')->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('gaji_pokok', 15, 2);
            $table->decimal('tunjangan', 15, 2);
            $table->decimal('total_gaji', 15, 2);
            $table->boolean('indikator_anomali')->default(false);
            $table->text('keterangan_anomali')->nullable();
            $table->timestamps();
            $table->unique(['periode_penggajian_id', 'pegawai_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('detail_penggajian');
    }
};
