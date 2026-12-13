<?php

namespace App\Imports;

use App\Http\Requests\SimpanPegawaiRequest;
use App\Models\Pegawai;
use App\Services\NomorIndukPegawaiService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class PegawaiImport implements ToCollection, WithHeadingRow
{
    private int $jumlahDiimpor = 0;

    public function __construct(private NomorIndukPegawaiService $nomorInduk) {}

    public function collection(Collection $rows): void
    {
        $barisData = [];
        $nomorBaris = 2;

        foreach ($rows as $row) {
            $data = $this->normalisasi($row->toArray());
            if (count(array_filter($data, static fn ($value) => $value !== null)) > 0) {
                $barisData[] = ['nomor' => $nomorBaris, 'data' => $data];
            }
            $nomorBaris++;
        }

        if ($barisData === []) {
            throw ValidationException::withMessages([
                'file' => 'File Excel belum berisi data guru/pegawai.',
            ]);
        }

        $pesanKesalahan = [];
        $dataTervalidasi = [];
        foreach ($barisData as $baris) {
            $data = $baris['data'];
            $validator = Validator::make($data, [
                'nama' => ['required', 'string', 'max:255'],
                'jabatan' => ['required', Rule::in(array_keys(NomorIndukPegawaiService::PREFIX_NIP))],
                'metode_pembayaran' => ['required', Rule::in(['Cash', 'Transfer'])],
                'nama_bank' => ['exclude_unless:metode_pembayaran,Transfer', 'required', 'string', 'max:50', Rule::in(SimpanPegawaiRequest::BANK_OPTIONS)],
                'nomor_rekening' => ['exclude_unless:metode_pembayaran,Transfer', 'required', 'string', 'max:50'],
                'periode_mulai' => ['nullable', 'date'],
                'periode_selesai' => ['nullable', 'date', 'after_or_equal:periode_mulai'],
            ]);

            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $pesan) {
                    $pesanKesalahan[] = "Baris {$baris['nomor']}: {$pesan}";
                }

                continue;
            }

            $dataTervalidasi[] = $validator->validated();
        }

        if ($pesanKesalahan !== []) {
            throw ValidationException::withMessages(['file' => $pesanKesalahan]);
        }

        foreach ($dataTervalidasi as $data) {
            Pegawai::create([
                ...$data,
                'nip' => $this->nomorInduk->berikutnya($data['jabatan']),
                'metode_pembayaran' => $data['metode_pembayaran'],
                'periode_mulai' => $data['periode_mulai'] ?? now()->startOfYear()->toDateString(),
                'aktif' => true,
            ]);
        }

        $this->jumlahDiimpor = count($dataTervalidasi);
    }

    public function jumlahDiimpor(): int
    {
        return $this->jumlahDiimpor;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, string|null>
     */
    private function normalisasi(array $row): array
    {
        $hasil = [];
        foreach (['nama', 'jabatan', 'metode_pembayaran', 'nama_bank', 'nomor_rekening', 'periode_mulai', 'periode_selesai'] as $kolom) {
            $nilai = $row[$kolom] ?? null;
            if (in_array($kolom, ['periode_mulai', 'periode_selesai'], true)) {
                $hasil[$kolom] = NormalisasiTanggalExcel::ubah($nilai);
                continue;
            }

            $hasil[$kolom] = is_scalar($nilai) ? trim((string) $nilai) : null;
            if ($hasil[$kolom] === '') {
                $hasil[$kolom] = null;
            }
        }

        if ($hasil['metode_pembayaran'] === null) {
            $hasil['metode_pembayaran'] = $hasil['nama_bank'] !== null || $hasil['nomor_rekening'] !== null
                ? 'Transfer'
                : 'Cash';
        }

        return $hasil;
    }
}
