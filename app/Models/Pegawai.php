<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pegawai extends Model
{
    protected $table = 'pegawai';
    protected $fillable = ['nip', 'nama', 'jabatan', 'metode_pembayaran', 'nomor_rekening', 'nama_bank', 'periode_mulai', 'periode_selesai', 'aktif'];
    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'periode_mulai' => 'date',
            'periode_selesai' => 'date',
        ];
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
