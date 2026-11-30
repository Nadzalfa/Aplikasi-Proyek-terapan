<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KasKeluar extends Model
{
    protected $table = 'kas_keluar';
    protected $fillable = ['nomor_transaksi', 'periode_penggajian_id', 'detail_penggajian_id', 'tanggal', 'nominal', 'keterangan', 'dibuat_oleh'];
    protected function casts(): array
    {
        return ['tanggal' => 'date', 'nominal' => 'decimal:2'];
    }
    public function periode() { return $this->belongsTo(PeriodePenggajian::class, 'periode_penggajian_id'); }
    public function detailPenggajian() { return $this->belongsTo(DetailPenggajian::class, 'detail_penggajian_id'); }
    public function pembuat() { return $this->belongsTo(User::class, 'dibuat_oleh'); }
    public function jurnal() { return $this->morphOne(JurnalUmum::class, 'referensi', 'referensi_tipe', 'referensi_id'); }
}
