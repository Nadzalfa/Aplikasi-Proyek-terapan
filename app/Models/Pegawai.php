<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pegawai extends Model
{
    protected $table = 'pegawai';
    protected $fillable = ['nip', 'nama', 'jabatan', 'nomor_rekening', 'nama_bank', 'aktif'];
    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }
    public function komponenGaji()
    {
        return $this->hasMany(KomponenGaji::class, 'pegawai_id');
    }
    public function detailPenggajian()
    {
        return $this->hasMany(DetailPenggajian::class, 'pegawai_id');
    }
}
