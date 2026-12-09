<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\JurnalUmum;
use App\Models\KasKeluar;
use App\Models\KasMasuk;
use App\Models\PeriodePenggajian;
use App\Models\SlipGaji;
use App\Models\SumberDana;
use App\Models\User;
use Database\Seeders\DataAwalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class IntegrasiAntarmodulTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Carbon::setTestNow('2026-11-29 14:10:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_alur_terintegrasi_dari_kas_masuk_sampai_laporan_dan_slip_gaji(): void
    {
        $bendahara = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $kepalaSekolah = User::where('email', 'kepala@slbminibakti.sch.id')->firstOrFail();
        $dari = '2026-11-01';
        $sampai = '2026-11-30';
        $kasMasukSebelum = (float) KasMasuk::whereNull('dibatalkan_pada')
            ->whereBetween('tanggal', [$dari, $sampai])
            ->sum('nominal');
        $kasKeluarSebelum = (float) KasKeluar::whereBetween('tanggal', [$dari, $sampai])
            ->sum('nominal');

        $this->actingAs($bendahara)
            ->post(route('kas-masuk.store'), [
                'jenis_sumber' => 'Dana BOS',
                'sumber_dana_id' => SumberDana::where('jenis', 'Dana BOS')->firstOrFail()->id,
                'tanggal' => '2026-11-29',
                'nominal' => 20000000,
                'keterangan' => 'Dana operasional untuk penggajian',
            ])
            ->assertRedirect(route('kas-masuk.index'));

        $kasMasuk = KasMasuk::latest('id')->firstOrFail();
        $jurnalKasMasuk = JurnalUmum::where('referensi_tipe', KasMasuk::class)
            ->where('referensi_id', $kasMasuk->id)
            ->firstOrFail();

        $this->actingAs($bendahara)
            ->post(route('penggajian.store'), ['bulan' => '11', 'tahun' => '2026'])
            ->assertRedirect();

        $periode = PeriodePenggajian::where('bulan', '11')->where('tahun', '2026')->firstOrFail();
        $detail = $periode->detail()->orderBy('id')->firstOrFail();
        $detailLain = $periode->detail()->where('id', '!=', $detail->id)->firstOrFail();

        $this->actingAs($bendahara)
            ->post(route('penggajian.ajukan', $detail))
            ->assertRedirect();
        $this->assertDatabaseHas('detail_penggajian', [
            'id' => $detail->id,
            'status' => 'Menunggu Persetujuan',
        ]);

        $this->actingAs($kepalaSekolah)
            ->from(route('persetujuan-penggajian.index'))
            ->post(route('persetujuan-penggajian.proses', $detail), [
                'keputusan' => 'tolak',
                'alasan_penolakan' => 'Mohon periksa tunjangan.',
            ])
            ->assertRedirect(route('persetujuan-penggajian.index'));

        $this->actingAs($bendahara)
            ->put(route('penggajian.detail.update', $detail), [
                'gaji_pokok' => 3500000,
                'tunjangan_transportasi' => 300000,
                'tunjangan_bpjs' => 150000,
                'tunjangan_lain' => 350000,
            ])
            ->assertRedirect(route('penggajian.show', $periode));

        $detail->refresh();
        $periode->refresh();
        $this->assertSame('Menunggu Persetujuan', $detail->status);
        $this->assertSame(4300000.0, (float) $detail->total_gaji);
        $this->assertSame('Draft', $detailLain->fresh()->status);
        $this->assertSame(9400000.0, (float) $periode->total_gaji);

        $this->actingAs($kepalaSekolah)
            ->from(route('persetujuan-penggajian.index'))
            ->post(route('persetujuan-penggajian.proses', $detail), [
                'keputusan' => 'setujui',
            ])
            ->assertRedirect(route('persetujuan-penggajian.index'));

        $this->actingAs($bendahara)
            ->from(route('pembayaran-penggajian.index'))
            ->post(route('pembayaran-penggajian.konfirmasi', $detail))
            ->assertRedirect(route('pembayaran-penggajian.index'));

        $detail->refresh();
        $this->assertSame('Dibayarkan', $detail->status);
        $kasKeluar = KasKeluar::where('detail_penggajian_id', $detail->id)->firstOrFail();
        $this->assertSame(4300000.0, (float) $kasKeluar->nominal);
        $this->assertDatabaseHas('kas_keluar', [
            'detail_penggajian_id' => $detail->id,
            'nominal' => 4300000,
        ]);

        $jurnalKasKeluar = JurnalUmum::where('referensi_tipe', KasKeluar::class)
            ->where('referensi_id', $kasKeluar->id)
            ->with('detail')
            ->firstOrFail();
        foreach ([$jurnalKasMasuk, $jurnalKasKeluar] as $jurnal) {
            $jurnal->load('detail');
            $this->assertEquals(
                (float) $jurnal->detail->sum('debit'),
                (float) $jurnal->detail->sum('kredit')
            );
        }
        $akunKas = Akun::where('kode', '1001')->firstOrFail();
        $akunPendapatanBos = Akun::where('kode', '4002')->firstOrFail();
        $akunBebanGaji = Akun::where('kode', '5001')->firstOrFail();
        $this->assertSame(20000000.0, (float) $jurnalKasMasuk->detail->firstWhere('akun_id', $akunKas->id)->debit);
        $this->assertSame(20000000.0, (float) $jurnalKasMasuk->detail->firstWhere('akun_id', $akunPendapatanBos->id)->kredit);
        $this->assertSame(4300000.0, (float) $jurnalKasKeluar->detail->firstWhere('akun_id', $akunBebanGaji->id)->debit);
        $this->assertSame(4300000.0, (float) $jurnalKasKeluar->detail->firstWhere('akun_id', $akunKas->id)->kredit);

        $this->actingAs($bendahara)
            ->get(route('penggajian.show', $periode))
            ->assertOk()
            ->assertSee('Cetak Slip PDF');

        $slip = SlipGaji::where('detail_penggajian_id', $detail->id)->firstOrFail();
        $this->actingAs($bendahara)
            ->get(route('slip-gaji.pdf', $slip))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $bukuBesar = $this->actingAs($kepalaSekolah)
            ->get(route('buku-besar.index', [
                'akun_id' => $akunKas->id,
                'dari' => $dari,
                'sampai' => $sampai,
            ]))
            ->assertOk();
        $barisKas = $bukuBesar->viewData('baris');
        $this->assertTrue($barisKas->contains(
            fn ($baris) => $baris->jurnal->referensi_tipe === KasMasuk::class
                && (int) $baris->jurnal->referensi_id === (int) $kasMasuk->id
        ));
        $this->assertTrue($barisKas->contains(
            fn ($baris) => $baris->jurnal->referensi_tipe === KasKeluar::class
                && (int) $baris->jurnal->referensi_id === (int) $kasKeluar->id
        ));

        $laporan = $this->get(route('laporan-keuangan.index', ['dari' => $dari, 'sampai' => $sampai]))
            ->assertOk()
            ->assertViewHas('kasMasuk', $kasMasukSebelum + 20000000)
            ->assertViewHas('kasKeluar', $kasKeluarSebelum + 4300000)
            ->assertViewHas('saldoKas', ($kasMasukSebelum + 20000000) - ($kasKeluarSebelum + 4300000));

        $saldoDashboard = (float) KasMasuk::whereNull('dibatalkan_pada')->sum('nominal')
            - (float) KasKeluar::sum('nominal');
        $this->actingAs($bendahara)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('saldoKas', $saldoDashboard);

        $this->assertNotNull($laporan->viewData('saldoPerAkun')->firstWhere('kode', '1001'));
    }

    public function test_data_awal_bos_dan_donatur_membuat_kas_jurnal_dan_buku_besar(): void
    {
        $akunKas = Akun::where('kode', '1001')->firstOrFail();
        $kepalaSekolah = User::where('email', 'kepala@slbminibakti.sch.id')->firstOrFail();

        foreach ([
            'Dana BOS' => '4002',
            'Donatur' => '4003',
        ] as $jenis => $kodePendapatan) {
            $sumberDana = SumberDana::where('jenis', $jenis)->firstOrFail();
            $kasMasuk = KasMasuk::where('sumber_dana_id', $sumberDana->id)->firstOrFail();
            $akunPendapatan = Akun::where('kode', $kodePendapatan)->firstOrFail();
            $jurnal = JurnalUmum::where('referensi_tipe', KasMasuk::class)
                ->where('referensi_id', $kasMasuk->id)
                ->with('detail')
                ->firstOrFail();

            $this->assertSame((float) $sumberDana->nominal, (float) $kasMasuk->nominal);
            $this->assertSame((float) $kasMasuk->nominal, (float) $jurnal->detail->firstWhere('akun_id', $akunKas->id)->debit);
            $this->assertSame(
                (float) $kasMasuk->nominal,
                (float) $jurnal->detail->firstWhere('akun_id', $akunPendapatan->id)->kredit
            );

            $barisBukuBesar = $this->actingAs($kepalaSekolah)
                ->get(route('buku-besar.index', ['akun_id' => $akunKas->id]))
                ->assertOk()
                ->viewData('baris');
            $this->assertTrue($barisBukuBesar->contains(
                fn ($baris) => $baris->jurnal->referensi_tipe === KasMasuk::class
                    && (int) $baris->jurnal->referensi_id === (int) $kasMasuk->id
            ));
        }

        $this->seed(DataAwalSeeder::class);
        $this->assertSame(
            1,
            KasMasuk::where('sumber_dana_id', SumberDana::where('jenis', 'Dana BOS')->value('id'))->count()
        );
        $this->assertSame(
            1,
            KasMasuk::where('sumber_dana_id', SumberDana::where('jenis', 'Donatur')->value('id'))->count()
        );
    }
}
