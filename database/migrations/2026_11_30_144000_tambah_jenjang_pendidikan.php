<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('siswa', function (Blueprint $table) {
            $table->string('jenjang', 10)->nullable();
        });

        Schema::table('kas_masuk', function (Blueprint $table) {
            $table->string('jenjang', 10)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('kas_masuk', function (Blueprint $table) {
            $table->dropColumn('jenjang');
        });

        Schema::table('siswa', function (Blueprint $table) {
            $table->dropColumn('jenjang');
        });
    }
};
