<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sumber_dana', function (Blueprint $table) {
            if (!Schema::hasColumn('sumber_dana', 'metode_pembayaran')) {
                $table->string('metode_pembayaran', 20)->default('Cash');
            }
            if (!Schema::hasColumn('sumber_dana', 'nama_bank')) {
                $table->string('nama_bank', 100)->nullable();
            }
            if (!Schema::hasColumn('sumber_dana', 'nomor_rekening')) {
                $table->string('nomor_rekening', 50)->nullable();
            }
            if (!Schema::hasColumn('sumber_dana', 'bukti_transfer')) {
                $table->string('bukti_transfer')->nullable();
            }
        });

        Schema::table('kas_keluar', function (Blueprint $table) {
            if (!Schema::hasColumn('kas_keluar', 'jenis_pengeluaran')) {
                $table->string('jenis_pengeluaran', 60)->nullable();
            }
            if (!Schema::hasColumn('kas_keluar', 'nama_toko')) {
                $table->string('nama_toko')->nullable();
            }
            if (!Schema::hasColumn('kas_keluar', 'nama_perlengkapan')) {
                $table->string('nama_perlengkapan')->nullable();
            }
            if (!Schema::hasColumn('kas_keluar', 'jumlah')) {
                $table->unsignedInteger('jumlah')->nullable();
            }
            if (!Schema::hasColumn('kas_keluar', 'satuan')) {
                $table->string('satuan', 50)->nullable();
            }
            if (!Schema::hasColumn('kas_keluar', 'harga_satuan')) {
                $table->decimal('harga_satuan', 15, 2)->nullable();
            }
            if (!Schema::hasColumn('kas_keluar', 'bukti_transaksi')) {
                $table->string('bukti_transaksi')->nullable();
            }
            if (!Schema::hasColumn('kas_keluar', 'nama_penerima')) {
                $table->string('nama_penerima')->nullable();
            }
            if (!Schema::hasColumn('kas_keluar', 'jenis_renovasi')) {
                $table->string('jenis_renovasi')->nullable();
            }
            if (!Schema::hasColumn('kas_keluar', 'deskripsi_pekerjaan')) {
                $table->text('deskripsi_pekerjaan')->nullable();
            }
            if (!Schema::hasColumn('kas_keluar', 'tanggal_renovasi')) {
                $table->date('tanggal_renovasi')->nullable();
            }
            if (!Schema::hasColumn('kas_keluar', 'nama_aset')) {
                $table->string('nama_aset')->nullable();
            }
            if (!Schema::hasColumn('kas_keluar', 'jenis_pemeliharaan')) {
                $table->string('jenis_pemeliharaan')->nullable();
            }
            if (!Schema::hasColumn('kas_keluar', 'deskripsi_pemeliharaan')) {
                $table->text('deskripsi_pemeliharaan')->nullable();
            }
            if (!Schema::hasColumn('kas_keluar', 'tanggal_pemeliharaan')) {
                $table->date('tanggal_pemeliharaan')->nullable();
            }
            if (!Schema::hasColumn('kas_keluar', 'status')) {
                $table->string('status', 40)->default('Disetujui');
            }
            if (!Schema::hasColumn('kas_keluar', 'alasan_penolakan')) {
                $table->text('alasan_penolakan')->nullable();
            }
            if (!Schema::hasColumn('kas_keluar', 'diproses_oleh')) {
                $table->foreignId('diproses_oleh')->nullable()->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            }
            if (!Schema::hasColumn('kas_keluar', 'diproses_pada')) {
                $table->timestamp('diproses_pada')->nullable();
            }
            if (!Schema::hasColumn('kas_keluar', 'metode_pembayaran')) {
                $table->string('metode_pembayaran', 20)->nullable();
            }
            if (!Schema::hasColumn('kas_keluar', 'bukti_pembayaran')) {
                $table->string('bukti_pembayaran')->nullable();
            }
            if (!Schema::hasColumn('kas_keluar', 'dibayarkan_pada')) {
                $table->timestamp('dibayarkan_pada')->nullable();
            }
        });

    }

    public function down(): void
    {
        Schema::table('kas_keluar', function (Blueprint $table) {
            $columns = [
                'jenis_pengeluaran', 'nama_toko', 'nama_perlengkapan',
                'jumlah', 'satuan', 'harga_satuan', 'bukti_transaksi', 'nama_penerima',
                'jenis_renovasi', 'deskripsi_pekerjaan', 'tanggal_renovasi', 'nama_aset',
                'jenis_pemeliharaan', 'deskripsi_pemeliharaan', 'tanggal_pemeliharaan',
                'status', 'alasan_penolakan', 'diproses_oleh', 'diproses_pada',
                'metode_pembayaran', 'bukti_pembayaran', 'dibayarkan_pada',
            ];
            foreach ($columns as $column) {
                if (!Schema::hasColumn('kas_keluar', $column)) {
                    continue;
                }
                if ($column === 'diproses_oleh') {
                    $table->dropConstrainedForeignId($column);
                } else {
                    $table->dropColumn($column);
                }
            }
        });
        Schema::table('sumber_dana', function (Blueprint $table) {
            $table->dropColumn(['metode_pembayaran', 'nama_bank', 'nomor_rekening', 'bukti_transfer']);
        });
    }
};
