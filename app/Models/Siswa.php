<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Siswa extends Model
{
    protected $table = 'siswa';
    protected $fillable = ['nis', 'nama', 'jenjang', 'kelas', 'jenis_kelamin', 'alamat', 'nama_wali', 'nomor_telepon', 'nominal_spp', 'periode_mulai', 'periode_selesai', 'aktif'];
    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'nominal_spp' => 'decimal:2',
            'periode_mulai' => 'date',
            'periode_selesai' => 'date',
        ];
    }

    public function dapatBayarSpp(): bool
    {
        $hariIni = now()->startOfDay();

        return $this->aktif
            && $this->nominal_spp !== null
            && $this->periode_mulai !== null
            && $this->periode_selesai !== null
            && $this->periode_mulai->lte($hariIni)
            && $this->periode_selesai->gte($hariIni);
    }

    public function masaAktifBerakhir(): bool
    {
        return $this->periode_selesai !== null && $this->periode_selesai->lt(now()->startOfDay());
    }

    public function kasMasuk()
    {
        return $this->hasMany(KasMasuk::class, 'siswa_id');
    }

    public function tagihanSpp()
    {
        if (!$this->periode_mulai || !$this->periode_selesai) {
            return collect();
        }

        $pembayaran = $this->relationLoaded('kasMasuk')
            ? $this->kasMasuk->filter(fn ($item) => $item->jenis_sumber === 'SPP' && !$item->dibatalkan_pada)
            : $this->kasMasuk()
                ->where('jenis_sumber', 'SPP')
                ->whereNull('dibatalkan_pada')
                ->get();
        $pembayaran = $pembayaran->keyBy(fn ($item) => ($item->periode_spp ?? $item->tanggal)->format('Y-m'));

        $bulanMulai = $this->periode_mulai->copy()->startOfMonth();
        $bulanSelesai = $this->periode_selesai->copy()->startOfMonth();
        $bulanIni = now()->startOfMonth();
        $tagihan = collect();

        for ($bulan = $bulanMulai->copy(); $bulan->lte($bulanSelesai); $bulan->addMonth()) {
            $pembayaranBulan = $pembayaran->get($bulan->format('Y-m'));
            $status = $pembayaranBulan
                ? 'Lunas'
                : ($bulan->lt($bulanIni) ? 'Tunggakan' : 'Belum Dibayar');

            $tagihan->push([
                'periode' => $bulan->toDateString(),
                'label' => $bulan->copy()->locale('id')->translatedFormat('F Y'),
                'status' => $status,
                'pembayaran' => $pembayaranBulan,
            ]);
        }

        return $tagihan;
    }

    public function memilikiTagihanSppBelumLunas(): bool
    {
        $hariIni = now()->startOfDay();
        if (
            !$this->aktif
            || $this->nominal_spp === null
            || !$this->periode_mulai
            || !$this->periode_selesai
            || $this->periode_mulai->gt($hariIni)
            || $this->periode_mulai->gt($this->periode_selesai)
        ) {
            return false;
        }

        return $this->tagihanSpp()->contains(fn ($item) => $item['status'] !== 'Lunas');
    }
}
