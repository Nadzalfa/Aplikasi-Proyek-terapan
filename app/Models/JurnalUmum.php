<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JurnalUmum extends Model
{
    protected $table = 'jurnal_umum';
    protected $fillable = ['nomor_jurnal', 'tanggal', 'keterangan', 'referensi_tipe', 'referensi_id', 'status', 'dibuat_oleh', 'diposting_pada'];
    protected function casts(): array
    {
        return ['tanggal' => 'date', 'diposting_pada' => 'datetime'];
    }
    public function detail() { return $this->hasMany(DetailJurnal::class, 'jurnal_umum_id'); }
    public function pembuat() { return $this->belongsTo(User::class, 'dibuat_oleh'); }
    public function referensi() { return $this->morphTo(__FUNCTION__, 'referensi_tipe', 'referensi_id'); }
}
