<?php

namespace App\Imports;

use App\Http\Requests\SimpanSiswaRequest;
use App\Models\NominalSppJenjang;
use App\Models\Siswa;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class SiswaImport implements ToCollection, WithHeadingRow
{
    private int $jumlahDiimpor = 0;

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
                'file' => 'File Excel belum berisi data siswa.',
            ]);
        }

        $nisDalamFile = array_values(array_filter(array_column(array_column($barisData, 'data'), 'nis')));
        $nisSudahAda = Siswa::query()->whereIn('nis', $nisDalamFile)->pluck('nis')->all();
        $jumlahNisDalamFile = array_count_values($nisDalamFile);
        $pesanKesalahan = [];
        $dataTervalidasi = [];
        $kelasByJenjang = SimpanSiswaRequest::KELAS_BY_JENJANG;

        foreach ($barisData as $baris) {
            $data = $baris['data'];
            $validator = Validator::make($data, [
                'nis' => ['required', 'string', 'max:30'],
                'nama' => ['required', 'string', 'max:255'],
                'jenjang' => ['required', 'string', Rule::in(array_keys($kelasByJenjang))],
                'kelas' => ['required', 'string', Rule::in($kelasByJenjang[$data['jenjang'] ?? ''] ?? [])],
                'jenis_kelamin' => ['nullable', 'string', 'max:20'],
                'alamat' => ['nullable', 'string', 'max:255'],
                'nama_wali' => ['nullable', 'string', 'max:255'],
                'nomor_telepon' => ['nullable', 'string', 'max:15', 'regex:/^[0-9]+$/'],
                'periode_mulai' => ['nullable', 'date'],
                'periode_selesai' => ['nullable', 'date', 'after_or_equal:periode_mulai'],
            ]);

            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $pesan) {
                    $pesanKesalahan[] = "Baris {$baris['nomor']}: {$pesan}";
                }

                continue;
            }

            if (in_array($data['nis'], $nisSudahAda, true)) {
                $pesanKesalahan[] = "Baris {$baris['nomor']}: NIS {$data['nis']} sudah terdaftar.";

                continue;
            }

            if (($jumlahNisDalamFile[$data['nis']] ?? 0) > 1) {
                $pesanKesalahan[] = "Baris {$baris['nomor']}: NIS {$data['nis']} muncul lebih dari sekali di file.";

                continue;
            }

            $dataTervalidasi[] = $validator->validated();
        }

        if ($pesanKesalahan !== []) {
            throw ValidationException::withMessages(['file' => $pesanKesalahan]);
        }

        $nominalSppPerJenjang = NominalSppJenjang::whereIn('jenjang', array_keys(SimpanSiswaRequest::KELAS_BY_JENJANG))
            ->pluck('nominal_spp', 'jenjang');

        foreach ($dataTervalidasi as $data) {
            Siswa::create([
                ...$data,
                'nominal_spp' => $nominalSppPerJenjang->get($data['jenjang']),
                'periode_mulai' => $data['periode_mulai'] ?? now()->startOfYear()->toDateString(),
                'periode_selesai' => $data['periode_selesai'] ?? now()->addYear()->endOfYear()->toDateString(),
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
        foreach (['nis', 'nama', 'jenjang', 'kelas', 'jenis_kelamin', 'alamat', 'nama_wali', 'nomor_telepon', 'periode_mulai', 'periode_selesai'] as $kolom) {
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

        return $hasil;
    }
}
