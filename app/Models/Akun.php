<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Akun extends Model
{
    protected $table = 'akun';
    protected $fillable = ['kode', 'nama', 'jenis', 'posisi_normal', 'aktif', 'induk_akun_id'];
    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }
    public function induk() { return $this->belongsTo(Akun::class, 'induk_akun_id'); }
    public function anak() { return $this->hasMany(Akun::class, 'induk_akun_id'); }
    public function detailJurnal() { return $this->hasMany(DetailJurnal::class, 'akun_id'); }
}
