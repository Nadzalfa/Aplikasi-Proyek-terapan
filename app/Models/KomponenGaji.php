<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KomponenGaji extends Model
{
    protected $table = 'komponen_gaji';
    protected $fillable = ['pegawai_id', 'gaji_pokok', 'tunjangan', 'tunjangan_transportasi', 'tunjangan_bpjs', 'tunjangan_lain', 'berlaku_mulai', 'berlaku_selesai', 'aktif'];
    protected function casts(): array
    {
        return ['gaji_pokok' => 'decimal:2', 'tunjangan' => 'decimal:2', 'tunjangan_transportasi' => 'decimal:2', 'tunjangan_bpjs' => 'decimal:2', 'tunjangan_lain' => 'decimal:2', 'berlaku_mulai' => 'date', 'berlaku_selesai' => 'date', 'aktif' => 'boolean'];
    }
    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }
}
