<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sumber_dana', function (Blueprint $table): void {
            $table->dropUnique('sumber_dana_jenis_nama_unique');
        });
    }

    public function down(): void
    {
        Schema::table('sumber_dana', function (Blueprint $table): void {
            $table->unique(['jenis', 'nama']);
        });
    }
};
