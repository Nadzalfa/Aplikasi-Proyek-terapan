<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\DetailPenggajian;
use App\Models\JurnalUmum;
use App\Models\KasKeluar;
use App\Models\KasMasuk;
use App\Models\KomponenGaji;
use App\Models\NominalSppJenjang;
use App\Models\SumberDana;
use App\Models\Pegawai;
use App\Models\PeriodePenggajian;
use App\Models\Siswa;
use App\Models\SlipGaji;
use App\Models\User;
use App\Services\KasMasukService;
use App\Services\PembayaranPenggajianService;
use App\Services\PenggajianService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BisnisTahapDuaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_kas_masuk_membentuk_jurnal_seimbang(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $siswa = Siswa::firstOrFail();
        $this->actingAs($admin);

        $kasMasuk = app(KasMasukService::class)->simpan([
            'jenis_sumber' => 'SPP',
            'siswa_id' => $siswa->id,
            'periode_spp' => '2026-11-01',
            'tanggal' => '2026-11-29',
            'nominal' => 1,
            'keterangan' => 'Pembayaran SPP November',
        ]);

        $this->assertStringStartsWith('KM-', $kasMasuk->nomor_transaksi);
        $this->assertSame(29, strlen($kasMasuk->nomor_transaksi));
        $this->assertDatabaseHas('kas_masuk', ['id' => $kasMasuk->id, 'nominal' => 625000]);
        $this->assertSame('2026-11-01', $kasMasuk->periode_spp->toDateString());
        $jurnal = JurnalUmum::where('referensi_tipe', KasMasuk::class)->where('referensi_id', $kasMasuk->id)->firstOrFail();
        $this->assertEquals((float) $jurnal->detail->sum('debit'), (float) $jurnal->detail->sum('kredit'));
        $akunKas = Akun::where('kode', '1001')->firstOrFail();
        $akunPendapatanSpp = Akun::where('kode', '4001')->firstOrFail();
        $this->assertSame(625000.0, (float) $jurnal->detail->firstWhere('akun_id', $akunKas->id)->debit);
        $this->assertSame(625000.0, (float) $jurnal->detail->firstWhere('akun_id', $akunPendapatanSpp->id)->kredit);

        $kasMasukBerikutnya = app(KasMasukService::class)->simpan([
            'jenis_sumber' => 'Dana BOS',
            'sumber_dana_id' => SumberDana::where('jenis', 'Dana BOS')->firstOrFail()->id,
            'tanggal' => '2026-11-30',
            'nominal' => 100000,
            'keterangan' => 'Penerimaan dana kedua',
        ]);
        $this->assertStringStartsWith('KM-', $kasMasukBerikutnya->nomor_transaksi);
        $this->assertSame(29, strlen($kasMasukBerikutnya->nomor_transaksi));
        $this->assertNotSame($kasMasuk->nomor_transaksi, $kasMasukBerikutnya->nomor_transaksi);
    }

    public function test_periode_spp_wajib_disediakan_oleh_layanan(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Periode SPP wajib diisi.');

        app(KasMasukService::class)->simpan(['jenis_sumber' => 'SPP']);
    }

    public function test_kas_masuk_dan_keluar_dapat_difilter_berdasarkan_tanggal_bulan_dan_tahun(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin);

        foreach ([
            ['FILTER-KM-NOV-2026', '2026-11-25'],
            ['FILTER-KM-DEC-2026', '2026-12-25'],
            ['FILTER-KM-NOV-2025', '2025-11-25'],
        ] as [$nomor, $tanggal]) {
            KasMasuk::create([
                'nomor_transaksi' => $nomor,
                'jenis_sumber' => 'Dana BOS',
                'nama_sumber' => 'Dana BOS',
                'tanggal' => $tanggal,
                'nominal' => 100000,
                'keterangan' => 'Transaksi filter kas masuk',
                'dibuat_oleh' => $admin->id,
            ]);
        }

        foreach ([
            ['FILTER-KK-NOV-2026', '11', '2026', '2026-11-25'],
            ['FILTER-KK-DEC-2026', '12', '2026', '2026-12-25'],
            ['FILTER-KK-NOV-2025', '11', '2025', '2025-11-25'],
        ] as [$nomor, $bulan, $tahun, $tanggal]) {
            $periode = PeriodePenggajian::create([
                'bulan' => $bulan,
                'tahun' => $tahun,
                'status' => 'Draft',
                'total_gaji' => 50000,
                'dibuat_oleh' => $admin->id,
            ]);
            KasKeluar::create([
                'nomor_transaksi' => $nomor,
                'periode_penggajian_id' => $periode->id,
                'jenis_pengeluaran' => 'Biaya Renovasi',
                'tanggal' => $tanggal,
                'nominal' => 50000,
                'keterangan' => 'Transaksi filter kas keluar',
                'dibuat_oleh' => $admin->id,
            ]);
        }

        $this->get('/kas-masuk?dari=2026-11-25&sampai=2026-11-25')
            ->assertOk()
            ->assertSee('FILTER-KM-NOV-2026')
            ->assertDontSee('FILTER-KM-DEC-2026')
            ->assertDontSee('FILTER-KM-NOV-2025');
        $this->get('/kas-masuk?dari=2026-12-25&sampai=2026-12-25')
            ->assertOk()
            ->assertSee('FILTER-KM-DEC-2026')
            ->assertDontSee('FILTER-KM-NOV-2026');

        $this->get('/kas-keluar?dari=2026-11-25&sampai=2026-11-25')
            ->assertOk()
            ->assertSee('FILTER-KK-NOV-2026')
            ->assertDontSee('FILTER-KK-DEC-2026')
            ->assertDontSee('FILTER-KK-NOV-2025');
        $this->get('/kas-keluar?dari=2026-12-25&sampai=2026-12-25')
            ->assertOk()
            ->assertSee('FILTER-KK-DEC-2026')
            ->assertDontSee('FILTER-KK-NOV-2026');
    }

    public function test_pimpinan_dapat_menyetujui_gaji_terpilih_atau_semuanya_sekaligus(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $pimpinan = User::where('email', 'kepala@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin);
        $periode = app(PenggajianService::class)->buatPeriode('11', '2026');
        $detail = $periode->detail()->orderBy('id')->get();
        $this->get(route('penggajian.show', $periode))
            ->assertOk()
            ->assertSee('Ajukan Pilihan')
            ->assertSee('Ajukan Semua')
            ->assertSee('select-all-draft');
        $this->post(route('penggajian.ajukan-massal', $periode), [
            'detail_penggajian_ids' => [$detail->first()->id],
        ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($pimpinan)
            ->get(route('persetujuan-penggajian.index'))
            ->assertOk()
            ->assertSee('Setujui Pilihan')
            ->assertSee('Setujui Semua')
            ->assertSee('select-all-pending');
        $this->post(route('persetujuan-penggajian.bulk'), [
            'detail_penggajian_ids' => [$detail->first()->id],
        ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertSame('Disetujui', $detail->first()->fresh()->status);
        $this->assertSame('Draft', $detail->last()->fresh()->status);

        $this->actingAs($admin)
            ->post(route('penggajian.ajukan-massal', $periode), ['semua' => 1])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->actingAs($pimpinan);
        $this->post(route('persetujuan-penggajian.bulk'), ['semua' => 1])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertSame(
            $detail->count(),
            DetailPenggajian::whereIn('id', $detail->pluck('id'))
                ->where('status', 'Disetujui')
                ->count()
        );
    }

    public function test_bendahara_dapat_membayar_gaji_terpilih_atau_semuanya_sekaligus(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $pimpinan = User::where('email', 'kepala@slbminibakti.sch.id')->firstOrFail();
        $sumberDana = SumberDana::where('jenis', 'Dana BOS')->firstOrFail();
        Storage::fake('local');
        $this->actingAs($admin);
        app(KasMasukService::class)->simpan([
            'jenis_sumber' => 'Dana BOS',
            'sumber_dana_id' => $sumberDana->id,
            'tanggal' => '2026-12-04',
            'nominal' => 20000000,
            'keterangan' => 'Dana untuk pembayaran gaji massal',
        ]);
        $periode = app(PenggajianService::class)->buatPeriode('11', '2026');
        $detail = $periode->detail()->orderBy('id')->get();
        $this->post(route('penggajian.ajukan-massal', $periode), ['semua' => 1])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($pimpinan)
            ->post(route('persetujuan-penggajian.bulk'), ['semua' => 1])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->actingAs($admin);
        $detail->first()->pegawai->update(['metode_pembayaran' => 'Transfer']);
        $this->get(route('pembayaran-penggajian.index'))
            ->assertOk()
            ->assertSee('Bayar Pilihan')
            ->assertDontSee('Bayar Semua Cash')
            ->assertSee('select-all-cash')
            ->assertSee('Filter Metode Pembayaran')
            ->assertSee('name="metode_pembayaran"', false)
            ->assertSee('name="bukti_pembayaran"', false);
        $this->get(route('pembayaran-penggajian.index', ['metode_pembayaran' => 'Transfer']))
            ->assertOk()
            ->assertSee($detail->first()->pegawai->nama)
            ->assertSee('Unggah bukti transfer pegawai ini');
        $cashFilter = $this->get(route('pembayaran-penggajian.index', ['metode_pembayaran' => 'Cash']))
            ->assertOk();
        $this->assertStringNotContainsString($detail->first()->pegawai->nama, $cashFilter->getContent());
        foreach ($detail->slice(1) as $cashDetail) {
            $this->assertStringContainsString($cashDetail->pegawai->nama, $cashFilter->getContent());
        }

        $this->from(route('pembayaran-penggajian.index'))
            ->post(route('pembayaran-penggajian.bulk'), [
                'detail_penggajian_ids' => [$detail->first()->id],
            ])
            ->assertRedirect(route('pembayaran-penggajian.index'))
            ->assertSessionHasErrors('pembayaran');
        $this->from(route('pembayaran-penggajian.index'))
            ->post(route('pembayaran-penggajian.konfirmasi', $detail->first()), [])
            ->assertRedirect(route('pembayaran-penggajian.index'))
            ->assertSessionHasErrors('bukti_pembayaran');
        $this->post(route('pembayaran-penggajian.konfirmasi', $detail->first()), [
            'bukti_pembayaran' => UploadedFile::fake()->create('bukti-individu.pdf', 100, 'application/pdf'),
        ])->assertRedirect()->assertSessionHasNoErrors();
        $kasKeluarTransfer = KasKeluar::where('detail_penggajian_id', $detail->first()->id)->firstOrFail();
        $this->assertSame('Transfer', $kasKeluarTransfer->metode_pembayaran);
        Storage::disk('local')->assertExists($kasKeluarTransfer->bukti_pembayaran);
        $this->post(route('pembayaran-penggajian.bulk'), ['semua' => 1])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(
            $detail->count(),
            DetailPenggajian::whereIn('id', $detail->pluck('id'))
                ->where('status', 'Dibayarkan')
                ->count()
        );
        $this->assertSame($detail->count(), KasKeluar::whereNotNull('detail_penggajian_id')->count());
        $this->assertSame(
            $detail->count() - 1,
            KasKeluar::whereNotNull('detail_penggajian_id')->where('metode_pembayaran', 'Cash')->count()
        );
    }

    public function test_periode_komponen_gaji_otomatis_mengikuti_pegawai_dan_tidak_dapat_diubah(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $pegawai = Pegawai::firstOrFail();
        $pegawai->komponenGaji()->update(['aktif' => false]);
        $pegawai->update([
            'periode_mulai' => '2026-02-01',
            'periode_selesai' => '2026-10-31',
        ]);
        $this->actingAs($admin)
            ->get(route('komponen-gaji.create'))
            ->assertOk()
            ->assertSee('readonly', false)
            ->assertSee('Otomatis mengikuti periode pada data pegawai.');

        $payload = [
            'pegawai_id' => $pegawai->id,
            'gaji_pokok' => 5000000,
            'tunjangan_transportasi' => 300000,
            'tunjangan_bpjs' => 200000,
            'tunjangan_lain' => 100000,
            'berlaku_mulai' => '2000-01-01',
            'berlaku_selesai' => '2000-12-31',
        ];
        $this->post(route('komponen-gaji.store'), $payload)
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $komponen = KomponenGaji::where('pegawai_id', $pegawai->id)->latest('id')->firstOrFail();
        $this->assertSame('2026-02-01', $komponen->berlaku_mulai->toDateString());
        $this->assertSame('2026-10-31', $komponen->berlaku_selesai->toDateString());

        $this->get(route('komponen-gaji.edit', $komponen))
            ->assertOk()
            ->assertSee('readonly', false);
        $this->put(route('komponen-gaji.update', $komponen), [
            ...$payload,
            'gaji_pokok' => 5500000,
            'aktif' => 1,
        ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $komponen->refresh();
        $this->assertSame('2026-02-01', $komponen->berlaku_mulai->toDateString());
        $this->assertSame('2026-10-31', $komponen->berlaku_selesai->toDateString());
    }

    public function test_pegawai_yang_sudah_memiliki_komponen_aktif_tidak_bisa_dibuatkan_komponen_gaji_lagi(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $komponenAktif = KomponenGaji::where('aktif', true)->firstOrFail();
        $pegawai = $komponenAktif->pegawai;
        $payload = [
            'pegawai_id' => $pegawai->id,
            'gaji_pokok' => 5000000,
            'tunjangan_transportasi' => 300000,
            'tunjangan_bpjs' => 200000,
            'tunjangan_lain' => 100000,
        ];

        $this->actingAs($admin)
            ->get(route('komponen-gaji.create'))
            ->assertOk()
            ->assertDontSee('value="' . $pegawai->id . '"', false);
        $this->post(route('komponen-gaji.store'), $payload)
            ->assertRedirect()
            ->assertSessionHasErrors('pegawai_id');
        $this->assertSame(
            1,
            KomponenGaji::where('pegawai_id', $pegawai->id)->where('aktif', true)->count()
        );

        $komponenAktif->update(['aktif' => false]);
        $this->get(route('komponen-gaji.create'))
            ->assertOk()
            ->assertSee('value="' . $pegawai->id . '"', false);
        $this->post(route('komponen-gaji.store'), $payload)
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertSame(
            1,
            KomponenGaji::where('pegawai_id', $pegawai->id)->where('aktif', true)->count()
        );
        $this->put(route('komponen-gaji.update', $komponenAktif), [
            ...$payload,
            'aktif' => 1,
        ])
            ->assertRedirect()
            ->assertSessionHasErrors('pegawai_id');
    }

    public function test_pembayaran_gaji_transfer_membutuhkan_bukti_dan_menyimpannya(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $sumberDana = SumberDana::where('jenis', 'Dana BOS')->firstOrFail();
        Storage::fake('local');
        $this->actingAs($admin);
        app(KasMasukService::class)->simpan([
            'jenis_sumber' => 'Dana BOS',
            'sumber_dana_id' => $sumberDana->id,
            'tanggal' => '2026-12-04',
            'nominal' => 10000000,
            'keterangan' => 'Dana untuk pembayaran gaji transfer',
        ]);
        $periode = app(PenggajianService::class)->buatPeriode('11', '2026');
        $detail = $periode->detail()->orderBy('id')->firstOrFail();
        $detail->update(['status' => 'Disetujui']);
        $detail->pegawai->update(['metode_pembayaran' => 'Transfer']);

        $this->get(route('pembayaran-penggajian.index', ['metode_pembayaran' => 'Transfer']))
            ->assertOk()
            ->assertSee($detail->pegawai->nama)
            ->assertSee('Unggah bukti transfer pegawai ini')
            ->assertSee('name="bukti_pembayaran"', false);

        $this->from(route('pembayaran-penggajian.index'))
            ->post(route('pembayaran-penggajian.konfirmasi', $detail), [
            ])
            ->assertRedirect(route('pembayaran-penggajian.index'))
            ->assertSessionHasErrors('bukti_pembayaran');
        $this->post(route('pembayaran-penggajian.konfirmasi', $detail), [
            'bukti_pembayaran' => UploadedFile::fake()->create('bukti-gaji.pdf', 100, 'application/pdf'),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $kasKeluar = KasKeluar::where('detail_penggajian_id', $detail->id)->firstOrFail();
        $this->assertSame('Transfer', $kasKeluar->metode_pembayaran);
        Storage::disk('local')->assertExists($kasKeluar->bukti_pembayaran);
        $this->get(route('kas-keluar.show', $kasKeluar))
            ->assertOk()
            ->assertSee('Metode Pembayaran')
            ->assertSee('Bukti Transfer')
            ->assertSee(route('kas-keluar.bukti-pembayaran', $kasKeluar), false);
        $this->get(route('kas-keluar.bukti-pembayaran', $kasKeluar))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_pembayaran_gaji_massal_gagal_seluruhnya_jika_saldo_kurang(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $pimpinan = User::where('email', 'kepala@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin);
        $periode = app(PenggajianService::class)->buatPeriode('11', '2026');
        $periode->detail()->update(['total_gaji' => 60000000]);

        $this->actingAs($admin)
            ->post(route('penggajian.ajukan-massal', $periode), ['semua' => 1])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->actingAs($pimpinan);
        $this->post(route('persetujuan-penggajian.bulk'), ['semua' => 1])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->actingAs($admin);
        $this->post(route('pembayaran-penggajian.bulk'), ['semua' => 1, 'metode_pembayaran' => 'Cash'])
            ->assertRedirect()
            ->assertSessionHasErrors('pembayaran');

        $this->assertSame(0, KasKeluar::whereNotNull('detail_penggajian_id')->count());
        $this->assertSame(
            $periode->detail()->count(),
            $periode->detail()->where('status', 'Disetujui')->count()
        );
    }

    public function test_hal_penggajian_tetap_tampil_jika_komponen_tidak_memiliki_pegawai(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin);

        \Illuminate\Support\Facades\DB::statement('PRAGMA defer_foreign_keys = ON');
        \Illuminate\Support\Facades\DB::table('komponen_gaji')->insert([
            'pegawai_id' => 999999,
            'gaji_pokok' => 100000,
            'tunjangan' => 0,
            'berlaku_mulai' => '2026-01-01',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->get(route('penggajian.index'))
            ->assertOk()
            ->assertSee('Data pegawai tidak ditemukan (ID: 999999)');
    }

    public function test_penggajian_dapat_difilter_berdasarkan_status_pembayaran(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin);

        $periode = app(PenggajianService::class)->buatPeriode('11', '2026');
        $sudahDibayarkan = $periode->detail()->orderBy('id')->firstOrFail();
        $belumDibayarkan = $periode->detail()
            ->where('id', '!=', $sudahDibayarkan->id)
            ->orderBy('id')
            ->firstOrFail();
        $sudahDibayarkan->update(['status' => 'Dibayarkan']);
        $periodeTahunLalu = PeriodePenggajian::create([
            'bulan' => '11',
            'tahun' => '2025',
            'status' => 'Draft',
            'total_gaji' => 100000,
            'dibuat_oleh' => $admin->id,
        ]);
        $periodeTahunLalu->detail()->create([
            'pegawai_id' => Pegawai::where('id', '!=', $sudahDibayarkan->pegawai_id)->value('id'),
            'gaji_pokok' => 100000,
            'tunjangan' => 0,
            'total_gaji' => 100000,
            'status' => 'Draft',
        ]);

        $this->get(route('penggajian.detail.show', $sudahDibayarkan))
            ->assertOk()
            ->assertSee($sudahDibayarkan->pegawai->nama)
            ->assertSee($periode->bulan . '/' . $periode->tahun)
            ->assertSee('Total Penghasilan')
            ->assertSee('Gaji Pokok')
            ->assertSee('Transportasi')
            ->assertDontSee($belumDibayarkan->pegawai->nama);
        $this->get(route('penggajian.show', $periode))
            ->assertOk()
            ->assertSee('<th>Total Penghasilan</th>', false)
            ->assertSee('<th>Gaji Pokok</th>', false)
            ->assertSee('<th>Transportasi</th>', false);
        $this->get(route('penggajian.index'))
            ->assertOk()
            ->assertSee('Komponen Gaji Pegawai')
            ->assertSee('Riwayat Penggajian')
            ->assertSee('<select name="tahun">', false)
            ->assertSee('Status Pembayaran')
            ->assertSee(route('komponen-gaji.create'), false)
            ->assertSee(route('penggajian.create'), false);

        $riwayatTahunLama = $this->get(route('penggajian.index', [
            'tahun' => 2025,
            'status_pembayaran' => 'belum_dibayarkan',
        ]))->assertOk();
        $sectionTahunLama = explode('<h2>Riwayat Penggajian</h2>', $riwayatTahunLama->getContent(), 2)[1];
        $pegawaiTahunLama = $periodeTahunLalu->detail()->firstOrFail()->pegawai;
        $this->assertStringContainsString($pegawaiTahunLama->nama, $sectionTahunLama);
        $this->assertStringNotContainsString($sudahDibayarkan->pegawai->nama, $sectionTahunLama);
        $this->assertStringNotContainsString('11/2025', $sectionTahunLama);

        $riwayatSudahDibayar = $this->get(route('penggajian.index', [
            'status_pembayaran' => 'sudah_dibayarkan',
        ]))->assertOk();
        $sectionSudahDibayar = explode('<h2>Riwayat Penggajian</h2>', $riwayatSudahDibayar->getContent(), 2)[1];
        $this->assertStringContainsString($sudahDibayarkan->pegawai->nama, $sectionSudahDibayar);
        $this->assertStringNotContainsString($belumDibayarkan->pegawai->nama, $sectionSudahDibayar);
    }

    public function test_riwayat_penggajian_dikelompokkan_per_pegawai_dengan_detail_semua_periode(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin);

        $periode = app(PenggajianService::class)->buatPeriode('11', '2026');
        $detail = $periode->detail()->orderBy('id')->firstOrFail();
        $detail->update(['status' => 'Dibayarkan']);
        $pegawai = $detail->pegawai;
        $periodeLain = PeriodePenggajian::create([
            'bulan' => '10',
            'tahun' => '2026',
            'status' => 'Draft',
            'total_gaji' => 100000,
            'dibuat_oleh' => $admin->id,
        ]);
        $periodeLain->detail()->create([
            'pegawai_id' => $pegawai->id,
            'gaji_pokok' => 90000,
            'tunjangan' => 10000,
            'tunjangan_transportasi' => 5000,
            'tunjangan_bpjs' => 2000,
            'tunjangan_lain' => 3000,
            'total_gaji' => 100000,
            'status' => 'Draft',
        ]);

        $riwayat = $this->get(route('penggajian.index'))->assertOk();
        $sectionRiwayat = explode('<h2>Riwayat Penggajian</h2>', $riwayat->getContent(), 2)[1];
        $this->assertSame(1, substr_count($sectionRiwayat, $pegawai->nama));
        $this->assertStringContainsString('<td>2</td>', $sectionRiwayat);
        $this->assertStringContainsString('Akumulasi Penghasilan', $sectionRiwayat);

        $riwayatDibayar = $this->get(route('penggajian.index', ['status_pembayaran' => 'sudah_dibayarkan']))
            ->assertOk();
        $sectionDibayar = explode('<h2>Riwayat Penggajian</h2>', $riwayatDibayar->getContent(), 2)[1];
        $this->assertSame(1, substr_count($sectionDibayar, $pegawai->nama));
        $this->assertStringContainsString('<td>1</td>', $sectionDibayar);
        $this->assertStringNotContainsString($periode->detail()->where('pegawai_id', '!=', $pegawai->id)->firstOrFail()->pegawai->nama, $sectionDibayar);

        $this->get(route('penggajian.detail.show', $detail))
            ->assertOk()
            ->assertSee($pegawai->nama)
            ->assertSee('10/2026')
            ->assertSee('11/2026')
            ->assertSee('Gaji Pokok')
            ->assertSee('Transportasi');
    }

    public function test_generate_dan_pembayaran_penggajian_membentuk_kas_keluar_dan_slip(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin);
        $this->get(route('penggajian.create'))
            ->assertOk()
            ->assertSee('<input name="tahun"', false)
            ->assertDontSee('<select name="tahun"', false);

        app(KasMasukService::class)->simpan([
            'jenis_sumber' => 'Dana BOS',
            'sumber_dana_id' => SumberDana::where('jenis', 'Dana BOS')->firstOrFail()->id,
            'tanggal' => '2026-11-29',
            'nominal' => 20000000,
            'keterangan' => 'Dana operasional',
        ]);

        $periode = app(PenggajianService::class)->buatPeriode('11', '2026');
        $this->assertSame(9350000.0, (float) $periode->total_gaji);
        $this->assertDatabaseHas('detail_penggajian', [
            'periode_penggajian_id' => $periode->id,
            'gaji_pokok' => 3500000,
            'tunjangan_transportasi' => 300000,
            'tunjangan_bpjs' => 150000,
            'tunjangan_lain' => 300000,
            'total_gaji' => 4250000,
        ]);

        $detail = $periode->detail()->orderBy('id')->firstOrFail();
        $detail->update([
            'status' => 'Disetujui',
            'diproses_oleh' => User::where('email', 'kepala@slbminibakti.sch.id')->firstOrFail()->id,
        ]);
        $this->get(route('penggajian.show', $periode))
            ->assertOk()
            ->assertSee('Slip PDF tersedia setelah pembayaran')
            ->assertSee(route('pembayaran-penggajian.index'), false)
            ->assertDontSee('Cetak Slip PDF');

        $dibayar = app(PembayaranPenggajianService::class)->bayar($detail, ['metode_pembayaran' => 'Cash']);

        $this->assertSame('Dibayarkan', $dibayar->status);
        $this->assertSame('Draft', $periode->detail()->where('id', '!=', $detail->id)->firstOrFail()->status);
        $this->assertDatabaseCount('kas_keluar', 1);
        $this->assertDatabaseCount('slip_gaji', 1);
        $this->assertDatabaseHas('kas_keluar', [
            'detail_penggajian_id' => $detail->id,
            'jenis_pengeluaran' => 'Biaya Penggajian',
            'nominal' => $detail->total_gaji,
        ]);
        $this->assertMatchesRegularExpression('/^KK-\d{14}-\d{3}-\d{5}$/', $detail->kasKeluar->nomor_transaksi);

        $detailLain = $periode->detail()->where('id', '!=', $detail->id)->firstOrFail();
        $detailLain->update(['status' => 'Disetujui']);
        $dibayarLain = app(PembayaranPenggajianService::class)->bayar($detailLain, ['metode_pembayaran' => 'Cash']);
        $this->assertSame('Dibayarkan', $dibayarLain->status);
        $this->assertMatchesRegularExpression('/^KK-\d{14}-\d{3}-\d{5}$/', $detailLain->kasKeluar->nomor_transaksi);
        $this->assertDatabaseCount('kas_keluar', 2);
        $this->assertDatabaseCount('slip_gaji', 2);

        $this->get(route('penggajian.show', $periode))
            ->assertOk()
            ->assertSee('Cetak Slip PDF');

        $jurnals = JurnalUmum::where('referensi_tipe', \App\Models\KasKeluar::class)->get();
        $this->assertCount(2, $jurnals);
        $akunKas = Akun::where('kode', '1001')->firstOrFail();
        $akunBebanGaji = Akun::where('kode', '5001')->firstOrFail();
        foreach ($jurnals as $jurnal) {
            $this->assertEquals((float) $jurnal->detail->sum('debit'), (float) $jurnal->detail->sum('kredit'));
            $this->assertGreaterThan(0, (float) $jurnal->detail->firstWhere('akun_id', $akunBebanGaji->id)->debit);
            $this->assertGreaterThan(0, (float) $jurnal->detail->firstWhere('akun_id', $akunKas->id)->kredit);
        }

        $slip = SlipGaji::firstOrFail();
        $this->get(route('slip-gaji.pdf', $slip))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_deteksi_anomali_membandingkan_riwayat_terakhir_pegawai(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin);
        $pegawai = Pegawai::firstOrFail();

        $periodeOktober = PeriodePenggajian::create([
            'bulan' => '10',
            'tahun' => '2026',
            'status' => 'Draft',
            'total_gaji' => 3000000,
            'dibuat_oleh' => $admin->id,
        ]);
        $periodeOktober->detail()->create([
            'pegawai_id' => $pegawai->id,
            'gaji_pokok' => 3000000,
            'tunjangan' => 0,
            'total_gaji' => 3000000,
        ]);

        PeriodePenggajian::create([
            'bulan' => '11',
            'tahun' => '2026',
            'status' => 'Draft',
            'total_gaji' => 0,
            'dibuat_oleh' => $admin->id,
        ]);

        $periodeDesember = app(PenggajianService::class)->buatPeriode('12', '2026');
        $detailPegawai = $periodeDesember->detail()->where('pegawai_id', $pegawai->id)->firstOrFail();

        $this->assertTrue($detailPegawai->indikator_anomali);
        $this->assertSame(
            'Perubahan nominal melebihi 10% dibanding periode sebelumnya.',
            $detailPegawai->keterangan_anomali
        );
    }

    public function test_pembayaran_ditolak_bila_saldo_tidak_cukup(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin);
        $periode = app(PenggajianService::class)->buatPeriode('11', '2026');
        $detail = $periode->detail()->firstOrFail();
        $detail->update([
            'status' => 'Disetujui',
            'total_gaji' => app(PembayaranPenggajianService::class)->hitungSaldoKas() + 1,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        app(PembayaranPenggajianService::class)->bayar($detail, ['metode_pembayaran' => 'Cash']);
    }

    public function test_persetujuan_hanya_mengubah_guru_yang_diproses(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin);
        $periode = app(PenggajianService::class)->buatPeriode('11', '2026');
        $detail = $periode->detail()->orderBy('id')->firstOrFail();
        $detailLain = $periode->detail()->where('id', '!=', $detail->id)->firstOrFail();
        $this->assertSame('Draft', $detail->status);

        $this->post(route('penggajian.ajukan-massal', $periode), ['semua' => 1])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertSame('Menunggu Persetujuan', $detail->fresh()->status);

        $pimpinan = User::where('email', 'kepala@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($pimpinan)
            ->get(route('persetujuan-penggajian.index'))
            ->assertOk()
            ->assertSee($detail->pegawai->nama)
            ->assertSee($detailLain->pegawai->nama);

        $this->actingAs($pimpinan)
            ->post(route('persetujuan-penggajian.proses', $detail), ['keputusan' => 'setujui'])
            ->assertRedirect();

        $this->assertDatabaseHas('detail_penggajian', ['id' => $detail->id, 'status' => 'Disetujui']);
        $this->assertDatabaseHas('detail_penggajian', ['id' => $detailLain->id, 'status' => 'Menunggu Persetujuan']);
    }

    public function test_bendahara_dapat_memperbaiki_penggajian_ditolak_dan_mengajukan_ulang(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $pimpinan = User::where('email', 'kepala@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin);

        $periode = app(PenggajianService::class)->buatPeriode('11', '2026');
        $detail = $periode->detail()->orderBy('id')->firstOrFail();
        $detailLain = $periode->detail()->where('id', '!=', $detail->id)->firstOrFail();
        $totalDetailLain = (float) $detailLain->total_gaji;
        $detail->update([
            'status' => 'Ditolak',
            'alasan_penolakan' => 'Periksa kembali nominal tunjangan.',
            'diproses_oleh' => $pimpinan->id,
            'diproses_pada' => now(),
        ]);

        $this->get(route('penggajian.index'))
            ->assertOk()
            ->assertSee('Penggajian Ditolak')
            ->assertSee('Periksa kembali nominal tunjangan.')
            ->assertSee(route('penggajian.detail.edit', $detail), false);

        $this->get(route('penggajian.show', $periode))
            ->assertOk()
            ->assertSee('Perbaiki & Ajukan Ulang')
            ->assertSee('Periksa kembali nominal tunjangan.')
            ->assertSee(route('penggajian.detail.edit', $detail), false);

        $this->get(route('penggajian.detail.show', $detail))
            ->assertOk()
            ->assertSee('Perbaiki & Ajukan Ulang')
            ->assertSee('Periksa kembali nominal tunjangan.')
            ->assertSee(route('penggajian.detail.edit', $detail), false);

        $this->get(route('penggajian.detail.edit', $detail))
            ->assertOk()
            ->assertSee('Periksa kembali nominal tunjangan.');

        $this->put(route('penggajian.detail.update', $detail), [
            'gaji_pokok' => 4000000,
            'tunjangan_transportasi' => 100000,
            'tunjangan_bpjs' => 200000,
            'tunjangan_lain' => 300000,
        ])->assertRedirect(route('penggajian.show', $periode));

        $detail->refresh();
        $periode->refresh();
        $this->assertSame('Menunggu Persetujuan', $detail->status);
        $this->assertNull($detail->alasan_penolakan);
        $this->assertNull($detail->diproses_oleh);
        $this->assertNull($detail->diproses_pada);
        $this->assertSame(4600000.0, (float) $detail->total_gaji);
        $this->assertSame(600000.0, (float) $detail->tunjangan);
        $this->assertSame($totalDetailLain, (float) $detailLain->fresh()->total_gaji);
        $this->assertEquals(
            (float) $periode->detail()->sum('total_gaji'),
            (float) $periode->total_gaji
        );
        $this->assertDatabaseHas('detail_penggajian', [
            'id' => $detail->id,
            'status' => 'Menunggu Persetujuan',
            'alasan_penolakan' => null,
        ]);

        $this->actingAs($pimpinan)
            ->get(route('persetujuan-penggajian.index'))
            ->assertOk()
            ->assertSee($detail->pegawai->nama);

        $this->actingAs($admin)
            ->get(route('penggajian.detail.edit', $detail))
            ->assertForbidden();
    }

    public function test_pimpinan_tidak_dapat_mengedit_penggajian_yang_ditolak(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $pimpinan = User::where('email', 'kepala@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin);

        $periode = app(PenggajianService::class)->buatPeriode('11', '2026');
        $detail = $periode->detail()->firstOrFail();
        $detail->update(['status' => 'Ditolak', 'alasan_penolakan' => 'Perlu diperbaiki.']);

        $this->actingAs($pimpinan)
            ->get(route('penggajian.detail.edit', $detail))
            ->assertForbidden();

        $this->assertDatabaseHas('detail_penggajian', [
            'id' => $detail->id,
            'status' => 'Ditolak',
        ]);
    }

    public function test_donatur_dapat_disimpan_dari_master_sumber_dana(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin);
        $sumberDana = SumberDana::create([
            'jenis' => 'Donatur',
            'nama' => 'Yayasan Pendidikan',
            'keterangan' => 'Donatur pendidikan',
            'aktif' => true,
        ]);

        $kasMasuk = app(KasMasukService::class)->simpan([
            'jenis_sumber' => 'Donatur',
            'sumber_dana_id' => $sumberDana->id,
            'tanggal' => '2026-11-29',
            'nominal' => 1250000,
            'keterangan' => 'Donasi program pendidikan',
        ]);

        $this->assertDatabaseHas('kas_masuk', [
            'id' => $kasMasuk->id,
            'sumber_dana_id' => $sumberDana->id,
            'nama_sumber' => 'Yayasan Pendidikan',
            'nominal' => 1250000,
        ]);
    }

    public function test_menambah_siswa_tidak_membuat_kas_masuk_spp_otomatis(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        NominalSppJenjang::create(['jenjang' => 'SMALB', 'nominal_spp' => 625000]);
        $this->actingAs($admin);

        $response = $this->post('/siswa', [
            'nis' => '2026999',
            'nama' => 'Siswa Otomatis',
            'jenjang' => 'SMALB',
            'kelas' => '1',
            'nominal_spp' => 625000,
            'periode_mulai' => '2026-01-01',
            'periode_selesai' => '2027-12-31',
            'aktif' => 1,
        ]);

        $response->assertRedirect('/siswa');
        $this->assertDatabaseHas('siswa', [
            'nis' => '2026999',
            'jenjang' => 'SMALB',
            'kelas' => '1',
            'nominal_spp' => 625000,
        ]);
        $siswaBaru = Siswa::where('nis', '2026999')->firstOrFail();
        $this->assertSame('2026-01-01', $siswaBaru->periode_mulai->toDateString());
        $this->assertSame('2027-12-31', $siswaBaru->periode_selesai->toDateString());
        $this->assertDatabaseMissing('kas_masuk', ['siswa_id' => Siswa::where('nis', '2026999')->value('id')]);
    }

    public function test_nominal_spp_per_jenjang_dapat_diatur_dan_otomatis_diterapkan_ke_siswa_baru(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin);

        $this->post(route('data-spp.nominal.update'), [
            'nominal_spp' => [
                'SDLB' => 350000,
                'SMPLB' => 450000,
                'SMALB' => 550000,
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('nominal_spp_jenjang', [
            'jenjang' => 'SDLB',
            'nominal_spp' => 350000,
        ]);
        $this->get(route('siswa.create'))
            ->assertOk()
            ->assertSee('nominalSppByJenjang')
            ->assertSee('350000.00');

        $this->post(route('siswa.store'), [
            'nis' => '2026998',
            'nama' => 'Siswa Jenjang SD',
            'jenjang' => 'SDLB',
            'kelas' => '1',
            'aktif' => 1,
        ])->assertRedirect(route('siswa.index'));

        $this->assertDatabaseHas('siswa', [
            'nis' => '2026998',
            'jenjang' => 'SDLB',
            'nominal_spp' => 350000,
        ]);
    }

    public function test_filter_siswa_pada_halaman_spp_menggunakan_dropdown_yang_dapat_dicari(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $siswa = Siswa::firstOrFail();

        $this->actingAs($admin)
            ->get(route('data-spp.index'))
            ->assertOk()
            ->assertSee('role="combobox"', false)
            ->assertSee('Cari berdasarkan NIS atau nama siswa')
            ->assertSee('name="siswa_id"', false)
            ->assertSee('Semua Siswa')
            ->assertSee($siswa->nis . ' - ' . $siswa->nama);
    }

    public function test_pembayaran_spp_dapat_dicatat_dengan_nominal_keterangan_dan_jenjang_siswa(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $siswa = Siswa::firstOrFail();
        $this->actingAs($admin)
            ->get(route('kas-masuk.create', ['jenis_sumber' => 'SPP']))
            ->assertOk()
            ->assertSee('Pembayaran SPP')
            ->assertSee($siswa->nama)
            ->assertSee('type="search"', false)
            ->assertSee('name="siswa_id"', false)
            ->assertSee('<select name="periode_spp"', false)
            ->assertSee('name="metode_pembayaran"', false)
            ->assertSee('name="bukti_transfer"', false)
            ->assertSee('x-model="nominalSpp" readonly', false)
            ->assertSee('name="nominal"', false)
            ->assertSee('name="keterangan"', false);

        $this->post(route('kas-masuk.store'), [
            'jenis_sumber' => 'SPP',
            'siswa_id' => $siswa->id,
            'periode_spp' => '2026-12-01',
            'tanggal' => '2026-12-04',
            'nominal' => 625000,
            'metode_pembayaran' => 'Cash',
            'keterangan' => 'Pembayaran SPP Desember',
        ])->assertRedirect(route('data-spp.index'));

        $kasMasuk = KasMasuk::where('siswa_id', $siswa->id)->firstOrFail();
        $this->assertDatabaseHas('kas_masuk', [
            'id' => $kasMasuk->id,
            'jenis_sumber' => 'SPP',
            'jenjang' => $siswa->jenjang,
            'nominal' => 625000,
            'keterangan' => 'Pembayaran SPP Desember',
        ]);
        $this->assertSame('2026-12-01', $kasMasuk->periode_spp->toDateString());
        $this->assertDatabaseHas('jurnal_umum', [
            'referensi_tipe' => KasMasuk::class,
            'referensi_id' => $kasMasuk->id,
        ]);

        $this->get(route('data-spp.index', ['jenjang' => $siswa->jenjang]))
            ->assertOk()
            ->assertSee($siswa->nama)
            ->assertSee(route('data-spp.show', $siswa), false)
            ->assertSee(route('kas-masuk.create', ['jenis_sumber' => 'SPP', 'siswa_id' => $siswa->id]), false)
            ->assertDontSee('Pembayaran SPP Desember');
        $this->get(route('data-spp.show', $siswa))
            ->assertOk()
            ->assertSee('Desember 2026')
            ->assertSee('Lunas')
            ->assertDontSee(route('kas-masuk.create', [
                'jenis_sumber' => 'SPP',
                'siswa_id' => $siswa->id,
                'periode_spp' => '2026-12-01',
            ]), false)
            ->assertSee('625.000');
        $this->get(route('kas-masuk.index', ['jenis_sumber' => 'SPP', 'jenjang' => $siswa->jenjang]))
            ->assertOk()
            ->assertSee('625.000');
    }

    public function test_tombol_bayar_dari_detail_spp_mengunci_bulan_yang_dipilih(): void
    {
        $this->travelTo(Carbon::parse('2026-12-06'));
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $siswa = Siswa::firstOrFail();
        $siswa->update([
            'periode_mulai' => '2026-08-01',
            'periode_selesai' => '2026-12-31',
        ]);
        $bayarBulanAgustus = route('kas-masuk.create', [
            'jenis_sumber' => 'SPP',
            'siswa_id' => $siswa->id,
            'periode_spp' => '2026-08-01',
        ]);

        $this->actingAs($admin)
            ->get(route('data-spp.show', $siswa))
            ->assertOk()
            ->assertSee('name="periode_spp[]"', false)
            ->assertSee('Bayar Bulan Terpilih')
            ->assertSee($bayarBulanAgustus, false);

        $this->get($bayarBulanAgustus)
            ->assertOk()
            ->assertSee("requestedPeriodeSpp: '2026-08-01'", false)
            ->assertSee('jenis===\'SPP\' && periodeSppTerkunci', false)
            ->assertSee('name="periode_spp" x-model="periodeSpp"', false);
    }

    public function test_tunggakan_spp_bisa_dibayar_sekaligus_dengan_bukti_transfer_yang_sama(): void
    {
        Storage::fake('local');
        $this->travelTo(Carbon::parse('2026-12-13'));
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $siswa = Siswa::firstOrFail();
        $siswa->update([
            'periode_mulai' => '2026-10-01',
            'periode_selesai' => '2026-12-31',
            'nominal_spp' => 625000,
        ]);
        $payload = [
            'periode_spp' => ['2026-10-01', '2026-11-01'],
            'tanggal' => '2026-12-13',
            'metode_pembayaran' => 'Transfer',
            'bukti_transfer' => UploadedFile::fake()->create('bukti-spp.pdf', 100, 'application/pdf'),
        ];

        $this->actingAs($admin)
            ->post(route('data-spp.bulk-payment', ['siswa' => $siswa, 'tahun' => 2026]), $payload)
            ->assertRedirect(route('data-spp.show', ['siswa' => $siswa, 'tahun' => 2026]))
            ->assertSessionHas('berhasil', 'Pembayaran SPP untuk 2 bulan berhasil dicatat.');

        $transaksi = KasMasuk::where('siswa_id', $siswa->id)
            ->where('jenis_sumber', 'SPP')
            ->orderBy('periode_spp')
            ->get();
        $this->assertCount(2, $transaksi);
        $this->assertSame(
            ['2026-10-01', '2026-11-01'],
            $transaksi->map(fn ($item) => $item->periode_spp->toDateString())->all()
        );
        $this->assertSame('Transfer', $transaksi[0]->metode_pembayaran);
        $this->assertSame($transaksi[0]->bukti_transfer, $transaksi[1]->bukti_transfer);
        Storage::disk('local')->assertExists($transaksi[0]->bukti_transfer);
        $this->assertSame(
            2,
            JurnalUmum::where('referensi_tipe', KasMasuk::class)
                ->whereIn('referensi_id', $transaksi->pluck('id'))
                ->count()
        );

        $this->from(route('data-spp.show', ['siswa' => $siswa, 'tahun' => 2026]))
            ->post(route('data-spp.bulk-payment', ['siswa' => $siswa, 'tahun' => 2026]), [
                ...$payload,
                'bukti_transfer' => UploadedFile::fake()->create('bukti-spp-ulang.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('periode_spp');
        $this->assertSame(2, KasMasuk::where('siswa_id', $siswa->id)->where('jenis_sumber', 'SPP')->count());
    }

    public function test_pembayaran_transfer_wajib_memiliki_bukti_dan_bukti_dapat_diunduh(): void
    {
        Storage::fake('local');
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $siswa = Siswa::firstOrFail();
        $payload = [
            'jenis_sumber' => 'SPP',
            'siswa_id' => $siswa->id,
            'periode_spp' => '2026-12-01',
            'tanggal' => '2026-12-04',
            'nominal' => 625000,
            'metode_pembayaran' => 'Transfer',
            'keterangan' => 'Pembayaran SPP melalui transfer',
        ];

        $this->actingAs($admin)
            ->from(route('kas-masuk.create', ['jenis_sumber' => 'SPP']))
            ->post(route('kas-masuk.store'), $payload)
            ->assertRedirect(route('kas-masuk.create', ['jenis_sumber' => 'SPP']))
            ->assertSessionHasErrors('bukti_transfer');

        $this->post(route('kas-masuk.store'), $payload + [
            'bukti_transfer' => UploadedFile::fake()->create('bukti-transfer.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('data-spp.index'));

        $kasMasuk = KasMasuk::where('siswa_id', $siswa->id)->firstOrFail();
        $this->assertSame('Transfer', $kasMasuk->metode_pembayaran);
        $this->assertNotNull($kasMasuk->bukti_transfer);
        Storage::disk('local')->assertExists($kasMasuk->bukti_transfer);

        $this->get(route('kas-masuk.show', $kasMasuk))
            ->assertOk()
            ->assertSee('Transfer')
            ->assertSee(route('kas-masuk.bukti-transfer', $kasMasuk), false);
        $this->get(route('data-spp.show', $siswa))
            ->assertOk()
            ->assertSee('Transfer')
            ->assertSee(route('kas-masuk.bukti-transfer', $kasMasuk), false);
        $this->get(route('kas-masuk.bukti-transfer', $kasMasuk))->assertOk();
    }

    public function test_pembayaran_spp_berulang_untuk_siswa_dan_bulan_yang_sama_ditolak(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $siswa = Siswa::firstOrFail();
        $this->actingAs($admin);

        $this->post(route('kas-masuk.store'), [
            'jenis_sumber' => 'SPP',
            'siswa_id' => $siswa->id,
            'periode_spp' => '2026-12-01',
            'tanggal' => '2026-12-04',
            'nominal' => 625000,
            'metode_pembayaran' => 'Cash',
            'keterangan' => 'Pembayaran SPP Desember',
        ])->assertRedirect(route('data-spp.index'));

        $this->from(route('kas-masuk.create', ['jenis_sumber' => 'SPP']))
            ->post(route('kas-masuk.store'), [
                'jenis_sumber' => 'SPP',
                'siswa_id' => $siswa->id,
                'periode_spp' => '2026-12-01',
                'tanggal' => '2026-12-20',
                'nominal' => 650000,
                'metode_pembayaran' => 'Cash',
                'keterangan' => 'Pembayaran susulan Desember',
            ])
            ->assertRedirect(route('kas-masuk.create', ['jenis_sumber' => 'SPP']))
            ->assertSessionHasErrors('nominal');

        $this->get(route('kas-masuk.create', ['jenis_sumber' => 'SPP']))
            ->assertSee('Pembayaran SPP siswa ini untuk bulan dan tahun tersebut sudah tercatat.');
        $this->assertSame(1, KasMasuk::where('jenis_sumber', 'SPP')->where('siswa_id', $siswa->id)->count());
    }

    public function test_dropdown_pembayaran_spp_hanya_menyembunyikan_siswa_yang_semua_tagihannya_lunas(): void
    {
        $this->travelTo(Carbon::parse('2026-12-06'));
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $siswaSebagianLunas = Siswa::create([
            'nis' => '2026998',
            'nama' => 'Siswa Sebagian Lunas',
            'jenjang' => 'SDLB',
            'kelas' => '1',
            'nominal_spp' => 625000,
            'periode_mulai' => '2026-10-01',
            'periode_selesai' => '2026-11-30',
            'aktif' => true,
        ]);
        $siswaSemuaLunas = Siswa::create([
            'nis' => '2026999',
            'nama' => 'Siswa Semua Lunas',
            'jenjang' => 'SDLB',
            'kelas' => '1',
            'nominal_spp' => 625000,
            'periode_mulai' => '2026-10-01',
            'periode_selesai' => '2026-11-30',
            'aktif' => true,
        ]);

        foreach ([
            [$siswaSebagianLunas, '2026-10-01'],
            [$siswaSemuaLunas, '2026-10-01'],
            [$siswaSemuaLunas, '2026-11-01'],
        ] as $index => [$siswa, $periode]) {
            KasMasuk::create([
                'nomor_transaksi' => 'SPP-DROPDOWN-' . $index,
                'jenis_sumber' => 'SPP',
                'siswa_id' => $siswa->id,
                'jenjang' => $siswa->jenjang,
                'periode_spp' => $periode,
                'tanggal' => $periode,
                'nominal' => 625000,
                'dibuat_oleh' => $admin->id,
            ]);
        }

        $this->actingAs($admin)
            ->get(route('kas-masuk.create', ['jenis_sumber' => 'SPP']))
            ->assertOk()
            ->assertSee($siswaSebagianLunas->nis . ' - ' . $siswaSebagianLunas->nama)
            ->assertDontSee($siswaSemuaLunas->nis . ' - ' . $siswaSemuaLunas->nama);
    }

    public function test_nominal_spp_otomatis_periode_bulanan_dan_peringatan_tunggakan(): void
    {
        $this->travelTo(Carbon::parse('2026-12-06'));
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $siswa = Siswa::firstOrFail();
        $siswa->update([
            'periode_mulai' => '2026-10-01',
            'periode_selesai' => '2027-01-05',
            'nominal_spp' => 625000,
        ]);
        KasMasuk::create([
            'nomor_transaksi' => 'SPP-UJI-OKT-2026',
            'jenis_sumber' => 'SPP',
            'jenjang' => $siswa->jenjang,
            'periode_spp' => '2026-10-01',
            'siswa_id' => $siswa->id,
            'tanggal' => '2026-10-10',
            'nominal' => 625000,
            'dibuat_oleh' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('kas-masuk.spp-info', $siswa))
            ->assertOk()
            ->assertJsonPath('nominal_spp', 625000)
            ->assertJsonFragment(['periode' => '2026-11-01', 'label' => 'November 2026'])
            ->assertJsonFragment(['periode' => '2026-12-01', 'label' => 'Desember 2026'])
            ->assertJsonMissing(['periode' => '2026-10-01']);

        $this->post(route('kas-masuk.store'), [
            'jenis_sumber' => 'SPP',
            'siswa_id' => $siswa->id,
            'periode_spp' => '2026-12-01',
            'tanggal' => '2026-12-06',
            'nominal' => 1,
            'metode_pembayaran' => 'Cash',
            'keterangan' => 'Pembayaran tunggakan',
        ])->assertRedirect(route('data-spp.index'));

        $this->assertDatabaseHas('kas_masuk', [
            'siswa_id' => $siswa->id,
            'nominal' => 625000,
            'keterangan' => 'Pembayaran tunggakan',
        ]);
        $this->get(route('data-spp.index', ['siswa_id' => $siswa->id]))
            ->assertOk()
            ->assertSee('role="combobox"', false)
            ->assertSee('$el.closest(\'form\').submit()', false)
            ->assertSee($siswa->nama)
            ->assertSee(route('data-spp.show', $siswa), false)
            ->assertSee(route('kas-masuk.create', ['jenis_sumber' => 'SPP', 'siswa_id' => $siswa->id]), false)
            ->assertDontSee('Riwayat Siswa');
        $this->get(route('data-spp.show', $siswa))
            ->assertOk()
            ->assertSee('Riwayat Siswa')
            ->assertSee('Oktober 2026')
            ->assertSee('Lunas')
            ->assertSee('Desember 2026')
            ->assertSee('November 2026')
            ->assertSee('Tunggakan')
            ->assertSee('Tahun 2026 memiliki 1 bulan tunggakan SPP.')
            ->assertSee(route('kas-masuk.create', [
                'jenis_sumber' => 'SPP',
                'siswa_id' => $siswa->id,
                'periode_spp' => '2026-11-01',
            ]), false)
            ->assertDontSee(route('kas-masuk.create', [
                'jenis_sumber' => 'SPP',
                'siswa_id' => $siswa->id,
                'periode_spp' => '2026-12-01',
            ]), false);
        $this->get(route('data-spp.show', ['siswa' => $siswa, 'tahun' => 2027]))
            ->assertOk()
            ->assertSee('<select name="tahun">', false)
            ->assertSee('<option value="2027" selected>', false)
            ->assertSee('Januari 2027')
            ->assertSee('Belum Dibayar')
            ->assertDontSee('November 2026');
        $this->get(route('kas-masuk.create', [
            'jenis_sumber' => 'SPP',
            'siswa_id' => $siswa->id,
            'periode_spp' => '2026-11-01',
        ]))
            ->assertOk()
            ->assertSee("requestedPeriodeSpp: '2026-11-01'", false);
    }

    public function test_tunggakan_spp_tahun_lalu_dapat_dibayar_meski_periode_siswa_berakhir(): void
    {
        $this->travelTo(Carbon::parse('2026-12-11'));
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $siswa = Siswa::firstOrFail();
        $siswa->update([
            'periode_mulai' => '2024-01-01',
            'periode_selesai' => '2025-12-31',
            'nominal_spp' => 500000,
        ]);
        $this->actingAs($admin);

        $this->get(route('kas-masuk.spp-info', $siswa))
            ->assertOk()
            ->assertJsonFragment(['periode' => '2025-12-01', 'label' => 'Desember 2025']);
        $this->get(route('data-spp.show', ['siswa' => $siswa, 'tahun' => 2025]))
            ->assertOk()
            ->assertSee('Desember 2025')
            ->assertSee(route('kas-masuk.create', [
                'jenis_sumber' => 'SPP',
                'siswa_id' => $siswa->id,
                'periode_spp' => '2025-12-01',
            ]), false);

        $this->get(route('kas-masuk.create', [
            'jenis_sumber' => 'SPP',
            'siswa_id' => $siswa->id,
            'periode_spp' => '2025-12-01',
        ]))
            ->assertOk()
            ->assertSee("requestedPeriodeSpp: '2025-12-01'", false);

        $this->post(route('kas-masuk.store'), [
            'jenis_sumber' => 'SPP',
            'siswa_id' => $siswa->id,
            'periode_spp' => '2025-12-01',
            'tanggal' => '2026-12-11',
            'nominal' => 1,
            'metode_pembayaran' => 'Cash',
            'keterangan' => 'Pembayaran tunggakan tahun lalu',
        ])->assertRedirect(route('data-spp.index'));

        $this->assertDatabaseHas('kas_masuk', [
            'siswa_id' => $siswa->id,
            'periode_spp' => '2025-12-01',
            'nominal' => 500000,
        ]);
    }

    public function test_spp_ditolak_untuk_siswa_nonaktif(): void
    {
        $this->travelTo(Carbon::parse('2026-12-06'));
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $siswa = Siswa::firstOrFail();
        $siswa->update(['aktif' => false]);

        $this->actingAs($admin)
            ->get(route('data-spp.index'))
            ->assertOk()
            ->assertSee('class="btn btn-primary" type="button" disabled title="Siswa belum memenuhi syarat pembayaran SPP."', false);

        $this->actingAs($admin)
            ->get(route('kas-masuk.spp-info', $siswa))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Siswa tidak dapat membayar SPP: periksa status aktif, periode, dan nominal SPP.');

        $this->from(route('kas-masuk.create', ['jenis_sumber' => 'SPP']))
            ->post(route('kas-masuk.store'), [
                'jenis_sumber' => 'SPP',
                'siswa_id' => $siswa->id,
                'periode_spp' => '2026-12-01',
                'tanggal' => '2026-12-06',
                'metode_pembayaran' => 'Cash',
                'keterangan' => 'Pembayaran setelah masa aktif',
            ])
            ->assertRedirect(route('kas-masuk.create', ['jenis_sumber' => 'SPP']))
            ->assertSessionHasErrors('nominal');

        $this->assertDatabaseMissing('kas_masuk', ['siswa_id' => $siswa->id]);
    }

    public function test_transaksi_kas_masuk_identik_pada_tanggal_yang_sama_ditolak(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $sumberDana = SumberDana::where('jenis', 'Dana BOS')->firstOrFail();
        $payload = [
            'jenis_sumber' => 'Dana BOS',
            'sumber_dana_id' => $sumberDana->id,
            'tanggal' => '2026-12-04',
            'nominal' => 1200000,
            'metode_pembayaran' => 'Cash',
            'keterangan' => 'Dana operasional Desember',
        ];
        $this->actingAs($admin);

        $this->post(route('kas-masuk.store'), $payload)->assertRedirect(route('kas-masuk.index'));
        $this->from(route('kas-masuk.create'))
            ->post(route('kas-masuk.store'), $payload)
            ->assertRedirect(route('kas-masuk.create'))
            ->assertSessionHasErrors('nominal');

        $this->get(route('kas-masuk.create'))
            ->assertSee('Transaksi kas masuk yang sama pada tanggal tersebut sudah tercatat.');
        $this->assertSame(1, KasMasuk::where('sumber_dana_id', $sumberDana->id)
            ->where('nominal', $payload['nominal'])
            ->where('keterangan', $payload['keterangan'])
            ->count());
    }

    public function test_tambah_sumber_dana_otomatis_membuat_kas_masuk(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin);

        $response = $this->post('/sumber-dana', [
            'jenis' => 'Dana BOS',
            'nama' => 'Dana BOS Otomatis',
            'tanggal' => '2026-11-29',
            'nominal' => 50000000,
            'keterangan' => 'Diterima otomatis',
            'aktif' => 1,
        ]);

        $response->assertRedirect('/sumber-dana');
        $this->assertDatabaseHas('kas_masuk', [
            'jenis_sumber' => 'Dana BOS',
            'nama_sumber' => 'Dana BOS Otomatis',
            'nominal' => 50000000,
            'metode_pembayaran' => 'Cash',
            'nama_bank' => null,
            'nomor_rekening' => null,
        ]);
    }

    public function test_sumber_dana_dengan_nama_sama_dapat_dicatat_pada_bulan_berbeda(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin);

        foreach ([
            ['tanggal' => '2026-11-29', 'nominal' => 5000000],
            ['tanggal' => '2026-12-01', 'nominal' => 7000000],
        ] as $transaksi) {
            $this->post(route('sumber-dana.store'), [
                'jenis' => 'Donatur',
                'nama' => 'Yayasan Donatur Berulang',
                'tanggal' => $transaksi['tanggal'],
                'nominal' => $transaksi['nominal'],
            ])->assertRedirect(route('sumber-dana.index'));
        }

        $this->assertSame(
            2,
            SumberDana::where('jenis', 'Donatur')
                ->where('nama', 'Yayasan Donatur Berulang')
                ->count()
        );
        $this->assertSame(
            2,
            KasMasuk::where('jenis_sumber', 'Donatur')
                ->where('nama_sumber', 'Yayasan Donatur Berulang')
                ->count()
        );
    }

    public function test_sumber_dana_dibatalkan_jika_pencatatan_kas_masuk_gagal(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin);
        $this->mock(KasMasukService::class, function ($mock): void {
            $mock->shouldReceive('simpan')
                ->once()
                ->andThrow(new \RuntimeException('Kas masuk gagal.'));
        });
        $this->withoutExceptionHandling();

        try {
            $this->post(route('sumber-dana.store'), [
                'jenis' => 'Donatur',
                'nama' => 'Donatur dengan Kas Gagal',
                'tanggal' => '2026-12-13',
                'nominal' => 1000000,
            ]);
            $this->fail('Exception pencatatan Kas Masuk seharusnya diteruskan.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Kas masuk gagal.', $exception->getMessage());
        }

        $this->assertDatabaseMissing('sumber_dana', [
            'jenis' => 'Donatur',
            'nama' => 'Donatur dengan Kas Gagal',
        ]);
    }

    public function test_sumber_dana_transfer_menyimpan_bukti_di_kas_masuk_otomatis(): void
    {
        Storage::fake('local');
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();

        $this->actingAs($admin)->get(route('sumber-dana.create'))
            ->assertOk()
            ->assertSee('name="metode_pembayaran"', false)
            ->assertSee('value="Cash">Cash', false)
            ->assertSee('value="Transfer">Transfer', false)
            ->assertSee('<select name="nama_bank"', false)
            ->assertSee('value="Bank Jakarta"', false)
            ->assertSee('name="nomor_rekening"', false)
            ->assertSee('name="bukti_transfer"', false);

        $this->post(route('sumber-dana.store'), [
            'jenis' => 'Donatur',
            'nama' => 'Donatur Transfer',
            'tanggal' => '2026-12-06',
            'nominal' => 2750000,
            'metode_pembayaran' => 'Transfer',
            'nama_bank' => 'Bank Jakarta',
            'nomor_rekening' => '00123456789',
            'bukti_transfer' => UploadedFile::fake()->create('bukti-transfer.pdf', 100, 'application/pdf'),
            'keterangan' => 'Donasi melalui transfer',
        ])->assertRedirect(route('sumber-dana.index'));

        $sumberDana = SumberDana::where('nama', 'Donatur Transfer')->firstOrFail();
        $kasMasuk = KasMasuk::where('sumber_dana_id', $sumberDana->id)->firstOrFail();
        $this->assertSame('Transfer', $kasMasuk->metode_pembayaran);
        $this->assertSame('Bank Jakarta', $kasMasuk->nama_bank);
        $this->assertSame('00123456789', $kasMasuk->nomor_rekening);
        $this->assertNotNull($kasMasuk->bukti_transfer);
        Storage::disk('local')->assertExists($kasMasuk->bukti_transfer);

        $this->get(route('sumber-dana.index'))
            ->assertOk()
            ->assertSee('Transfer');
        $this->get(route('sumber-dana.show', $sumberDana))
            ->assertOk()
            ->assertSee('Transfer')
            ->assertSee('Bank Jakarta')
            ->assertSee('00123456789')
            ->assertSee(route('kas-masuk.bukti-transfer', $kasMasuk), false);
        $this->get(route('kas-masuk.show', $kasMasuk))
            ->assertOk()
            ->assertSee('Nama Bank')
            ->assertSee('Nomor Rekening')
            ->assertSee('00123456789');
        $this->get(route('kas-masuk.bukti-transfer', $kasMasuk))->assertOk();
    }

    public function test_sumber_dana_transfer_wajib_menyertakan_bank_rekening_dan_bukti(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();

        $this->actingAs($admin)
            ->from(route('sumber-dana.create'))
            ->post(route('sumber-dana.store'), [
                'jenis' => 'Dana BOS',
                'nama' => 'Dana BOS tanpa bukti',
                'tanggal' => '2026-12-06',
                'nominal' => 1000000,
                'metode_pembayaran' => 'Transfer',
            ])
            ->assertRedirect(route('sumber-dana.create'))
            ->assertSessionHasErrors(['bukti_transfer', 'nama_bank', 'nomor_rekening']);

        $this->assertDatabaseMissing('sumber_dana', ['nama' => 'Dana BOS tanpa bukti']);
    }
}
