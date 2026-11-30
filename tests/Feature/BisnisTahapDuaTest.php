<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\JurnalUmum;
use App\Models\KasKeluar;
use App\Models\KasMasuk;
use App\Models\KomponenGaji;
use App\Models\SumberDana;
use App\Models\Pegawai;
use App\Models\Siswa;
use App\Models\SlipGaji;
use App\Models\User;
use App\Services\KasMasukService;
use App\Services\PembayaranPenggajianService;
use App\Services\PenggajianService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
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
            'tanggal' => '2026-11-29',
            'nominal' => 750000,
            'keterangan' => 'Pembayaran SPP November',
        ]);

        $this->assertDatabaseHas('kas_masuk', ['id' => $kasMasuk->id, 'nominal' => 750000]);
        $jurnal = JurnalUmum::where('referensi_tipe', KasMasuk::class)->where('referensi_id', $kasMasuk->id)->firstOrFail();
        $this->assertEquals((float) $jurnal->detail->sum('debit'), (float) $jurnal->detail->sum('kredit'));
        $akunKas = Akun::where('kode', '1001')->firstOrFail();
        $akunPendapatanSpp = Akun::where('kode', '4001')->firstOrFail();
        $this->assertSame(750000.0, (float) $jurnal->detail->firstWhere('akun_id', $akunKas->id)->debit);
        $this->assertSame(750000.0, (float) $jurnal->detail->firstWhere('akun_id', $akunPendapatanSpp->id)->kredit);
        $this->get(route('kas-masuk.index'))
            ->assertOk()
            ->assertSee('<th>Akun Pendapatan</th>', false)
            ->assertSee('4001 - Pendapatan SPP');
        $this->get(route('kas-masuk.show', $kasMasuk))
            ->assertOk()
            ->assertSee('4001 - Pendapatan SPP');
    }

    public function test_generate_dan_pembayaran_penggajian_membentuk_kas_keluar_dan_slip(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin);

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

        $dibayar = app(PembayaranPenggajianService::class)->bayar($detail);

        $this->assertSame('Dibayarkan', $dibayar->status);
        $this->assertSame('Draft', $periode->detail()->where('id', '!=', $detail->id)->firstOrFail()->status);
        $this->assertDatabaseCount('kas_keluar', 1);
        $this->assertDatabaseCount('slip_gaji', 1);
        $this->assertDatabaseHas('kas_keluar', [
            'detail_penggajian_id' => $detail->id,
            'nominal' => $detail->total_gaji,
        ]);

        $detailLain = $periode->detail()->where('id', '!=', $detail->id)->firstOrFail();
        $detailLain->update(['status' => 'Disetujui']);
        $dibayarLain = app(PembayaranPenggajianService::class)->bayar($detailLain);
        $this->assertSame('Dibayarkan', $dibayarLain->status);
        $this->assertDatabaseCount('kas_keluar', 2);
        $this->assertDatabaseCount('slip_gaji', 2);

        $this->get(route('penggajian.show', $periode))
            ->assertOk()
            ->assertSee('Cetak Slip PDF');
        $this->get(route('kas-keluar.index'))
            ->assertOk()
            ->assertSee('<th>Akun Beban</th>', false)
            ->assertSee('5001 - Beban Penggajian');
        $this->get(route('kas-keluar.show', KasKeluar::firstOrFail()))
            ->assertOk()
            ->assertSee('5001 - Beban Penggajian');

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

    public function test_pembayaran_ditolak_bila_saldo_tidak_cukup(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin);
        $periode = app(PenggajianService::class)->buatPeriode('11', '2026');
        $detail = $periode->detail()->firstOrFail();
        $detail->update(['status' => 'Disetujui']);

        $this->expectException(\InvalidArgumentException::class);
        app(PembayaranPenggajianService::class)->bayar($detail);
    }

    public function test_deteksi_anomali_menandai_setiap_selisih_nominal_termasuk_dua_puluh_tiga_rupiah(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin);

        $service = app(PenggajianService::class);
        $periodeNovember = $service->buatPeriode('11', '2026');
        $detailNovember = $periodeNovember->detail()->orderBy('id')->firstOrFail();
        $komponen = KomponenGaji::where('pegawai_id', $detailNovember->pegawai_id)->firstOrFail();
        $komponen->update(['gaji_pokok' => (float) $komponen->gaji_pokok + 23]);

        $periodeDesember = $service->buatPeriode('12', '2026');
        $detailDesember = $periodeDesember->detail()
            ->where('pegawai_id', $detailNovember->pegawai_id)
            ->firstOrFail();
        $detailTidakBerubah = $periodeDesember->detail()
            ->where('pegawai_id', '!=', $detailNovember->pegawai_id)
            ->firstOrFail();

        $this->assertSame(23.0, abs((float) $detailDesember->total_gaji - (float) $detailNovember->total_gaji));
        $this->assertTrue($detailDesember->indikator_anomali);
        $this->assertSame('Terdapat selisih nominal Rp 23,00 dibanding periode sebelumnya.', $detailDesember->keterangan_anomali);
        $this->assertFalse($detailTidakBerubah->indikator_anomali);
    }

    public function test_persetujuan_hanya_mengubah_guru_yang_diproses(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin);
        $periode = app(PenggajianService::class)->buatPeriode('11', '2026');
        $detail = $periode->detail()->orderBy('id')->firstOrFail();
        $detail->update(['status' => 'Menunggu Persetujuan']);
        $detailLain = $periode->detail()->where('id', '!=', $detail->id)->firstOrFail();

        $pimpinan = User::where('email', 'kepala@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($pimpinan)
            ->post(route('persetujuan-penggajian.proses', $detail), ['keputusan' => 'setujui'])
            ->assertRedirect();

        $this->assertDatabaseHas('detail_penggajian', ['id' => $detail->id, 'status' => 'Disetujui']);
        $this->assertDatabaseHas('detail_penggajian', ['id' => $detailLain->id, 'status' => 'Draft']);
    }

    public function test_bendahara_dapat_memilih_semua_draft_dan_mengajukan_sekaligus(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin);
        $periode = app(PenggajianService::class)->buatPeriode('11', '2026');
        $details = $periode->detail()->get();

        $this->get(route('penggajian.show', $periode))
            ->assertOk()
            ->assertSee('Pilih semua penggajian Draft')
            ->assertSee('Ajukan yang Dipilih')
            ->assertSee(route('penggajian.bulk-ajukan'), false);

        $this->from(route('penggajian.show', $periode))
            ->post(route('penggajian.bulk-ajukan'), ['detail_ids' => $details->modelKeys()])
            ->assertRedirect(route('penggajian.show', $periode))
            ->assertSessionHas('berhasil', '2 penggajian berhasil diajukan untuk persetujuan.');

        foreach ($details as $detail) {
            $this->assertDatabaseHas('detail_penggajian', [
                'id' => $detail->id,
                'status' => 'Menunggu Persetujuan',
            ]);
        }
    }

    public function test_pengajuan_bulk_dibatalkan_seluruhnya_jika_ada_status_bukan_draft(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin);
        $periode = app(PenggajianService::class)->buatPeriode('11', '2026');
        $details = $periode->detail()->orderBy('id')->get();
        $details[1]->update(['status' => 'Menunggu Persetujuan']);

        $this->from(route('penggajian.show', $periode))
            ->post(route('penggajian.bulk-ajukan'), ['detail_ids' => $details->modelKeys()])
            ->assertRedirect(route('penggajian.show', $periode))
            ->assertSessionHasErrors('penggajian');

        $this->assertDatabaseHas('detail_penggajian', ['id' => $details[0]->id, 'status' => 'Draft']);
        $this->assertDatabaseHas('detail_penggajian', ['id' => $details[1]->id, 'status' => 'Menunggu Persetujuan']);
    }

    public function test_pimpinan_dapat_menyetujui_beberapa_penggajian_sekaligus(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $pimpinan = User::where('email', 'kepala@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin);
        $periode = app(PenggajianService::class)->buatPeriode('11', '2026');
        $details = $periode->detail()->get();
        foreach ($details as $detail) {
            $detail->update(['status' => 'Menunggu Persetujuan']);
        }

        $this->actingAs($pimpinan)
            ->get(route('persetujuan-penggajian.index'))
            ->assertOk()
            ->assertSee('Pilih semua pengajuan di halaman ini')
            ->assertSee('Setujui yang Dipilih')
            ->assertSee(route('persetujuan-penggajian.bulk-setujui'), false);

        $this->post(route('persetujuan-penggajian.bulk-setujui'), [
            'detail_ids' => $details->modelKeys(),
        ])->assertRedirect(route('persetujuan-penggajian.index'))
            ->assertSessionHas('berhasil', '2 penggajian berhasil disetujui.');

        foreach ($details as $detail) {
            $this->assertDatabaseHas('detail_penggajian', [
                'id' => $detail->id,
                'status' => 'Disetujui',
                'diproses_oleh' => $pimpinan->id,
            ]);
        }

        $this->actingAs($admin)
            ->post(route('persetujuan-penggajian.bulk-setujui'), ['detail_ids' => $details->modelKeys()])
            ->assertForbidden();
    }

    public function test_pimpinan_tidak_dapat_bulk_menyetujui_penggajian_yang_dibuat_sendiri(): void
    {
        $pimpinan = User::where('email', 'kepala@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($pimpinan);
        $periode = app(PenggajianService::class)->buatPeriode('11', '2026');
        $details = $periode->detail()->get();
        foreach ($details as $detail) {
            $detail->update(['status' => 'Menunggu Persetujuan']);
        }

        $this->post(route('persetujuan-penggajian.bulk-setujui'), [
            'detail_ids' => $details->modelKeys(),
        ])->assertForbidden();

        foreach ($details as $detail) {
            $this->assertDatabaseHas('detail_penggajian', [
                'id' => $detail->id,
                'status' => 'Menunggu Persetujuan',
            ]);
        }
    }

    public function test_persetujuan_bulk_dibatalkan_seluruhnya_jika_ada_status_bukan_menunggu(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $pimpinan = User::where('email', 'kepala@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin);
        $periode = app(PenggajianService::class)->buatPeriode('11', '2026');
        $details = $periode->detail()->orderBy('id')->get();
        $details[0]->update(['status' => 'Menunggu Persetujuan']);

        $this->actingAs($pimpinan)
            ->from(route('persetujuan-penggajian.index'))
            ->post(route('persetujuan-penggajian.bulk-setujui'), [
                'detail_ids' => $details->modelKeys(),
            ])
            ->assertRedirect(route('persetujuan-penggajian.index'))
            ->assertSessionHasErrors('penggajian');

        $this->assertDatabaseHas('detail_penggajian', [
            'id' => $details[0]->id,
            'status' => 'Menunggu Persetujuan',
        ]);
        $this->assertDatabaseHas('detail_penggajian', [
            'id' => $details[1]->id,
            'status' => 'Draft',
        ]);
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

        $this->get(route('penggajian.show', $periode))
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

    public function test_menambah_siswa_hanya_menyimpan_data_master_tanpa_transaksi_spp(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin);

        $response = $this->post('/siswa', [
            'nis' => '2026999',
            'nama' => 'Siswa Otomatis',
            'jenjang' => 'SD',
            'kelas' => '3',
            'aktif' => 1,
        ]);

        $response->assertRedirect('/siswa');
        $this->assertDatabaseHas('siswa', ['nis' => '2026999']);
        $this->assertFalse(Schema::hasColumn('siswa', 'nominal_spp'));
        $this->assertFalse(KasMasuk::where('jenis_sumber', 'SPP')
            ->where('siswa_id', Siswa::where('nis', '2026999')->value('id'))
            ->exists());
    }

    public function test_form_pembayaran_spp_terpisah_membuat_transaksi_kas_masuk_dan_jurnal(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $siswa = Siswa::firstOrFail();
        $this->actingAs($admin);

        $this->get(route('pembayaran-spp.create'))
            ->assertOk()
            ->assertSee('Catat Pembayaran SPP')
            ->assertSee($siswa->nama)
            ->assertSee('Masukkan nominal pembayaran untuk transaksi ini.')
            ->assertDontSee('Terisi sesuai nominal SPP siswa');

        $this->post(route('pembayaran-spp.store'), [
            'jenis_sumber' => 'SPP',
            'siswa_id' => $siswa->id,
            'tanggal' => '2026-11-30',
            'nominal' => 600000,
        ])->assertRedirect(route('pembayaran-spp.index'));

        $kasMasuk = KasMasuk::where('jenis_sumber', 'SPP')->where('siswa_id', $siswa->id)->firstOrFail();
        $this->assertSame('Pembayaran SPP - ' . $siswa->nama, $kasMasuk->keterangan);
        $this->assertSame($siswa->jenjang, $kasMasuk->jenjang);
        $this->assertDatabaseHas('jurnal_umum', [
            'referensi_tipe' => KasMasuk::class,
            'referensi_id' => $kasMasuk->id,
        ]);
        $this->get(route('pembayaran-spp.index'))
            ->assertOk()
            ->assertSee('Pembayaran SPP')
            ->assertSee($siswa->nama)
            ->assertSee('Rp 600.000');

        $this->from(route('kas-masuk.create'))
            ->post(route('kas-masuk.store'), [
                'jenis_sumber' => 'SPP',
                'siswa_id' => $siswa->id,
                'tanggal' => '2026-11-30',
                'nominal' => 600000,
            ])
            ->assertRedirect(route('kas-masuk.create'))
            ->assertSessionHasErrors('jenis_sumber');
    }

    public function test_riwayat_pembayaran_spp_dapat_difilter_menurut_jenjang(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin);

        $siswaSma = Siswa::firstOrFail();
        $siswaTk = Siswa::create([
            'nis' => 'TK-0001',
            'nama' => 'Siswa Jenjang TK',
            'jenjang' => 'TK',
            'aktif' => true,
        ]);
        $service = app(KasMasukService::class);
        foreach ([$siswaSma, $siswaTk] as $siswa) {
            $service->simpan([
                'jenis_sumber' => 'SPP',
                'siswa_id' => $siswa->id,
                'tanggal' => '2026-11-30',
                'nominal' => 500000,
            ]);
        }

        $response = $this->get(route('pembayaran-spp.index', ['jenjang' => 'TK']))
            ->assertOk()
            ->assertSee('Jenjang')
            ->assertSee('TK');

        $transaksi = $response->viewData('transaksi');
        $this->assertSame(1, $transaksi->count());
        $this->assertSame('TK', $transaksi->first()->jenjang);
        $this->assertSame($siswaTk->id, $transaksi->first()->siswa_id);
    }

    public function test_pembayaran_spp_ditolak_jika_jenjang_siswa_belum_diatur(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin);
        $siswa = Siswa::create([
            'nis' => 'LEGACY-001',
            'nama' => 'Siswa Belum Berjenjang',
            'aktif' => true,
        ]);

        $this->from(route('pembayaran-spp.create'))
            ->post(route('pembayaran-spp.store'), [
                'jenis_sumber' => 'SPP',
                'siswa_id' => $siswa->id,
                'tanggal' => '2026-11-30',
                'nominal' => 500000,
            ])
            ->assertRedirect(route('pembayaran-spp.create'))
            ->assertSessionHasErrors('pembayaran_spp');

        $this->assertFalse(KasMasuk::where('jenis_sumber', 'SPP')->where('siswa_id', $siswa->id)->exists());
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
        ]);
    }
}
