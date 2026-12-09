<?php

namespace App\Services;

use App\Models\KasKeluar;
use App\Models\KasMasuk;

class SaldoKasService
{
    public function tersedia(): float
    {
        return (float) KasMasuk::whereNull('dibatalkan_pada')->sum('nominal')
            - (float) KasKeluar::sum('nominal');
    }
}
