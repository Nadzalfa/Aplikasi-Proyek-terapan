<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KasMasuk extends Model
{
    protected $table = 'kas_masuk';
    protected $fillable = ['nomor_transaksi', 'jenis_sumber', 'siswa_id', 'jenjang', 'periode_spp', 'sumber_dana_id', 'nama_sumber', 'tanggal', 'nominal', 'keterangan', 'metode_pembayaran', 'nama_bank', 'nomor_rekening', 'bukti_transfer', 'dibuat_oleh', 'dibatalkan_pada', 'dibatalkan_oleh'];
    protected function casts(): array
    {
        return ['tanggal' => 'date', 'periode_spp' => 'date', 'nominal' => 'decimal:2', 'dibatalkan_pada' => 'datetime'];
    }
    public function siswa() { return $this->belongsTo(Siswa::class, 'siswa_id'); }
    public function sumberDana() { return $this->belongsTo(SumberDana::class, 'sumber_dana_id'); }
    public function pembuat() { return $this->belongsTo(User::class, 'dibuat_oleh'); }
    public function pembatal() { return $this->belongsTo(User::class, 'dibatalkan_oleh'); }
    public function jurnal() { return $this->morphOne(JurnalUmum::class, 'referensi', 'referensi_tipe', 'referensi_id'); }
}
