<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NominalSppJenjang extends Model
{
    protected $table = 'nominal_spp_jenjang';

    protected $fillable = ['jenjang', 'nominal_spp'];

    protected function casts(): array
    {
        return ['nominal_spp' => 'decimal:2'];
    }
}
