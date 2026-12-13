<?php

namespace Tests\Feature;

use App\Exports\TemplateImporExcel;
use App\Models\Siswa;
use App\Models\NominalSppJenjang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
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

    public function test_template_impor_menggunakan_format_teks_dan_tanggal_sesuai_kolom(): void
    {
        $template = new TemplateImporExcel([
            'NIS',
            'Nama',
            'Alamat',
            'Jenjang',
            'Periode Mulai',
            'Periode Selesai',
        ]);

        $this->assertSame([
            'A' => \PhpOffice\PhpSpreadsheet\Style\NumberFormat::FORMAT_TEXT,
            'B' => \PhpOffice\PhpSpreadsheet\Style\NumberFormat::FORMAT_TEXT,
            'C' => \PhpOffice\PhpSpreadsheet\Style\NumberFormat::FORMAT_TEXT,
            'D' => \PhpOffice\PhpSpreadsheet\Style\NumberFormat::FORMAT_TEXT,
            'E' => 'yyyy-mm-dd',
            'F' => 'yyyy-mm-dd',
        ], $template->columnFormats());
    }

    public function test_impor_siswa_menerima_tanggal_excel_serial_dan_format_indonesia(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $tanggalMulai = ExcelDate::dateTimeToExcel(new \DateTimeImmutable('2026-01-15'));
        $tanggalSelesai = ExcelDate::dateTimeToExcel(new \DateTimeImmutable('2027-12-31'));

        $this->actingAs($admin)->post(route('siswa.import'), [
            'file' => $this->fileExcel(
                ['NIS', 'Nama', 'Jenjang', 'Kelas', 'Jenis Kelamin', 'Alamat', 'Nama Wali', 'Nomor Telepon', 'Periode Mulai', 'Periode Selesai'],
                [
                    ['20269994', 'Siswa Serial Excel', 'SDLB', '1', null, null, null, null, $tanggalMulai, $tanggalSelesai],
                    ['20269995', 'Siswa Tanggal Lokal', 'SDLB', '2', null, null, null, null, '15/01/2026', '31/12/2027'],
                ],
                'siswa-periode.xlsx'
            ),
        ])->assertRedirect(route('siswa.index'))
            ->assertSessionHas('berhasil', '2 data siswa berhasil diimpor.');

        foreach (['20269994', '20269995'] as $nis) {
            $siswa = Siswa::where('nis', $nis)->firstOrFail();
            $this->assertSame('2026-01-15', $siswa->periode_mulai->toDateString());
            $this->assertSame('2027-12-31', $siswa->periode_selesai->toDateString());
        }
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
