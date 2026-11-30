<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SlipGaji extends Model
{
    protected $table = 'slip_gaji';
    protected $fillable = ['detail_penggajian_id', 'nomor_slip', 'dibuat_pada', 'dibuat_oleh'];
    protected function casts(): array
    {
        return ['dibuat_pada' => 'datetime'];
    }
    public function detail() { return $this->belongsTo(DetailPenggajian::class, 'detail_penggajian_id'); }
    public function pembuat() { return $this->belongsTo(User::class, 'dibuat_oleh'); }
}
