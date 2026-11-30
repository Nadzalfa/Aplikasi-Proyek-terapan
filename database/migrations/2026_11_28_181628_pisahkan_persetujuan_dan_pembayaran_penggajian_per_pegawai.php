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
        Schema::table('detail_penggajian', function (Blueprint $table) {
            $table->enum('status', ['Draft', 'Menunggu Persetujuan', 'Disetujui', 'Ditolak', 'Dibayarkan'])
                ->default('Draft');
            $table->text('alasan_penolakan')->nullable();
            $table->foreignId('diproses_oleh')->nullable()->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->timestamp('diproses_pada')->nullable();
            $table->date('tanggal_pembayaran')->nullable();
        });

        foreach (DB::table('detail_penggajian')->get() as $detail) {
            $periode = DB::table('periode_penggajian')->where('id', $detail->periode_penggajian_id)->first();
            if ($periode) {
                $kasKeluar = $periode->status === 'Dibayarkan'
                    ? DB::table('kas_keluar')->where('periode_penggajian_id', $periode->id)->first()
                    : null;
                DB::table('detail_penggajian')->where('id', $detail->id)->update([
                    'status' => $periode->status,
                    'alasan_penolakan' => $periode->alasan_penolakan,
                    'diproses_oleh' => $periode->diproses_oleh,
                    'diproses_pada' => $periode->diproses_pada,
                    'tanggal_pembayaran' => $kasKeluar?->tanggal,
                ]);
            }
        }

        Schema::table('kas_keluar', function (Blueprint $table) {
            $table->index('periode_penggajian_id');
            $table->dropUnique('kas_keluar_periode_penggajian_id_unique');
            $table->foreignId('detail_penggajian_id')->nullable()->unique()
                ->constrained('detail_penggajian')->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kas_keluar', function (Blueprint $table) {
            $table->dropConstrainedForeignId('detail_penggajian_id');
            $table->dropIndex('kas_keluar_periode_penggajian_id_index');
            $table->unique('periode_penggajian_id');
        });

        Schema::table('detail_penggajian', function (Blueprint $table) {
            $table->dropConstrainedForeignId('diproses_oleh');
            $table->dropColumn(['status', 'alasan_penolakan', 'diproses_pada', 'tanggal_pembayaran']);
        });
    }
};
