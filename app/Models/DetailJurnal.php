<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailJurnal extends Model
{
    protected $table = 'detail_jurnal';
    protected $fillable = ['jurnal_umum_id', 'akun_id', 'debit', 'kredit'];
    protected function casts(): array
    {
        return ['debit' => 'decimal:2', 'kredit' => 'decimal:2'];
    }
    public function jurnal() { return $this->belongsTo(JurnalUmum::class, 'jurnal_umum_id'); }
    public function akun() { return $this->belongsTo(Akun::class, 'akun_id'); }
}
