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
        Schema::create('sumber_dana', function (Blueprint $table) {
            $table->id();
            $table->enum('jenis', ['Dana BOS', 'Donatur']);
            $table->string('nama');
            $table->string('keterangan')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
            $table->unique(['jenis', 'nama']);
        });

        Schema::table('kas_masuk', function (Blueprint $table) {
            $table->foreignId('sumber_dana_id')->nullable()->after('nama_sumber')
                ->constrained('sumber_dana')->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kas_masuk', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sumber_dana_id');
        });
        Schema::dropIfExists('sumber_dana');
    }
};
