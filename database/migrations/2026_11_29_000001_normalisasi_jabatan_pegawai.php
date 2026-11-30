<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('pegawai')
            ->where('jabatan', 'Staf Tata Usaha')
            ->update(['jabatan' => 'Staf']);
    }

    public function down(): void
    {
        // The original label cannot be restored safely after new staff records are added.
    }
};
