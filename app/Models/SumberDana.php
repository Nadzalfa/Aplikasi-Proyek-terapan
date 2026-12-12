<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SumberDana extends Model
{
    protected $table = 'sumber_dana';
    protected $fillable = ['jenis', 'nama', 'keterangan', 'tanggal', 'nominal', 'metode_pembayaran', 'nama_bank', 'nomor_rekening', 'bukti_transfer', 'aktif'];
    protected function casts(): array
    {
        return ['aktif' => 'boolean', 'tanggal' => 'date', 'nominal' => 'decimal:2'];
    }
    public function kasMasuk()
    {
        return $this->hasMany(KasMasuk::class, 'sumber_dana_id');
    }
}
