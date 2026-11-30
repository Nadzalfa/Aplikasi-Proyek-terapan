<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Akun;
use App\Models\Pegawai;
use App\Models\Siswa;
use App\Models\SumberDana;
use App\Services\PencatatanJurnalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendTahapTigaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_halaman_login_tampil(): void
    {
        $this->get('/login')->assertOk()->assertSee('SIPEBAKTI');
    }

    public function test_akun_seeded_menggunakan_hash_password_bcrypt(): void
    {
        foreach (User::query()->get() as $user) {
            $this->assertSame('bcrypt', password_get_info($user->getAuthPassword())['algoName']);
        }
    }

    public function test_logout_mengarahkan_kembali_ke_login_dan_mengakhiri_sesi(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();

        $this->actingAs($admin)
            ->post('/logout')
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_tombol_keluar_mengirim_form_post(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();

        $this->actingAs($admin)->get('/')
            ->assertOk()
            ->assertSee('<form action="' . route('logout') . '" method="POST">', false)
            ->assertSee('<button type="submit" class="btn btn-secondary">Keluar</button>', false);
    }

    public function test_dashboard_memisahkan_master_data_dan_transaksi(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();

        $this->actingAs($admin)
            ->get('/')
            ->assertOk()
            ->assertSee('Master Data')
            ->assertSee('Transaksi')
            ->assertSee('Siswa Aktif')
            ->assertSee('Buka Pembayaran SPP')
            ->assertSee('Kas Masuk');
    }

    public function test_sidebar_memisahkan_master_data_dan_transaksi(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();

        $response = $this->actingAs($admin)->get('/');
        $response->assertOk()
            ->assertSee('Master Data')
            ->assertSee('Transaksi')
            ->assertSee('Data Guru')
            ->assertDontSee('Data Guru/Pegawai')
            ->assertSee('Daftar Akun (COA)')
            ->assertSee('Kas Masuk');

        $isi = $response->getContent();
        $posisiMaster = strpos($isi, 'nav-heading">Master Data');
        $posisiCoa = strpos($isi, 'Daftar Akun (COA)');
        $posisiTransaksi = strpos($isi, 'nav-heading">Transaksi');
        $posisiKasMasuk = strpos($isi, 'Kas Masuk');

        $this->assertNotFalse($posisiMaster);
        $this->assertNotFalse($posisiCoa);
        $this->assertNotFalse($posisiTransaksi);
        $this->assertNotFalse($posisiKasMasuk);
        $this->assertLessThan($posisiTransaksi, $posisiCoa);
        $this->assertLessThan($posisiKasMasuk, $posisiTransaksi);
    }

    public function test_nip_dibuat_otomatis_berdasarkan_jabatan(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();

        $this->actingAs($admin)->get('/pegawai/create')
            ->assertOk()
            ->assertSee('GR-001')
            ->assertSee('STF-001')
            ->assertSee('KPL-001')
            ->assertSee('x-model="jabatan"', false);

        $this->post('/pegawai', [
            'nip' => 'GR-999',
            'nama' => 'Guru Pertama',
            'jabatan' => 'Guru',
        ])->assertRedirect('/pegawai');

        $guruPertama = Pegawai::where('nama', 'Guru Pertama')->firstOrFail();
        $this->assertSame('GR-001', $guruPertama->nip);

        $this->post('/pegawai', [
            'nama' => 'Guru Kedua',
            'jabatan' => 'Guru',
        ])->assertRedirect('/pegawai');
        $this->assertDatabaseHas('pegawai', ['nama' => 'Guru Kedua', 'nip' => 'GR-002']);

        $this->post('/pegawai', [
            'nama' => 'Staf Baru',
            'jabatan' => 'Staf',
        ])->assertRedirect('/pegawai');
        $this->assertDatabaseHas('pegawai', ['nama' => 'Staf Baru', 'nip' => 'STF-001']);

        $this->post('/pegawai', [
            'nama' => 'Kepala Baru',
            'jabatan' => 'Kepala Sekolah',
        ])->assertRedirect('/pegawai');
        $this->assertDatabaseHas('pegawai', ['nama' => 'Kepala Baru', 'nip' => 'KPL-001']);

        $this->put('/pegawai/' . $guruPertama->id, [
            'nip' => 'GR-777',
            'nama' => 'Guru Pertama Diperbarui',
            'jabatan' => 'Guru',
        ])->assertRedirect('/pegawai');
        $this->assertDatabaseHas('pegawai', [
            'id' => $guruPertama->id,
            'nip' => 'GR-001',
            'nama' => 'Guru Pertama Diperbarui',
        ]);

        $this->put('/pegawai/' . $guruPertama->id, [
            'nip' => 'GR-777',
            'nama' => 'Guru Pertama Diperbarui',
            'jabatan' => 'Staf',
        ])->assertRedirect('/pegawai');
        $this->assertDatabaseHas('pegawai', [
            'id' => $guruPertama->id,
            'nip' => 'STF-002',
            'jabatan' => 'Staf',
        ]);
    }

    public function test_data_siswa_menyediakan_jenjang_pendidikan(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();

        $this->actingAs($admin)
            ->get('/siswa/create')
            ->assertOk()
            ->assertSee('Jenjang Pendidikan')
            ->assertSee('<option value="TK"', false)
            ->assertSee('<option value="SD"', false)
            ->assertSee('<option value="SMP"', false)
            ->assertSee('<option value="SMA"', false)
            ->assertSee('x-for="opsi in daftarKelas"', false)
            ->assertSee("return ['A','B']", false)
            ->assertSee("return ['1','2','3','4','5','6']", false)
            ->assertSee("return ['1','2','3']", false);
    }

    public function test_kelas_siswa_dibatasi_oleh_jenjang_pendidikan(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin);

        $this->post('/siswa', [
            'nis' => 'TK-001',
            'nama' => 'Siswa TK A',
            'jenjang' => 'TK',
            'kelas' => 'A',
        ])->assertRedirect('/siswa');

        $this->from('/siswa/create')->post('/siswa', [
            'nis' => 'TK-002',
            'nama' => 'Siswa TK C',
            'jenjang' => 'TK',
            'kelas' => 'C',
        ])->assertRedirect('/siswa/create')->assertSessionHasErrors('kelas');

        $this->from('/siswa/create')->post('/siswa', [
            'nis' => 'SD-001',
            'nama' => 'Siswa SD Tujuh',
            'jenjang' => 'SD',
            'kelas' => '7',
        ])->assertRedirect('/siswa/create')->assertSessionHasErrors('kelas');

        $this->post('/siswa', [
            'nis' => 'SMP-003',
            'nama' => 'Siswa SMP Tiga',
            'jenjang' => 'SMP',
            'kelas' => '3',
        ])->assertRedirect('/siswa');
    }

    public function test_nama_bank_harus_dipilih_dari_daftar_dan_bank_lama_tetap_dapat_diedit(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();

        $this->actingAs($admin)->get('/pegawai/create')
            ->assertOk()
            ->assertSee('<select name="nama_bank">', false)
            ->assertSee('value="BCA"', false)
            ->assertSee('value="BRI"', false)
            ->assertSee('value="Bank Mandiri"', false);

        $this->post('/pegawai', [
            'nama' => 'Guru dengan BCA',
            'jabatan' => 'Guru',
            'nama_bank' => 'BCA',
        ])->assertRedirect('/pegawai');
        $this->assertDatabaseHas('pegawai', ['nama' => 'Guru dengan BCA', 'nama_bank' => 'BCA']);

        $this->from('/pegawai/create')->post('/pegawai', [
            'nama' => 'Guru dengan Bank Bebas',
            'jabatan' => 'Guru',
            'nama_bank' => 'Bank Bebas',
        ])->assertRedirect('/pegawai/create')->assertSessionHasErrors('nama_bank');
        $this->assertDatabaseMissing('pegawai', ['nama' => 'Guru dengan Bank Bebas']);
        $this->get('/pegawai/create')->assertOk();

        $pegawaiLama = Pegawai::create([
            'nip' => 'LEGACY-001',
            'nama' => 'Pegawai dengan Bank Lama',
            'jabatan' => 'Guru',
            'nama_bank' => 'Bank Lama',
            'aktif' => true,
        ]);
        $this->get('/pegawai/' . $pegawaiLama->id . '/edit')
            ->assertOk()
            ->assertSee('<option value="Bank Lama" selected>Bank Lama</option>', false);

        $this->put('/pegawai/' . $pegawaiLama->id, [
            'nama' => 'Pegawai dengan Bank Lama',
            'jabatan' => 'Guru',
            'nama_bank' => 'Bank Lama',
        ])->assertRedirect('/pegawai');
    }

    public function test_admin_dapat_membuka_halaman_modul_utama(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();

        foreach ([
            '/',
            '/siswa',
            '/pegawai',
            '/komponen-gaji',
            '/sumber-dana',
            '/kas-masuk',
            '/pembayaran-spp',
            '/penggajian',
            '/pembayaran-penggajian',
            '/kas-keluar',
            '/akun',
            '/jurnal',
            '/buku-besar',
            '/laporan-keuangan',
            '/log-aktivitas',
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }

        $this->actingAs($admin)->get('/jurnal/buat/manual')
            ->assertOk()
            ->assertSee('<optgroup label="Pendapatan">', false)
            ->assertSee('Beban Penggajian');
    }

    public function test_jurnal_umum_menampilkan_baris_debit_kredit_dan_total(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $akunKas = Akun::where('kode', '1001')->firstOrFail();
        $akunEkuitas = Akun::where('kode', '3001')->firstOrFail();

        $jurnal = app(PencatatanJurnalService::class)->buat(
            now()->toDateString(),
            'Pencatatan kas awal',
            'Manual',
            987654,
            [
                ['akun_id' => $akunKas->id, 'debit' => 125000, 'kredit' => 0],
                ['akun_id' => $akunEkuitas->id, 'debit' => 0, 'kredit' => 125000],
            ],
            $admin->id
        );

        $this->actingAs($admin)->get('/jurnal')
            ->assertOk()
            ->assertSee('<th>Tanggal</th><th>Keterangan</th><th>Ref</th><th>Debet</th><th>Kredit</th>', false)
            ->assertSee('Kredit')
            ->assertSee('Kas')
            ->assertSee('Ekuitas Awal')
            ->assertSee('1001')
            ->assertSee('3001')
            ->assertSee('Total Jurnal')
            ->assertSee('Rp 125.000')
            ->assertDontSee('Rp 0');

        $this->get('/jurnal/' . $jurnal->id)
            ->assertOk()
            ->assertSee('<th>Tanggal</th><th>Keterangan</th><th>Ref</th><th>Debet</th><th>Kredit</th>', false)
            ->assertSee('1001')
            ->assertSee('3001')
            ->assertSee('>-</td>', false)
            ->assertDontSee('Rp 0');

        $this->get('/buku-besar?akun_id=' . $akunKas->id)
            ->assertOk()
            ->assertSee('>-</td>', false)
            ->assertDontSee('Rp 0');

        $this->get('/laporan-keuangan')
            ->assertOk()
            ->assertSee('>-</td>', false)
            ->assertDontSee('Rp 0');
    }

    public function test_pimpinan_dapat_membuka_persetujuan_dan_dilarang_modul_admin(): void
    {
        $pimpinan = User::where('email', 'kepala@slbminibakti.sch.id')->firstOrFail();

        $dashboard = $this->actingAs($pimpinan)->get('/');
        $dashboard->assertOk()
            ->assertSee('Ringkasan Keuangan')
            ->assertSee('Master Data')
            ->assertSee('Transaksi')
            ->assertSee('Siswa Aktif')
            ->assertSee('Data Siswa')
            ->assertSee('Data Guru')
            ->assertSee('Sumber Dana')
            ->assertSee('Riwayat Pembayaran SPP')
            ->assertSee('Kas Masuk')
            ->assertSee('Kas Keluar')
            ->assertSee('Arus Kas')
            ->assertSee('Penggajian Terbaru')
            ->assertSee('Guru/Pegawai Aktif')
            ->assertDontSee('Komponen Gaji Aktif')
            ->assertDontSee('Sumber Dana Aktif')
            ->assertDontSee('Kelola Data Siswa')
            ->assertDontSee('Kelola Data Pegawai');

        $this->get('/persetujuan-penggajian')->assertOk();
        $this->get('/persetujuan-penggajian')
            ->assertSee('Penolakan tetap dilakukan per pegawai')
            ->assertDontSee('Tolak yang Dipilih');
        $this->get('/kas-masuk')->assertOk()->assertDontSee('Tambah Transaksi');
        $this->get('/pembayaran-spp')
            ->assertOk()
            ->assertSee('Riwayat Pembayaran SPP')
            ->assertDontSee('Catat Pembayaran SPP');
        $this->get('/pembayaran-spp/create')->assertForbidden();
        $this->post('/pembayaran-spp')->assertForbidden();
        $this->get('/kas-masuk/create')->assertForbidden();
        $this->post('/kas-masuk')->assertForbidden();
        $this->get('/laporan-keuangan')->assertOk();
        $this->get('/laporan-keuangan/pdf')->assertOk();
        $this->get('/laporan-keuangan/excel')->assertOk();
        $this->get('/siswa')
            ->assertOk()
            ->assertSee('Data Siswa')
            ->assertDontSee('Nominal SPP')
            ->assertDontSee('Tambah Siswa')
            ->assertDontSee('Edit');
        $this->get('/pegawai')
            ->assertOk()
            ->assertSee('Data Pegawai')
            ->assertDontSee('Tambah Pegawai')
            ->assertDontSee('Edit');
        $siswa = Siswa::firstOrFail();
        $pegawai = Pegawai::firstOrFail();
        $this->get('/siswa/' . $siswa->id)->assertOk();
        $this->get('/pegawai/' . $pegawai->id)->assertOk();
        $sumberDana = SumberDana::firstOrFail();
        $this->get('/sumber-dana')
            ->assertOk()
            ->assertSee('Sumber Dana')
            ->assertDontSee('Tambah Sumber Dana')
            ->assertDontSee('Edit')
            ->assertDontSee('Nonaktifkan');
        $this->get('/sumber-dana/' . $sumberDana->id)->assertOk();
        $this->get('/sumber-dana/create')->assertForbidden();
        $this->get('/sumber-dana/' . $sumberDana->id . '/edit')->assertForbidden();
        $this->post('/sumber-dana')->assertForbidden();
        $this->put('/sumber-dana/' . $sumberDana->id)->assertForbidden();
        $this->delete('/sumber-dana/' . $sumberDana->id)->assertForbidden();
        $this->get('/siswa/' . $siswa->id)
            ->assertOk()
            ->assertDontSee('Nominal SPP');
        $this->get('/siswa/create')->assertForbidden();
        $this->post('/siswa')->assertForbidden();
        $this->put('/siswa/' . $siswa->id)->assertForbidden();
        $this->delete('/siswa/' . $siswa->id)->assertForbidden();
        $this->get('/pegawai/create')->assertForbidden();
        $this->get('/pegawai/' . $pegawai->id . '/edit')->assertForbidden();
        $this->post('/pegawai')->assertForbidden();
        $this->put('/pegawai/' . $pegawai->id)->assertForbidden();
        $this->delete('/pegawai/' . $pegawai->id)->assertForbidden();
        $this->get('/penggajian')->assertForbidden();
        $this->get('/kas-keluar')->assertOk();
        $this->get('/pembayaran-penggajian')->assertForbidden();
        $this->get('/jurnal')->assertOk()->assertDontSee('Tambah Jurnal Manual');
        $this->get('/jurnal/buat/manual')->assertForbidden();
        $this->post('/jurnal/buat/manual')->assertForbidden();
        $this->get('/buku-besar')->assertOk();
        $this->get('/log-aktivitas')->assertForbidden();
    }

    public function test_bendahara_dan_pimpinan_menggunakan_tampilan_laporan_yang_sama(): void
    {
        $roles = [
            User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail(),
            User::where('email', 'kepala@slbminibakti.sch.id')->firstOrFail(),
        ];
        $halaman = [
            '/kas-masuk' => 'kas-masuk.index',
            '/kas-keluar' => 'kas-keluar.index',
            '/jurnal' => 'jurnal.index',
            '/buku-besar' => 'buku-besar.index',
            '/laporan-keuangan' => 'laporan.index',
            '/sumber-dana' => 'sumber-dana.index',
            '/pembayaran-spp' => 'pembayaran-spp.index',
        ];

        foreach ($roles as $pengguna) {
            foreach ($halaman as $url => $view) {
                $this->actingAs($pengguna)->get($url)
                    ->assertOk()
                    ->assertViewIs($view);
            }
        }
    }

    public function test_bendahara_tidak_mendapatkan_menu_persetujuan_penggajian(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();

        $this->actingAs($admin)->get('/')
            ->assertOk()
            ->assertSee('Pembayaran Gaji')
            ->assertDontSee('Persetujuan Penggajian');

        $this->get('/persetujuan-penggajian')->assertForbidden();
    }
}
