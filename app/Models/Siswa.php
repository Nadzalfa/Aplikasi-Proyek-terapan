<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Siswa extends Model
{
    protected $table = 'siswa';
    protected $fillable = ['nis', 'nama', 'jenjang', 'kelas', 'jenis_kelamin', 'alamat', 'nama_wali', 'nomor_telepon', 'aktif'];
    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }
    public function kasMasuk()
    {
        return $this->hasMany(KasMasuk::class, 'siswa_id');
    }
}
