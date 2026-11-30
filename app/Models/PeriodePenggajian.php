<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PeriodePenggajian extends Model
{
    protected $table = 'periode_penggajian';
    protected $fillable = ['bulan', 'tahun', 'status', 'total_gaji', 'alasan_penolakan', 'dibuat_oleh', 'diproses_oleh', 'diajukan_pada', 'diproses_pada'];
    protected function casts(): array
    {
        return ['total_gaji' => 'decimal:2', 'diajukan_pada' => 'datetime', 'diproses_pada' => 'datetime'];
    }
    public function detail() { return $this->hasMany(DetailPenggajian::class, 'periode_penggajian_id'); }
    public function kasKeluar() { return $this->hasMany(KasKeluar::class, 'periode_penggajian_id'); }
    public function pembuat() { return $this->belongsTo(User::class, 'dibuat_oleh'); }
    public function pemroses() { return $this->belongsTo(User::class, 'diproses_oleh'); }
}
