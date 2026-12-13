<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Akun;
use App\Models\Pegawai;
use App\Models\Siswa;
use App\Models\SumberDana;
use App\Services\PencatatanJurnalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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
        $this->get('/login')
            ->assertOk()
            ->assertSee('SIPEBAKTI')
            ->assertSee('images/sipebakti-logo.jpg')
            ->assertSee('id="login-password" type="password"', false)
            ->assertSee('id="toggle-password"', false)
            ->assertSee('aria-label="Tampilkan kata sandi"', false)
            ->assertSee('id="password-eye-slash"', false)
            ->assertSee('<svg id="password-eye"', false)
            ->assertDontSee('password-eye-off', false);
    }

    public function test_sidebar_dashboard_menampilkan_logo_sipebakti(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('images/sipebakti-mark.jpg')
            ->assertSee('class="brand-logo"', false);
    }

    public function test_login_password_plaintext_tidak_memicu_error_500(): void
    {
        DB::table('users')->where('email', 'bendahara@slbminibakti.sch.id')->update([
            'password' => 'admin123',
        ]);

        $this->post('/login', [
            'email' => 'bendahara@slbminibakti.sch.id',
            'password' => 'admin123',
        ])
            ->assertSessionHasErrors('email');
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
            ->assertSee('Kas Masuk');
    }

    public function test_sidebar_memisahkan_master_data_penerimaan_pengeluaran_dan_laporan(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();

        $response = $this->actingAs($admin)->get('/');
        $response->assertOk()
            ->assertSee('Master Data')
            ->assertSee('Penerimaan')
            ->assertSee('Pengeluaran')
            ->assertSee('Laporan')
            ->assertSee('Biaya Penggajian')
            ->assertDontSee('Pembelian Perlengkapan')
            ->assertDontSee('Biaya Operasional')
            ->assertDontSee('Biaya Renovasi')
            ->assertDontSee('Biaya Pemeliharaan Aset')
            ->assertSee('Data Guru')
            ->assertDontSee('Data Guru/Pegawai')
            ->assertSee('Daftar Akun (COA)')
            ->assertSee('Kas Masuk')
            ->assertSee('Biaya Penggajian')
            ->assertSee('Jurnal Umum')
            ->assertDontSee('Log Aktivitas');

        $isi = $response->getContent();
        $posisiMaster = strpos($isi, 'nav-heading">Master Data');
        $posisiCoa = strpos($isi, 'Daftar Akun (COA)');
        $posisiPenerimaan = strpos($isi, 'nav-heading">Penerimaan');
        $posisiPengeluaran = strpos($isi, 'nav-heading">Pengeluaran');
        $posisiLaporan = strpos($isi, 'nav-heading">Laporan');
        $posisiKasMasuk = strpos($isi, 'Kas Masuk');

        $this->assertNotFalse($posisiMaster);
        $this->assertNotFalse($posisiCoa);
        $this->assertNotFalse($posisiPenerimaan);
        $this->assertNotFalse($posisiPengeluaran);
        $this->assertNotFalse($posisiLaporan);
        $this->assertNotFalse($posisiKasMasuk);
        $this->assertLessThan($posisiPenerimaan, $posisiCoa);
        $this->assertLessThan($posisiPengeluaran, $posisiKasMasuk);
        $this->assertLessThan($posisiLaporan, $posisiPengeluaran);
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

    public function test_dropdown_jabatan_mendukung_kategori_guru_pegawai_tambahan(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $kategori = [
            'Guru SDLB' => 'GSD',
            'Guru SMPLB' => 'GSMP',
            'Guru SMALB' => 'GSMA',
            'Bendahara' => 'BDH',
            'Guru Shadow' => 'GSH',
        ];

        $halamanTambah = $this->actingAs($admin)->get(route('pegawai.create'))->assertOk();
        foreach (array_keys($kategori) as $jabatan) {
            $halamanTambah->assertSee('value="' . $jabatan . '"', false);
        }

        foreach ($kategori as $jabatan => $prefix) {
            $nama = 'Pegawai ' . $jabatan;
            $this->post(route('pegawai.store'), [
                'nama' => $nama,
                'jabatan' => $jabatan,
            ])->assertRedirect(route('pegawai.index'))
                ->assertSessionHasNoErrors();

            $pegawai = Pegawai::where('nama', $nama)->firstOrFail();
            $this->assertSame($prefix . '-001', $pegawai->nip);

            $halamanEdit = $this->get(route('pegawai.edit', $pegawai))->assertOk();
            foreach (array_keys($kategori) as $opsiJabatan) {
                $halamanEdit->assertSee('value="' . $opsiJabatan . '"', false);
            }
        }
    }

    public function test_nomor_telepon_siswa_dibatasi_maksimal_15_angka(): void
    {
        $payload = [
            'nis' => 'TEST-001',
            'nama' => 'Siswa Uji',
            'jenjang' => 'SMALB',
            'kelas' => '1',
        ];

        $request15Digit = new \App\Http\Requests\SimpanSiswaRequest();
        $request15Digit->merge($payload + ['nomor_telepon' => str_repeat('1', 15)]);
        $validator15Digit = \Illuminate\Support\Facades\Validator::make(
            $request15Digit->all(),
            $request15Digit->rules()
        );
        $this->assertTrue($validator15Digit->passes());

        $request16Digit = new \App\Http\Requests\SimpanSiswaRequest();
        $request16Digit->merge($payload + ['nomor_telepon' => str_repeat('1', 16)]);
        $validator16Digit = \Illuminate\Support\Facades\Validator::make(
            $request16Digit->all(),
            $request16Digit->rules()
        );
        $this->assertFalse($validator16Digit->passes());
        $this->assertArrayHasKey('nomor_telepon', $validator16Digit->errors()->toArray());

        $requestWithLetters = new \App\Http\Requests\SimpanSiswaRequest();
        $requestWithLetters->merge($payload + ['nomor_telepon' => '0812ABC345']);
        $validatorWithLetters = \Illuminate\Support\Facades\Validator::make(
            $requestWithLetters->all(),
            $requestWithLetters->rules()
        );
        $this->assertFalse($validatorWithLetters->passes());
        $this->assertArrayHasKey('nomor_telepon', $validatorWithLetters->errors()->toArray());

        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin)->get('/siswa/create')
            ->assertOk()
            ->assertSee('type="tel" name="nomor_telepon" maxlength="15" pattern="[0-9]*" inputmode="numeric"', false)
            ->assertSee('oninput="this.value = this.value.replace(/[^0-9]/g, \'\').slice(0, 15)"', false);
    }

    public function test_jenjang_siswa_mengatur_pilihan_kelas_dan_mencegah_kombinasi_tidak_valid(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin)->get('/siswa/create')
            ->assertOk()
            ->assertSee('name="jenjang"', false)
            ->assertSee('value="SDLB">SDLB', false)
            ->assertSee('value="SMPLB">SMPLB', false)
            ->assertSee('value="SMALB">SMALB', false)
            ->assertSee("'SDLB': ['1', '2', '3', '4', '5', '6']", false)
            ->assertSee("'SMPLB': ['1', '2', '3']", false)
            ->assertSee("'SMALB': ['1', '2', '3']", false);

        $this->from('/siswa/create')->post('/siswa', [
            'nis' => '2026998',
            'nama' => 'Siswa Uji Kelas',
            'jenjang' => 'SDLB',
            'kelas' => '7',
        ])->assertRedirect('/siswa/create')->assertSessionHasErrors('kelas');
        $this->assertDatabaseMissing('siswa', ['nis' => '2026998']);
    }

    public function test_metode_pembayaran_guru_mengatur_bank_dan_rekening(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();

        $this->actingAs($admin)->get('/pegawai/create')
            ->assertOk()
            ->assertSee('<select name="metode_pembayaran"', false)
            ->assertSee('value="Cash"', false)
            ->assertSee('value="Transfer"', false)
            ->assertSee('<select name="nama_bank" required>', false)
            ->assertSee('value="BCA"', false)
            ->assertSee('value="BRI"', false)
            ->assertSee('value="Bank Mandiri"', false);

        $this->post('/pegawai', [
            'nama' => 'Guru dengan BCA',
            'jabatan' => 'Guru',
            'metode_pembayaran' => 'Transfer',
            'nama_bank' => 'BCA',
            'nomor_rekening' => '123456789',
        ])->assertRedirect('/pegawai')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pegawai', [
            'nama' => 'Guru dengan BCA',
            'metode_pembayaran' => 'Transfer',
            'nama_bank' => 'BCA',
            'nomor_rekening' => '123456789',
        ]);

        $this->from('/pegawai/create')->post('/pegawai', [
            'nama' => 'Guru Transfer Belum Lengkap',
            'jabatan' => 'Guru',
            'metode_pembayaran' => 'Transfer',
        ])->assertRedirect('/pegawai/create')
            ->assertSessionHasErrors(['nama_bank', 'nomor_rekening']);

        $this->from('/pegawai/create')->post('/pegawai', [
            'nama' => 'Guru dengan Bank Bebas',
            'jabatan' => 'Guru',
            'metode_pembayaran' => 'Transfer',
            'nama_bank' => 'Bank Bebas',
            'nomor_rekening' => '987654321',
        ])->assertRedirect('/pegawai/create')->assertSessionHasErrors('nama_bank');
        $this->assertDatabaseMissing('pegawai', ['nama' => 'Guru dengan Bank Bebas']);

        $this->post('/pegawai', [
            'nama' => 'Guru Cash',
            'jabatan' => 'Guru',
            'metode_pembayaran' => 'Cash',
            'nama_bank' => 'BCA',
            'nomor_rekening' => '111222333',
        ])->assertRedirect('/pegawai')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pegawai', [
            'nama' => 'Guru Cash',
            'metode_pembayaran' => 'Cash',
            'nama_bank' => null,
            'nomor_rekening' => null,
        ]);

        $this->get('/pegawai/create')->assertOk();

        $pegawaiLama = Pegawai::create([
            'nip' => 'LEGACY-001',
            'nama' => 'Pegawai dengan Bank Lama',
            'jabatan' => 'Guru',
            'metode_pembayaran' => 'Transfer',
            'nama_bank' => 'Bank Lama',
            'nomor_rekening' => '12345000',
            'aktif' => true,
        ]);
        $this->get('/pegawai/' . $pegawaiLama->id . '/edit')
            ->assertOk()
            ->assertSee('<option value="Bank Lama" selected>Bank Lama</option>', false);

        $this->put('/pegawai/' . $pegawaiLama->id, [
            'nama' => 'Pegawai dengan Bank Lama',
            'jabatan' => 'Guru',
            'metode_pembayaran' => 'Transfer',
            'nama_bank' => 'Bank Lama',
            'nomor_rekening' => '12345000',
        ])->assertRedirect('/pegawai')->assertSessionHasNoErrors();

        $this->put('/pegawai/' . $pegawaiLama->id, [
            'nama' => 'Pegawai dengan Bank Lama',
            'jabatan' => 'Guru',
            'metode_pembayaran' => 'Cash',
        ])->assertRedirect('/pegawai')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pegawai', [
            'id' => $pegawaiLama->id,
            'metode_pembayaran' => 'Cash',
            'nama_bank' => null,
            'nomor_rekening' => null,
        ]);
    }

    public function test_admin_dapat_membuka_halaman_modul_utama(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();

        foreach ([
            '/',
            '/siswa',
            '/pegawai',
            '/sumber-dana',
            '/data-spp',
            '/kas-masuk',
            '/penggajian',
            '/pembayaran-penggajian',
            '/kas-keluar',
            '/akun',
            '/jurnal',
            '/buku-besar',
            '/laporan-keuangan',
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }

        $this->actingAs($admin)->get('/komponen-gaji')
            ->assertRedirect(route('penggajian.index'));
        $this->actingAs($admin)->get('/data-spp')
            ->assertSee('Bayar')
            ->assertSee(route('kas-masuk.create', ['jenis_sumber' => 'SPP', 'siswa_id' => Siswa::firstOrFail()->id]), false);

        $this->actingAs($admin)->get('/jurnal/buat/manual')
            ->assertOk()
            ->assertSee('<optgroup label="Pendapatan">', false)
            ->assertSee('Beban Penggajian');

        $this->actingAs($admin)->get('/log-aktivitas')->assertNotFound();
    }

    public function test_kas_keluar_hanya_menyediakan_riwayat_pembayaran_penggajian(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('kas-keluar.index'))
            ->assertOk()
            ->assertSee('Riwayat Kas Keluar')
            ->assertDontSee('Tambah Pengeluaran');

        $this->get('/kas-keluar/create')->assertNotFound();
        $this->post('/kas-keluar')->assertMethodNotAllowed();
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
            ->assertSee('Unduh PDF')
            ->assertSee(route('jurnal.pdf'), false)
            ->assertDontSee('Tambah Jurnal Manual')
            ->assertSee('<th>Tgl</th>', false)
            ->assertSee('<th>Perkiraan</th>', false)
            ->assertSee('<th>Ref.</th>', false)
            ->assertSee('<th>Debet</th>', false)
            ->assertSee('<th>Kredit</th>', false)
            ->assertSee('SIPEBAKTI')
            ->assertSee('Semua Periode')
            ->assertSee('Halaman: 1')
            ->assertSee('Kredit')
            ->assertSee('Kas')
            ->assertSee('Ekuitas Awal')
            ->assertSee('1001')
            ->assertSee('3001')
            ->assertSee('Jumlah')
            ->assertSee('125.000');

        $this->get(route('jurnal.pdf', [
            'dari' => now()->toDateString(),
            'sampai' => now()->toDateString(),
        ]))->assertOk()->assertHeader('content-type', 'application/pdf');

        $this->get('/jurnal/' . $jurnal->id)
            ->assertOk()
            ->assertSee('<th>Tanggal</th><th>Keterangan</th><th>Ref</th><th>Debet</th><th>Kredit</th>', false)
            ->assertSee('1001')
            ->assertSee('3001');

        $this->get(route('buku-besar.index', ['akun_id' => $akunKas->id]))
            ->assertOk()
            ->assertSee('SLB MINI BAKTI')
            ->assertSee('BUKU BESAR')
            ->assertSee('SEMUA PERIODE')
            ->assertSee('No Akun:')
            ->assertSee('Nama Akun:')
            ->assertSee('<th rowspan="2">Tanggal</th>', false)
            ->assertSee('<th colspan="2">Saldo</th>', false)
            ->assertSee('Ekuitas Awal')
            ->assertSee($jurnal->nomor_jurnal)
            ->assertSee('125.000');
    }

    public function test_pimpinan_dapat_membuka_persetujuan_dan_dilarang_modul_admin(): void
    {
        $pimpinan = User::where('email', 'kepala@slbminibakti.sch.id')->firstOrFail();

        $dashboard = $this->actingAs($pimpinan)->get('/');
        $dashboard->assertOk()
            ->assertSee('Ringkasan Keuangan')
            ->assertSee('Master Data')
            ->assertSee('Transaksi')
            ->assertSee('Penerimaan')
            ->assertSee('Pengeluaran')
            ->assertSee('Laporan')
            ->assertDontSee(route('pembayaran-penggajian.index'), false)
            ->assertDontSee('Pembelian Perlengkapan')
            ->assertDontSee('Biaya Operasional')
            ->assertDontSee('Biaya Renovasi')
            ->assertDontSee('Biaya Pemeliharaan Aset')
            ->assertSee('Siswa Aktif')
            ->assertSee('Data Siswa')
            ->assertSee('Pembayaran SPP')
            ->assertDontSee('Riwayat Pembayaran SPP')
            ->assertDontSee('Data SPP')
            ->assertSee('Data Guru')
            ->assertSee('Sumber Dana')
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
        $this->get('/data-spp')->assertOk()
            ->assertSee('Pembayaran SPP')
            ->assertDontSee('Tambah Pembayaran');
        $this->get('/kas-masuk')->assertOk()->assertDontSee('Tambah Transaksi');
        $this->get('/kas-masuk/create')->assertForbidden();
        $this->post('/kas-masuk')->assertForbidden();
        $this->get('/kas-keluar/create')->assertNotFound();
        $this->post('/kas-keluar')->assertMethodNotAllowed();
        $this->get(route('kas-keluar.index', ['jenis_pengeluaran' => 'Biaya Penggajian']))
            ->assertOk()
            ->assertSee('Riwayat Kas Keluar')
            ->assertDontSee('Tambah Pengeluaran');
        $this->get('/laporan-keuangan')->assertOk()
            ->assertSee('SLB MINI BAKTI')
            ->assertSee('LAPORAN KEUANGAN')
            ->assertSee('ASET')
            ->assertSee('LIABILITAS')
            ->assertSee('ASET NETO')
            ->assertSee('PENDAPATAN')
            ->assertSee('BEBAN')
            ->assertSee('Jumlah Mutasi Periode');
        $this->get('/laporan-keuangan/pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get('/laporan-keuangan/excel')->assertOk();
        $this->get('/siswa')
            ->assertOk()
            ->assertSee('Data Siswa')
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
        $this->get('/data-spp')
            ->assertOk()
            ->assertViewIs('siswa.spp')
            ->assertSee('Pembayaran SPP')
            ->assertSee('Nama Siswa')
            ->assertSee('Riwayat Pembayaran SPP per Siswa')
            ->assertSee('Ahmad Rizki')
            ->assertDontSee('Edit')
            ->assertDontSee('Tambah Pembayaran');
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
        $this->get('/log-aktivitas')->assertNotFound();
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
            '/data-spp' => 'siswa.spp',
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
            ->assertSee('Biaya Penggajian')
            ->assertDontSee('Persetujuan Penggajian');

        $this->get('/persetujuan-penggajian')->assertForbidden();
    }
}
