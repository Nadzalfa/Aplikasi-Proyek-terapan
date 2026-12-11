<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nominal_spp_jenjang', function (Blueprint $table) {
            $table->id();
            $table->string('jenjang', 10)->unique();
            $table->decimal('nominal_spp', 15, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nominal_spp_jenjang');
    }
};
