<?php

namespace Tests\Feature;

use App\Models\Siswa;
use App\Models\NominalSppJenjang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class ImporDataMasterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_admin_dapat_mengimpor_siswa_dan_guru_dengan_template_excel(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        NominalSppJenjang::create(['jenjang' => 'SDLB', 'nominal_spp' => 350000]);

        $this->actingAs($admin)->get(route('siswa.index'))
            ->assertOk()
            ->assertSee('Impor Data Siswa')
            ->assertSee(route('siswa.template'));

        $this->actingAs($admin)->post(route('siswa.import'), [
            'file' => $this->fileExcel(
                ['NIS', 'Nama', 'Jenjang', 'Kelas', 'Jenis Kelamin', 'Alamat', 'Nama Wali', 'Nomor Telepon'],
                [['20269991', 'Siswa Impor', 'SDLB', '2', 'Perempuan', 'Alamat Siswa', 'Wali Siswa', '08123456789']],
                'siswa.xlsx'
            ),
        ])->assertRedirect(route('siswa.index'))->assertSessionHas('berhasil', '1 data siswa berhasil diimpor.');

        $this->assertDatabaseHas('siswa', [
            'nis' => '20269991',
            'nama' => 'Siswa Impor',
            'jenjang' => 'SDLB',
            'kelas' => '2',
            'nominal_spp' => 350000,
            'aktif' => true,
        ]);

        $this->actingAs($admin)->post(route('pegawai.import'), [
            'file' => $this->fileExcel(
                ['Nama', 'Jabatan', 'Nama Bank', 'Nomor Rekening'],
                [['Guru Impor', 'Guru', 'BRI', '123456789']],
                'guru.xlsx'
            ),
        ])->assertRedirect(route('pegawai.index'))->assertSessionHas('berhasil', '1 data guru/pegawai berhasil diimpor.');

        $this->assertDatabaseHas('pegawai', [
            'nip' => 'GR-001',
            'nama' => 'Guru Impor',
            'jabatan' => 'Guru',
            'metode_pembayaran' => 'Transfer',
            'nama_bank' => 'BRI',
            'nomor_rekening' => '123456789',
            'aktif' => true,
        ]);
    }

    public function test_impor_siswa_membatalkan_semua_baris_jika_ada_nis_duplikat(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        Siswa::create([
            'nis' => '20269992',
            'nama' => 'Siswa Sudah Ada',
            'jenjang' => 'SDLB',
            'kelas' => '1',
            'aktif' => true,
        ]);

        $this->actingAs($admin)->from(route('siswa.index'))->post(route('siswa.import'), [
            'file' => $this->fileExcel(
                ['NIS', 'Nama', 'Jenjang', 'Kelas'],
                [
                    ['20269993', 'Siswa Baru', 'SDLB', '2'],
                    ['20269992', 'NIS Duplikat', 'SDLB', '3'],
                ],
                'siswa-duplikat.xlsx'
            ),
        ])->assertRedirect(route('siswa.index'))->assertSessionHasErrors('file');

        $this->assertDatabaseMissing('siswa', ['nis' => '20269993']);
        $this->assertDatabaseHas('siswa', ['nis' => '20269992', 'nama' => 'Siswa Sudah Ada']);
    }

    public function test_pimpinan_tidak_dapat_mengimpor_data_master(): void
    {
        $pimpinan = User::where('email', 'kepala@slbminibakti.sch.id')->firstOrFail();

        $this->actingAs($pimpinan)->get(route('siswa.template'))->assertForbidden();
        $this->actingAs($pimpinan)->post(route('pegawai.import'), [])->assertForbidden();
    }

    /**
     * @param  array<int, string>  $headings
     * @param  array<int, array<int, string>>  $rows
     */
    private function fileExcel(array $headings, array $rows, string $filename): UploadedFile
    {
        $export = new class($headings, $rows) implements FromArray, WithHeadings
        {
            public function __construct(private array $headers, private array $rows) {}

            public function array(): array
            {
                return $this->rows;
            }

            public function headings(): array
            {
                return $this->headers;
            }
        };

        return UploadedFile::fake()->createWithContent($filename, Excel::raw($export, \Maatwebsite\Excel\Excel::XLSX));
    }
}
