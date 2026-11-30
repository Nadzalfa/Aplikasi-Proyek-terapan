<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailPenggajian extends Model
{
    protected $table = 'detail_penggajian';
    protected $fillable = ['periode_penggajian_id', 'pegawai_id', 'gaji_pokok', 'tunjangan', 'tunjangan_transportasi', 'tunjangan_bpjs', 'tunjangan_lain', 'total_gaji', 'indikator_anomali', 'keterangan_anomali', 'status', 'alasan_penolakan', 'diproses_oleh', 'diproses_pada', 'tanggal_pembayaran'];
    protected function casts(): array
    {
        return ['gaji_pokok' => 'decimal:2', 'tunjangan' => 'decimal:2', 'tunjangan_transportasi' => 'decimal:2', 'tunjangan_bpjs' => 'decimal:2', 'tunjangan_lain' => 'decimal:2', 'total_gaji' => 'decimal:2', 'indikator_anomali' => 'boolean', 'diproses_pada' => 'datetime', 'tanggal_pembayaran' => 'date'];
    }
    public function periode() { return $this->belongsTo(PeriodePenggajian::class, 'periode_penggajian_id'); }
    public function pegawai() { return $this->belongsTo(Pegawai::class, 'pegawai_id'); }
    public function slipGaji() { return $this->hasOne(SlipGaji::class, 'detail_penggajian_id'); }
    public function kasKeluar() { return $this->hasOne(KasKeluar::class, 'detail_penggajian_id'); }
    public function pemroses() { return $this->belongsTo(User::class, 'diproses_oleh'); }
}
