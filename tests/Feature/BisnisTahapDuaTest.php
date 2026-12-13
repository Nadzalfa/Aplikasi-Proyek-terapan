<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\DetailPenggajian;
use App\Models\JurnalUmum;
use App\Models\KasKeluar;
use App\Models\KasMasuk;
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
            'tanggal' => '2026-11-29',
            'nominal' => 1,
            'keterangan' => 'Pembayaran SPP November',
        ]);

        $this->assertSame('KM-000001', $kasMasuk->nomor_transaksi);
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
        $this->assertSame('KM-000002', $kasMasukBerikutnya->nomor_transaksi);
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
            ['FILTER-KK-NOV-2026', '2026-11-25'],
            ['FILTER-KK-DEC-2026', '2026-12-25'],
            ['FILTER-KK-NOV-2025', '2025-11-25'],
        ] as [$nomor, $tanggal]) {
            KasKeluar::create([
                'nomor_transaksi' => $nomor,
                'jenis_pengeluaran' => 'Biaya Renovasi',
                'tanggal' => $tanggal,
                'nominal' => 50000,
                'keterangan' => 'Transaksi filter kas keluar',
                'dibuat_oleh' => $admin->id,
            ]);
        }

        $this->get('/kas-masuk?tanggal=2026-11-25')
            ->assertOk()
            ->assertSee('FILTER-KM-NOV-2026')
            ->assertDontSee('FILTER-KM-DEC-2026')
            ->assertDontSee('FILTER-KM-NOV-2025');
        $this->get('/kas-masuk?tanggal=2026-12-25')
            ->assertOk()
            ->assertSee('FILTER-KM-DEC-2026')
            ->assertDontSee('FILTER-KM-NOV-2026');

        $this->get('/kas-keluar?tanggal=2026-11-25')
            ->assertOk()
            ->assertSee('FILTER-KK-NOV-2026')
            ->assertDontSee('FILTER-KK-DEC-2026')
            ->assertDontSee('FILTER-KK-NOV-2025');
        $this->get('/kas-keluar?tanggal=2026-12-25')
            ->assertOk()
            ->assertSee('FILTER-KK-DEC-2026')
            ->assertDontSee('FILTER-KK-NOV-2026');
    }

    public function test_pengeluaran_perlengkapan_renovasi_dan_pemeliharaan_membentuk_jurnal(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $pimpinan = User::where('email', 'kepala@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin);

        app(KasMasukService::class)->simpan([
            'jenis_sumber' => 'Dana BOS',
            'sumber_dana_id' => SumberDana::where('jenis', 'Dana BOS')->firstOrFail()->id,
            'tanggal' => '2026-12-04',
            'nominal' => 200000,
            'keterangan' => 'Dana untuk pengeluaran',
        ]);

        foreach ([
            'Pembelian Perlengkapan' => ['5002', 'Beban Perlengkapan'],
            'Biaya Renovasi' => ['5003', 'Biaya Renovasi'],
            'Biaya Pemeliharaan' => ['5004', 'Biaya Pemeliharaan'],
        ] as $jenis => [$kodeAkun, $namaAkun]) {
            $this->actingAs($admin);
            $saldoSebelumPengajuan = app(PembayaranPenggajianService::class)->hitungSaldoKas();
            $payload = [
                'jenis_pengeluaran' => $jenis,
                'tanggal' => '2026-12-04',
                'nominal' => 50000,
                'keterangan' => 'Transaksi ' . $jenis,
            ];
            if ($jenis === 'Pembelian Perlengkapan') {
                $payload = array_merge($payload, [
                    'metode_pembayaran' => 'Cash',
                    'nama_toko' => 'Toko Alat Tulis',
                    'nama_perlengkapan' => 'Kertas',
                    'jumlah' => 2,
                    'satuan' => 'rim',
                    'harga_satuan' => 25000,
                ]);
                unset($payload['nominal']);
            } elseif ($jenis === 'Biaya Renovasi') {
                $payload = array_merge($payload, [
                    'nama_penerima' => 'Kontraktor Renovasi',
                    'jenis_renovasi' => 'Perbaikan ruang kelas',
                    'deskripsi_pekerjaan' => 'Mengecat dan memperbaiki dinding kelas.',
                ]);
            } elseif ($jenis === 'Biaya Pemeliharaan') {
                $payload = array_merge($payload, [
                    'nama_penerima' => 'Teknisi Pemeliharaan',
                    'nama_aset' => 'AC ruang kelas',
                    'jenis_pemeliharaan' => 'Perawatan',
                    'deskripsi_pemeliharaan' => 'Membersihkan filter dan memeriksa pendingin.',
                ]);
            }
            $this->post(route('kas-keluar.store'), $payload)->assertRedirect();

            $transaksi = KasKeluar::where('jenis_pengeluaran', $jenis)->firstOrFail();
            $nomorUrut = match ($jenis) {
                'Pembelian Perlengkapan' => 1,
                'Biaya Renovasi' => 2,
                'Biaya Pemeliharaan' => 3,
            };
            $this->assertSame('KK-' . str_pad((string) $nomorUrut, 6, '0', STR_PAD_LEFT), $transaksi->nomor_transaksi);
            $this->assertNull($transaksi->periode_penggajian_id);
            if ($jenis === 'Pembelian Perlengkapan') {
                $this->assertSame(KasKeluar::STATUS_DISETUJUI, $transaksi->status);
                $this->assertSame($saldoSebelumPengajuan - 50000, app(PembayaranPenggajianService::class)->hitungSaldoKas());
                $this->assertDatabaseHas('jurnal_umum', [
                    'referensi_tipe' => KasKeluar::class,
                    'referensi_id' => $transaksi->id,
                ]);
                $this->actingAs($pimpinan)
                    ->get(route('persetujuan-pengeluaran.index', ['jenis_pengeluaran' => $jenis]))
                    ->assertNotFound();
                $this->post(route('persetujuan-pengeluaran.proses', $transaksi), [
                    'keputusan' => 'setujui',
                ])->assertRedirect()->assertSessionHasErrors();
            } else {
                $this->assertSame(KasKeluar::STATUS_MENUNGGU_PERSETUJUAN, $transaksi->status);
                $this->assertSame($saldoSebelumPengajuan, app(PembayaranPenggajianService::class)->hitungSaldoKas());
                $this->assertFalse(JurnalUmum::where('referensi_tipe', KasKeluar::class)
                    ->where('referensi_id', $transaksi->id)->exists());
                $this->actingAs($pimpinan)
                    ->get(route('persetujuan-pengeluaran.index', ['jenis_pengeluaran' => $jenis]))
                    ->assertOk()
                    ->assertSee('Persetujuan ' . $jenis)
                    ->assertSee($transaksi->nomor_transaksi);
                $this->post(route('persetujuan-pengeluaran.proses', $transaksi), [
                    'keputusan' => 'setujui',
                ])->assertRedirect()->assertSessionHasNoErrors();
                if (in_array($jenis, ['Biaya Renovasi', 'Biaya Pemeliharaan'], true)) {
                    $transaksi->refresh();
                    $this->assertSame(KasKeluar::STATUS_MENUNGGU_PEMBAYARAN, $transaksi->status);
                    $this->assertSame($saldoSebelumPengajuan, app(PembayaranPenggajianService::class)->hitungSaldoKas());
                    $this->assertFalse(JurnalUmum::where('referensi_tipe', KasKeluar::class)
                        ->where('referensi_id', $transaksi->id)->exists());

                    $namaRuteBayar = $jenis === 'Biaya Renovasi'
                        ? 'kas-keluar.bayar-renovasi'
                        : 'kas-keluar.bayar-pemeliharaan';
                    $this->actingAs($admin)
                        ->post(route($namaRuteBayar, $transaksi), ['metode_pembayaran' => 'Cash'])
                        ->assertRedirect()->assertSessionHasNoErrors();
                }
            }
            $transaksi->refresh();
            $this->assertSame(KasKeluar::STATUS_DISETUJUI, $transaksi->status);

            $jurnal = JurnalUmum::where('referensi_tipe', KasKeluar::class)
                ->where('referensi_id', $transaksi->id)
                ->firstOrFail();
            $akunBeban = Akun::where('kode', $kodeAkun)->firstOrFail();
            $akunKas = Akun::where('kode', '1001')->firstOrFail();
            $this->assertSame(50000.0, (float) $jurnal->detail->firstWhere('akun_id', $akunBeban->id)->debit);
            $this->assertSame(50000.0, (float) $jurnal->detail->firstWhere('akun_id', $akunKas->id)->kredit);

            $daftarTransaksi = $this->get(route('kas-keluar.index', ['jenis_pengeluaran' => $jenis]))
                ->assertOk()
                ->assertSee($jenis)
                ->assertSee('class="currency"', false);
            if (in_array($jenis, ['Biaya Renovasi', 'Biaya Pemeliharaan'], true)) {
                $daftarTransaksi->assertDontSee('<th>Akun Beban</th>', false);
            } else {
                $daftarTransaksi->assertSee($kodeAkun . ' - ' . $namaAkun);
            }
            $this->get(route('kas-keluar.show', $transaksi))
                ->assertOk()
                ->assertSee($kodeAkun . ' - ' . $namaAkun);
        }

        $this->assertSame(50000.0, app(PembayaranPenggajianService::class)->hitungSaldoKas());

        $this->actingAs($admin);
        $this->post(route('kas-keluar.store'), [
            'jenis_pengeluaran' => 'Biaya Renovasi',
            'tanggal' => '2026-12-04',
            'nominal' => 50001,
            'nama_penerima' => 'Kontraktor Renovasi',
            'jenis_renovasi' => 'Perbaikan ruang kelas',
            'deskripsi_pekerjaan' => 'Pekerjaan melebihi saldo kas.',
            'keterangan' => 'Melebihi saldo tersedia',
        ])->assertSessionHasErrors('nominal');

        $this->post(route('kas-keluar.store'), [
            'jenis_pengeluaran' => 'Biaya Penggajian',
            'tanggal' => '2026-12-04',
            'nominal' => 10000,
            'keterangan' => 'Gaji manual tidak diperbolehkan',
        ])->assertSessionHasErrors('jenis_pengeluaran');

        $this->assertDatabaseCount('kas_keluar', 3);
        $this->assertDatabaseHas('log_aktivitas', [
            'aksi' => 'MENGAJUKAN',
            'entitas' => 'Kas Keluar',
        ]);
    }

    public function test_pengeluaran_yang_ditolak_tidak_dicatat_dan_dapat_diajukan_ulang(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $pimpinan = User::where('email', 'kepala@slbminibakti.sch.id')->firstOrFail();
        $sumberDana = SumberDana::where('jenis', 'Dana BOS')->firstOrFail();
        $this->actingAs($admin);
        app(KasMasukService::class)->simpan([
            'jenis_sumber' => 'Dana BOS',
            'sumber_dana_id' => $sumberDana->id,
            'tanggal' => '2026-12-04',
            'nominal' => 100000,
            'keterangan' => 'Dana untuk biaya renovasi',
        ]);
        $saldoAwal = app(PembayaranPenggajianService::class)->hitungSaldoKas();
        $payload = [
            'jenis_pengeluaran' => 'Biaya Renovasi',
            'tanggal' => '2026-12-04',
            'nama_penerima' => 'Kontraktor Renovasi',
            'jenis_renovasi' => 'Perbaikan ruang kelas',
            'deskripsi_pekerjaan' => 'Mengecat dinding kelas.',
            'nominal' => 50000,
            'keterangan' => 'Perbaikan ruang kelas',
        ];

        $this->post(route('kas-keluar.store'), $payload)->assertRedirect();
        $pengeluaran = KasKeluar::where('jenis_pengeluaran', 'Biaya Renovasi')->firstOrFail();
        $this->actingAs($pimpinan)
            ->post(route('persetujuan-pengeluaran.proses', $pengeluaran), [
                'keputusan' => 'tolak',
                'alasan_penolakan' => 'Rincian pekerjaan belum lengkap.',
            ])
            ->assertRedirect();

        $pengeluaran->refresh();
        $this->assertSame(KasKeluar::STATUS_DITOLAK, $pengeluaran->status);
        $this->assertFalse(JurnalUmum::where('referensi_tipe', KasKeluar::class)
            ->where('referensi_id', $pengeluaran->id)->exists());
        $this->assertSame($saldoAwal, app(PembayaranPenggajianService::class)->hitungSaldoKas());

        $this->actingAs($admin)
            ->get(route('kas-keluar.edit', $pengeluaran))
            ->assertOk()
            ->assertSee('Rincian pekerjaan belum lengkap.')
            ->assertSee('Simpan & Ajukan Ulang');
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee($pengeluaran->nomor_transaksi)
            ->assertSee('Perbaiki & Ajukan Ulang');
        $this->get(route('kas-keluar.index', ['jenis_pengeluaran' => 'Biaya Renovasi']))
            ->assertOk()
            ->assertSee($pengeluaran->nomor_transaksi)
            ->assertSee('Perbaiki & Ajukan Ulang');

        $payload['deskripsi_pekerjaan'] = 'Mengecat dan memperbaiki dinding kelas sesuai rincian.';
        $payload['keterangan'] = 'Rincian pekerjaan telah dilengkapi';
        $this->put(route('kas-keluar.update', $pengeluaran), $payload)->assertRedirect();

        $pengeluaran->refresh();
        $this->assertSame(KasKeluar::STATUS_MENUNGGU_PERSETUJUAN, $pengeluaran->status);
        $this->assertNull($pengeluaran->alasan_penolakan);
        $this->assertNull($pengeluaran->diproses_oleh);
        $this->assertSame('Rincian pekerjaan telah dilengkapi', $pengeluaran->keterangan);
        $this->assertSame(1, KasKeluar::where('jenis_pengeluaran', 'Biaya Renovasi')->count());
        $this->assertSame($saldoAwal, app(PembayaranPenggajianService::class)->hitungSaldoKas());

        $this->actingAs($pimpinan)
            ->get(route('persetujuan-pengeluaran.index', ['jenis_pengeluaran' => 'Biaya Renovasi']))
            ->assertOk()
            ->assertSee($pengeluaran->nomor_transaksi);
    }

    public function test_pimpinan_dapat_menyetujui_gaji_terpilih_atau_semuanya_sekaligus(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $pimpinan = User::where('email', 'kepala@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin);
        $periode = app(PenggajianService::class)->buatPeriode('11', '2026');
        $detail = $periode->detail()->orderBy('id')->get();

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
        $this->assertSame('Menunggu Persetujuan', $detail->last()->fresh()->status);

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

        $this->actingAs($pimpinan)
            ->post(route('persetujuan-penggajian.bulk'), ['semua' => 1])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->actingAs($admin)
            ->get(route('pembayaran-penggajian.index'))
            ->assertOk()
            ->assertSee('Bayar Pilihan')
            ->assertSee('Bayar Semua')
            ->assertSee('select-all-approved')
            ->assertSee('name="metode_pembayaran"', false)
            ->assertSee('value="Transfer"', false)
            ->assertSee('name="bukti_pembayaran"', false);
        $this->from(route('pembayaran-penggajian.index'))
            ->post(route('pembayaran-penggajian.bulk'), [
            'detail_penggajian_ids' => [$detail->first()->id],
            'metode_pembayaran' => 'Transfer',
        ])
            ->assertRedirect(route('pembayaran-penggajian.index'))
            ->assertSessionHasErrors('bukti_pembayaran');
        $this->post(route('pembayaran-penggajian.bulk'), [
            'detail_penggajian_ids' => [$detail->first()->id],
            'metode_pembayaran' => 'Transfer',
            'bukti_pembayaran' => UploadedFile::fake()->create('bukti-batch.pdf', 100, 'application/pdf'),
        ])->assertRedirect()->assertSessionHasNoErrors();
        $kasKeluarTransfer = KasKeluar::where('detail_penggajian_id', $detail->first()->id)->firstOrFail();
        $this->assertSame('Transfer', $kasKeluarTransfer->metode_pembayaran);
        Storage::disk('local')->assertExists($kasKeluarTransfer->bukti_pembayaran);
        $this->post(route('pembayaran-penggajian.bulk'), ['semua' => 1, 'metode_pembayaran' => 'Cash'])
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

        $this->from(route('pembayaran-penggajian.index'))
            ->post(route('pembayaran-penggajian.konfirmasi', $detail), [
                'metode_pembayaran' => 'Transfer',
            ])
            ->assertRedirect(route('pembayaran-penggajian.index'))
            ->assertSessionHasErrors('bukti_pembayaran');
        $this->post(route('pembayaran-penggajian.konfirmasi', $detail), [
            'metode_pembayaran' => 'Transfer',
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

        $this->actingAs($pimpinan)
            ->post(route('persetujuan-penggajian.bulk'), ['semua' => 1])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->actingAs($admin)
            ->post(route('pembayaran-penggajian.bulk'), ['semua' => 1, 'metode_pembayaran' => 'Cash'])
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

        $sudahResponse = $this->get(route('pembayaran-penggajian.index', ['status_pembayaran' => 'sudah_dibayarkan']))
            ->assertOk();
        $sudahSection = explode('<h2>Riwayat Penggajian</h2>', $sudahResponse->getContent(), 2)[1];
        $this->assertStringContainsString($sudahDibayarkan->pegawai->nama, $sudahSection);
        $this->assertStringNotContainsString($belumDibayarkan->pegawai->nama, $sudahSection);

        $belumResponse = $this->get(route('pembayaran-penggajian.index', ['status_pembayaran' => 'belum_dibayarkan']))
            ->assertOk();
        $belumSection = explode('<h2>Riwayat Penggajian</h2>', $belumResponse->getContent(), 2)[1];
        $this->assertStringContainsString($belumDibayarkan->pegawai->nama, $belumSection);
        $this->assertStringNotContainsString($sudahDibayarkan->pegawai->nama, $belumSection);
        $this->get(route('penggajian.detail.show', $sudahDibayarkan))
            ->assertOk()
            ->assertSee($sudahDibayarkan->pegawai->nama)
            ->assertSee($periode->bulan . '/' . $periode->tahun)
            ->assertSee('Total Penghasilan')
            ->assertDontSee('Gaji Pokok')
            ->assertDontSee('Tunjangan Transportasi')
            ->assertDontSee($belumDibayarkan->pegawai->nama);
        $this->get(route('penggajian.show', $periode))
            ->assertOk()
            ->assertSee('<th>Total Penghasilan</th>', false)
            ->assertDontSee('<th>Gaji Pokok</th>', false)
            ->assertDontSee('<th>Transportasi</th>', false);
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
        $this->assertStringContainsString('11/2025', $sectionTahunLama);
        $this->assertStringNotContainsString('11/2026', $sectionTahunLama);
        $this->assertStringContainsString('Draft', $sectionTahunLama);

        $riwayatSudahDibayar = $this->get(route('penggajian.index', [
            'status_pembayaran' => 'sudah_dibayarkan',
        ]))->assertOk();
        $sectionSudahDibayar = explode('<h2>Riwayat Penggajian</h2>', $riwayatSudahDibayar->getContent(), 2)[1];
        $this->assertStringContainsString($sudahDibayarkan->pegawai->nama, $sectionSudahDibayar);
        $this->assertStringNotContainsString($belumDibayarkan->pegawai->nama, $sectionSudahDibayar);
        $this->actingAs(User::where('email', 'kepala@slbminibakti.sch.id')->firstOrFail())
            ->get(route('kas-keluar.index', [
                'jenis_pengeluaran' => 'Biaya Penggajian',
                'status_pembayaran' => 'sudah_dibayarkan',
            ]))
            ->assertOk()
            ->assertSee('<h2>Riwayat Penggajian</h2>', false)
            ->assertSee($sudahDibayarkan->pegawai->nama)
            ->assertDontSee($belumDibayarkan->pegawai->nama);
    }

    public function test_generate_dan_pembayaran_penggajian_membentuk_kas_keluar_dan_slip(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin);
        $this->get(route('penggajian.create'))
            ->assertOk()
            ->assertSee('<select name="tahun"', false)
            ->assertSee('<option value="' . now()->year . '" selected>', false)
            ->assertDontSee('<input name="tahun"', false);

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
        $this->assertSame('Menunggu Persetujuan', $periode->detail()->where('id', '!=', $detail->id)->firstOrFail()->status);
        $this->assertDatabaseCount('kas_keluar', 1);
        $this->assertDatabaseCount('slip_gaji', 1);
        $this->assertDatabaseHas('kas_keluar', [
            'detail_penggajian_id' => $detail->id,
            'jenis_pengeluaran' => 'Biaya Penggajian',
            'nominal' => $detail->total_gaji,
        ]);
        $this->assertSame('KK-000001', $detail->kasKeluar->nomor_transaksi);

        $detailLain = $periode->detail()->where('id', '!=', $detail->id)->firstOrFail();
        $detailLain->update(['status' => 'Disetujui']);
        $dibayarLain = app(PembayaranPenggajianService::class)->bayar($detailLain, ['metode_pembayaran' => 'Cash']);
        $this->assertSame('Dibayarkan', $dibayarLain->status);
        $this->assertSame('KK-000002', $detailLain->kasKeluar->nomor_transaksi);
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

    public function test_pembayaran_ditolak_bila_saldo_tidak_cukup(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin);
        $periode = app(PenggajianService::class)->buatPeriode('11', '2026');
        $detail = $periode->detail()->firstOrFail();
        $detail->update(['status' => 'Disetujui']);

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
        $this->assertSame('Menunggu Persetujuan', $detail->status);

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
            ->assertDontSee('Bayar')
            ->assertSee('625.000');
        $this->get(route('kas-masuk.index', ['jenis_sumber' => 'SPP', 'jenjang' => $siswa->jenjang]))
            ->assertOk()
            ->assertSee('625.000');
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
            ->assertSee('Pembayaran SPP siswa ini untuk bulan tersebut sudah tercatat.');
        $this->assertSame(1, KasMasuk::where('jenis_sumber', 'SPP')->where('siswa_id', $siswa->id)->count());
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
            ->assertSee('onchange="this.form.submit()"', false)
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
            ->assertDontSee('Bayar');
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

    public function test_spp_ditolak_setelah_masa_aktif_siswa_berakhir(): void
    {
        $this->travelTo(Carbon::parse('2026-12-06'));
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $siswa = Siswa::firstOrFail();
        $siswa->update(['periode_selesai' => '2026-12-05']);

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
        $this->assertSame(1, KasMasuk::where('sumber_dana_id', $sumberDana->id)->count());
    }

    public function test_transaksi_kas_keluar_identik_ditolak_tetapi_transaksi_lain_tanggal_sama_diperbolehkan(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $sumberDana = SumberDana::where('jenis', 'Dana BOS')->firstOrFail();
        $this->actingAs($admin);
        app(KasMasukService::class)->simpan([
            'jenis_sumber' => 'Dana BOS',
            'sumber_dana_id' => $sumberDana->id,
            'tanggal' => '2026-12-04',
            'nominal' => 200000,
            'metode_pembayaran' => 'Cash',
            'keterangan' => 'Dana untuk pengeluaran berulang',
        ]);
        $payload = [
            'jenis_pengeluaran' => 'Pembelian Perlengkapan',
            'tanggal' => '2026-12-04',
            'nominal' => 50000,
            'keterangan' => 'Pembelian alat tulis',
            'nama_toko' => 'Toko Alat Tulis',
            'nama_perlengkapan' => 'Pulpen',
            'jumlah' => 10,
            'satuan' => 'pcs',
            'harga_satuan' => 5000,
            'metode_pembayaran' => 'Cash',
        ];
        unset($payload['nominal']);

        $this->post(route('kas-keluar.store'), $payload)->assertRedirect();
        $this->from(route('kas-keluar.create'))
            ->post(route('kas-keluar.store'), $payload)
            ->assertRedirect(route('kas-keluar.create'))
            ->assertSessionHasErrors('nominal');
        $this->get(route('kas-keluar.create'))
            ->assertSee('Transaksi kas keluar yang sama pada tanggal tersebut sudah tercatat.');

        $this->post(route('kas-keluar.store'), array_merge($payload, ['keterangan' => 'Pembelian alat tulis kelas lain']))
            ->assertRedirect();
        $this->assertSame(2, KasKeluar::where('jenis_pengeluaran', 'Pembelian Perlengkapan')->count());
    }

    public function test_pembelian_cash_tidak_menggunakan_bukti_transaksi_dan_transfer_tetap_wajib_bukti(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $sumberDana = SumberDana::where('jenis', 'Dana BOS')->firstOrFail();
        Storage::fake('local');
        $this->actingAs($admin);
        app(KasMasukService::class)->simpan([
            'jenis_sumber' => 'Dana BOS',
            'sumber_dana_id' => $sumberDana->id,
            'tanggal' => '2026-12-04',
            'nominal' => 100000,
            'keterangan' => 'Dana untuk pembelian perlengkapan',
        ]);

        $formPembelian = $this->get(route('kas-keluar.create', ['jenis_pengeluaran' => 'Pembelian Perlengkapan']))
            ->assertOk()
            ->assertSee('Form Pembelian Perlengkapan')
            ->assertSee('Nomor Transaksi')
            ->assertSee('Nama Toko/Pemasok')
            ->assertSee('Nama Perlengkapan')
            ->assertSee('Jumlah')
            ->assertSee('Satuan')
            ->assertSee('Harga Satuan')
            ->assertSee('Total Pembelian')
            ->assertSee('Tambah Barang')
            ->assertSee('Bukti Transfer')
            ->assertDontSee('Bukti Transaksi (opsional)')
            ->assertSee('name="nomor_transaksi"', false)
            ->assertSee('inputmode="decimal"', false)
            ->assertSee('items[', false)
            ->assertSee('enctype="multipart/form-data"', false);

        $dataPembelian = [
            'jenis_pengeluaran' => 'Pembelian Perlengkapan',
            'nomor_transaksi' => $formPembelian->viewData('nomorTransaksi'),
            'tanggal' => '2026-12-04',
            'nama_toko' => 'Toko Alat Tulis',
            'items' => [
                [
                    'nama_perlengkapan' => 'Kertas A4',
                    'jumlah' => 3,
                    'satuan' => 'rim',
                    'harga_satuan' => 12500,
                ],
                [
                    'nama_perlengkapan' => 'Pulpen',
                    'jumlah' => 4,
                    'satuan' => 'pcs',
                    'harga_satuan' => 2500,
                ],
            ],
            'metode_pembayaran' => 'Cash',
            'keterangan' => 'Perlengkapan kantor',
        ];
        $pembelianPecahan = $dataPembelian;
        $pembelianPecahan['items'][0]['jumlah'] = 1.5;
        $this->from(route('kas-keluar.create', ['jenis_pengeluaran' => 'Pembelian Perlengkapan']))
            ->post(route('kas-keluar.store'), $pembelianPecahan)
            ->assertRedirect(route('kas-keluar.create', ['jenis_pengeluaran' => 'Pembelian Perlengkapan']))
            ->assertSessionHasErrors('items.0.jumlah');
        $this->from(route('kas-keluar.create', ['jenis_pengeluaran' => 'Pembelian Perlengkapan']))
            ->post(route('kas-keluar.store'), [
                ...$dataPembelian,
                'bukti_transaksi' => UploadedFile::fake()->create('nota.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('kas-keluar.create', ['jenis_pengeluaran' => 'Pembelian Perlengkapan']))
            ->assertSessionHasErrors('bukti_transaksi');
        $this->post(route('kas-keluar.store'), $dataPembelian)
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $kasKeluar = KasKeluar::where('jenis_pengeluaran', 'Pembelian Perlengkapan')->firstOrFail();
        $this->assertSame(47500.0, (float) $kasKeluar->nominal);
        $this->assertSame('KK-000001', $formPembelian->viewData('nomorTransaksi'));
        $this->assertSame('Toko Alat Tulis', $kasKeluar->nama_toko);
        $this->assertSame('Kertas A4', $kasKeluar->nama_perlengkapan);
        $this->assertSame($formPembelian->viewData('nomorTransaksi'), $kasKeluar->nomor_transaksi);
        $this->assertSame(3, $kasKeluar->jumlah);
        $this->assertSame(KasKeluar::STATUS_DISETUJUI, $kasKeluar->status);
        $this->assertCount(2, $kasKeluar->rincianPembelian);
        $this->assertSame(3, $kasKeluar->rincianPembelian->first()->jumlah);
        $this->assertDatabaseHas('jurnal_umum', [
            'referensi_tipe' => KasKeluar::class,
            'referensi_id' => $kasKeluar->id,
        ]);
        $this->assertNull($kasKeluar->bukti_transaksi);

        $transfer = [
            'jenis_pengeluaran' => 'Pembelian Perlengkapan',
            'tanggal' => '2026-12-05',
            'nama_toko' => 'Toko Transfer',
            'nama_perlengkapan' => 'Map',
            'jumlah' => 1,
            'satuan' => 'pcs',
            'harga_satuan' => 5000,
            'metode_pembayaran' => 'Transfer',
            'keterangan' => 'Pembelian melalui transfer',
        ];
        $this->from(route('kas-keluar.create', ['jenis_pengeluaran' => 'Pembelian Perlengkapan']))
            ->post(route('kas-keluar.store'), $transfer)
            ->assertRedirect(route('kas-keluar.create', ['jenis_pengeluaran' => 'Pembelian Perlengkapan']))
            ->assertSessionHasErrors('bukti_transaksi');

        $transfer['bukti_transaksi'] = UploadedFile::fake()->create('bukti-transfer.pdf', 100, 'application/pdf');
        $this->post(route('kas-keluar.store'), $transfer)->assertRedirect()->assertSessionHasNoErrors();
        $pembelianTransfer = KasKeluar::where('nama_toko', 'Toko Transfer')->firstOrFail();
        $this->assertSame('Transfer', $pembelianTransfer->metode_pembayaran);
        $this->assertSame(KasKeluar::STATUS_DISETUJUI, $pembelianTransfer->status);
        Storage::disk('local')->assertExists($pembelianTransfer->bukti_transaksi);

        $pimpinan = User::where('email', 'kepala@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($pimpinan)
            ->post(route('persetujuan-pengeluaran.proses', $kasKeluar), ['keputusan' => 'setujui'])
            ->assertRedirect()->assertSessionHasErrors();
        $kasKeluar->refresh();

        $this->actingAs($admin);
        $this->get(route('kas-keluar.index', ['jenis_pengeluaran' => 'Pembelian Perlengkapan']))
            ->assertOk()
            ->assertSee('<h1>Pembelian Perlengkapan</h1>', false)
            ->assertSee('<th>Rincian Barang</th>', false)
            ->assertSee('<th>Harga Satuan</th>', false)
            ->assertSee('rowspan="2"', false)
            ->assertSee('Tambah Pembelian')
            ->assertSee(route('kas-keluar.create', ['jenis_pengeluaran' => 'Pembelian Perlengkapan']), false)
            ->assertSee('Toko Alat Tulis')
            ->assertSee('Kertas A4')
            ->assertSee('Pulpen')
            ->assertDontSee('<th>Status</th>', false);
        $this->get(route('kas-keluar.show', $kasKeluar))
            ->assertOk()
            ->assertSee('Kertas A4')
            ->assertSee('Pulpen')
            ->assertDontSee('<th>Status</th>', false)
            ->assertDontSee('Unduh bukti transaksi')
            ->assertDontSee(route('kas-keluar.bukti', $kasKeluar), false);
        $this->get(route('kas-keluar.bukti', $kasKeluar))
            ->assertNotFound();
        $this->get(route('kas-keluar.show', $pembelianTransfer))
            ->assertOk()
            ->assertSee('Bukti Transfer')
            ->assertSee(route('kas-keluar.bukti', $pembelianTransfer), false);
    }

    public function test_biaya_renovasi_menyimpan_detail_tanpa_bukti_transaksi_dengan_riwayat_terpadu(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $sumberDana = SumberDana::where('jenis', 'Dana BOS')->firstOrFail();
        Storage::fake('local');
        $this->actingAs($admin);
        app(KasMasukService::class)->simpan([
            'jenis_sumber' => 'Dana BOS',
            'sumber_dana_id' => $sumberDana->id,
            'tanggal' => '2026-12-04',
            'nominal' => 300000,
            'keterangan' => 'Dana renovasi ruang kelas',
        ]);

        $formRenovasi = $this->get(route('kas-keluar.create', ['jenis_pengeluaran' => 'Biaya Renovasi']))
            ->assertOk()
            ->assertSee('Form Biaya Renovasi')
            ->assertSee('Nomor Transaksi')
            ->assertSee('Tanggal Renovasi')
            ->assertSee('name="nomor_transaksi"', false)
            ->assertSee('Nama Penerima')
            ->assertSee('Jenis Renovasi')
            ->assertSee('Deskripsi Pekerjaan')
            ->assertSee('Nominal Biaya')
            ->assertSee('Tambah Pekerjaan')
            ->assertSee('Keterangan');
        $bagianFormRenovasi = explode("jenis === 'Biaya Renovasi'", $formRenovasi->getContent(), 2);
        $bagianFormRenovasi = explode("jenis === 'Biaya Pemeliharaan'", $bagianFormRenovasi[1], 2);
        $this->assertStringNotContainsString('bukti_transaksi', $bagianFormRenovasi[0]);

        $dataRenovasi = [
            'jenis_pengeluaran' => 'Biaya Renovasi',
            'nomor_transaksi' => $formRenovasi->viewData('nomorTransaksi'),
            'tanggal' => '2026-12-04',
            'nama_penerima' => 'CV Bangun Jaya',
            'items_renovasi' => [
                [
                    'jenis_renovasi' => 'Renovasi toilet',
                    'deskripsi_pekerjaan' => 'Mengganti keramik dan memperbaiki saluran air.',
                    'nominal' => 250000,
                ],
                [
                    'jenis_renovasi' => 'Perbaikan aula',
                    'deskripsi_pekerjaan' => 'Memperbaiki plafon aula.',
                    'nominal' => 50000,
                ],
            ],
            'keterangan' => 'Pembayaran tahap pertama',
        ];
        $this->from(route('kas-keluar.create', ['jenis_pengeluaran' => 'Biaya Renovasi']))
            ->post(route('kas-keluar.store'), [
                ...$dataRenovasi,
                'bukti_transaksi' => UploadedFile::fake()->create('kwitansi.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('kas-keluar.create', ['jenis_pengeluaran' => 'Biaya Renovasi']))
            ->assertSessionHasErrors('bukti_transaksi');
        $this->post(route('kas-keluar.store'), $dataRenovasi)
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $kasKeluar = KasKeluar::where('jenis_pengeluaran', 'Biaya Renovasi')->firstOrFail();
        $this->assertSame('CV Bangun Jaya', $kasKeluar->nama_penerima);
        $this->assertSame('Renovasi toilet', $kasKeluar->jenis_renovasi);
        $this->assertSame('Mengganti keramik dan memperbaiki saluran air.', $kasKeluar->deskripsi_pekerjaan);
        $this->assertSame(300000.0, (float) $kasKeluar->nominal);
        $this->assertCount(2, $kasKeluar->rincianRenovasi);
        $this->assertSame($formRenovasi->viewData('nomorTransaksi'), $kasKeluar->nomor_transaksi);
        $this->assertNull($kasKeluar->bukti_transaksi);

        $pimpinan = User::where('email', 'kepala@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($pimpinan)
            ->get(route('persetujuan-pengeluaran.index', ['jenis_pengeluaran' => 'Biaya Renovasi']))
            ->assertOk()
            ->assertSee('<th>Tanggal Renovasi</th>', false)
            ->assertDontSee('<th>Bukti</th>', false)
            ->assertDontSee('Nomor Surat Pengajuan')
            ->assertSee('Perbaikan aula')
            ->assertSee('Rp 50.000');
        $this->actingAs($pimpinan)
            ->post(route('persetujuan-pengeluaran.proses', $kasKeluar), ['keputusan' => 'setujui'])
            ->assertRedirect();
        $kasKeluar->refresh();
        $this->assertSame(KasKeluar::STATUS_MENUNGGU_PEMBAYARAN, $kasKeluar->status);
        $this->assertFalse(JurnalUmum::where('referensi_tipe', KasKeluar::class)
            ->where('referensi_id', $kasKeluar->id)->exists());

        $this->actingAs($pimpinan)
            ->get(route('kas-keluar.index', ['jenis_pengeluaran' => 'Biaya Renovasi']))
            ->assertOk()
            ->assertDontSee($kasKeluar->nomor_transaksi);
        $this->actingAs($admin)
            ->get(route('kas-keluar.index', ['jenis_pengeluaran' => 'Biaya Renovasi']))
            ->assertOk()
            ->assertSee('Renovasi Menunggu Pembayaran')
            ->assertSee('Bayar Renovasi')
            ->assertSee(route('kas-keluar.show', $kasKeluar), false)
            ->assertSee('Perbaikan aula');

        $this->actingAs($admin)
            ->from(route('kas-keluar.show', $kasKeluar))
            ->post(route('kas-keluar.bayar-renovasi', $kasKeluar), ['metode_pembayaran' => 'Transfer'])
            ->assertRedirect(route('kas-keluar.show', $kasKeluar))
            ->assertSessionHasErrors('bukti_pembayaran');
        $this->post(route('kas-keluar.bayar-renovasi', $kasKeluar), [
            'metode_pembayaran' => 'Transfer',
            'bukti_pembayaran' => UploadedFile::fake()->create('bukti-transfer-renovasi.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('kas-keluar.show', $kasKeluar))->assertSessionHasNoErrors();
        $kasKeluar->refresh();
        $this->assertSame(KasKeluar::STATUS_DISETUJUI, $kasKeluar->status);
        $this->assertSame('Transfer', $kasKeluar->metode_pembayaran);
        $this->assertSame('2026-12-04', $kasKeluar->tanggal_renovasi->toDateString());
        $this->assertNotNull($kasKeluar->dibayarkan_pada);
        Storage::disk('local')->assertExists($kasKeluar->bukti_pembayaran);

        $laporan = $this->get(route('laporan-keuangan.index', [
            'dari' => '2026-01-01',
            'sampai' => '2026-12-31',
        ]))->assertOk();
        $arusKasRenovasi = collect($laporan->viewData('arusKasKeluar'))->keyBy('label');
        $this->assertTrue($arusKasRenovasi->has('Pembayaran Renovasi toilet'), $arusKasRenovasi->keys()->implode(', '));
        $this->assertSame(250000.0, (float) $arusKasRenovasi['Pembayaran Renovasi toilet']['nominal']);
        $this->assertSame(50000.0, (float) $arusKasRenovasi['Pembayaran Renovasi Perbaikan aula']['nominal']);

        $this->actingAs($pimpinan)
            ->get(route('kas-keluar.index', ['jenis_pengeluaran' => 'Biaya Renovasi']))
            ->assertOk()
            ->assertSee($kasKeluar->nomor_transaksi);

        $this->actingAs($admin);
        $this->get(route('kas-keluar.index', ['jenis_pengeluaran' => 'Biaya Renovasi']))
            ->assertOk()
            ->assertSee('<h1>Biaya Renovasi</h1>', false)
            ->assertSee('<th>Tanggal Renovasi</th>', false)
            ->assertDontSee('<th>Nomor Surat Pengajuan</th>', false)
            ->assertDontSee('<th>Akun Beban</th>', false)
            ->assertDontSee('<th>Bukti Pengajuan</th>', false)
            ->assertSee('Tambah Biaya Renovasi')
            ->assertSee(route('kas-keluar.create', ['jenis_pengeluaran' => 'Biaya Renovasi']), false)
            ->assertSee('CV Bangun Jaya')
            ->assertSee('Renovasi toilet')
            ->assertSee('Mengganti keramik dan memperbaiki saluran air.')
            ->assertSee('Transfer')
            ->assertDontSee('Bayar Renovasi')
            ->assertSee('class="btn btn-secondary" href="' . route('kas-keluar.bukti-pembayaran', $kasKeluar) . '"', false);

        $this->get(route('kas-keluar.show', $kasKeluar))
            ->assertOk()
            ->assertSee('Tanggal Renovasi')
            ->assertDontSee('Nomor Surat Pengajuan')
            ->assertSee('Metode Pembayaran')
            ->assertSee('Bukti Pembayaran')
            ->assertSee('Nominal Biaya')
            ->assertSee('Perbaikan aula')
            ->assertSee('Memperbaiki plafon aula.')
            ->assertSee('class="btn btn-secondary"', false)
            ->assertDontSee('Bukti Pengajuan')
            ->assertDontSee('Unduh bukti pengajuan');
        $this->get(route('kas-keluar.bukti', $kasKeluar))
            ->assertNotFound();
        $this->get(route('kas-keluar.bukti-pembayaran', $kasKeluar))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_pembayaran_biaya_operasional_cash_tidak_memerlukan_bukti_transfer(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin);
        app(KasMasukService::class)->simpan([
            'jenis_sumber' => 'Dana BOS',
            'sumber_dana_id' => SumberDana::where('jenis', 'Dana BOS')->firstOrFail()->id,
            'tanggal' => '2026-12-04',
            'nominal' => 100000,
            'keterangan' => 'Dana untuk pembayaran tunai',
        ]);
        $kasKeluar = KasKeluar::create([
            'nomor_transaksi' => 'KK-CASH-RENOVASI',
            'jenis_pengeluaran' => 'Biaya Renovasi',
            'tanggal' => '2026-12-04',
            'nominal' => 50000,
            'keterangan' => 'Pembayaran renovasi tunai',
            'dibuat_oleh' => $admin->id,
            'status' => KasKeluar::STATUS_MENUNGGU_PEMBAYARAN,
        ]);

        $this->get(route('kas-keluar.show', $kasKeluar))
            ->assertOk()
            ->assertSee("<template x-if=\"metode === 'Transfer'\">", false)
            ->assertSee('name="bukti_pembayaran"', false);

        $this->post(route('kas-keluar.bayar-renovasi', $kasKeluar), [
            'metode_pembayaran' => 'Cash',
        ])->assertRedirect(route('kas-keluar.show', $kasKeluar))
            ->assertSessionHasNoErrors();

        $kasKeluar->refresh();
        $this->assertSame(KasKeluar::STATUS_DISETUJUI, $kasKeluar->status);
        $this->assertSame('Cash', $kasKeluar->metode_pembayaran);
        $this->assertNull($kasKeluar->bukti_pembayaran);
        $this->assertDatabaseHas('jurnal_umum', [
            'referensi_tipe' => KasKeluar::class,
            'referensi_id' => $kasKeluar->id,
        ]);
    }

    public function test_biaya_pemeliharaan_menyimpan_detail_dan_bukti_dengan_riwayat_terpadu(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $sumberDana = SumberDana::where('jenis', 'Dana BOS')->firstOrFail();
        Storage::fake('local');
        $this->actingAs($admin);
        app(KasMasukService::class)->simpan([
            'jenis_sumber' => 'Dana BOS',
            'sumber_dana_id' => $sumberDana->id,
            'tanggal' => '2026-12-04',
            'nominal' => 300000,
            'keterangan' => 'Dana untuk pemeliharaan aset',
        ]);

        $formPemeliharaan = $this->get(route('kas-keluar.create', ['jenis_pengeluaran' => 'Biaya Pemeliharaan']))
            ->assertOk()
            ->assertSee('Form Biaya Pemeliharaan')
            ->assertSee('Biaya Pemeliharaan')
            ->assertSee('Nomor Transaksi')
            ->assertSee('name="nomor_transaksi"', false)
            ->assertSee('value="KK-000001"', false)
            ->assertSee('Nama Penerima')
            ->assertSee('Nama Aset')
            ->assertSee('Jenis Pemeliharaan')
            ->assertSee('Perawatan')
            ->assertSee('Perbaikan')
            ->assertSee('Deskripsi Pemeliharaan')
            ->assertSee('Nominal Biaya')
            ->assertSee('Tambah Pemeliharaan')
            ->assertSee('Keterangan');
        preg_match('/<template x-if="jenis === \'Biaya Pemeliharaan\'">(.*?)<\/template>/s', $formPemeliharaan->getContent(), $bagianFormPemeliharaan);
        $this->assertSame(2, count($bagianFormPemeliharaan));
        $this->assertStringNotContainsString('bukti_transaksi', $bagianFormPemeliharaan[1]);

        $dataPemeliharaan = [
            'jenis_pengeluaran' => 'Biaya Pemeliharaan',
            'tanggal' => '2026-12-04',
            'nama_penerima' => 'Teknisi Sejuk Sentosa',
            'items_pemeliharaan' => [
                [
                    'nama_aset' => 'AC ruang kelas 1',
                    'jenis_pemeliharaan' => 'Perawatan',
                    'deskripsi_pemeliharaan' => 'Membersihkan filter dan memeriksa freon.',
                    'nominal' => 175000,
                ],
                [
                    'nama_aset' => 'AC ruang kelas 2',
                    'jenis_pemeliharaan' => 'Perbaikan',
                    'deskripsi_pemeliharaan' => 'Mengganti kapasitor.',
                    'nominal' => 70000,
                ],
            ],
            'keterangan' => 'Pemeliharaan rutin semester ini',
        ];
        $this->post(route('kas-keluar.store'), array_merge($dataPemeliharaan, [
            'bukti_transaksi' => UploadedFile::fake()->create('bukti-pemeliharaan.pdf', 100, 'application/pdf'),
        ]))->assertSessionHasErrors('bukti_transaksi');
        $this->post(route('kas-keluar.store'), $dataPemeliharaan)
            ->assertRedirect()->assertSessionHasNoErrors();

        $kasKeluar = KasKeluar::where('jenis_pengeluaran', 'Biaya Pemeliharaan')->firstOrFail();
        $this->assertSame($formPemeliharaan->viewData('nomorTransaksi'), $kasKeluar->nomor_transaksi);
        $this->assertSame('Teknisi Sejuk Sentosa', $kasKeluar->nama_penerima);
        $this->assertSame('AC ruang kelas 1', $kasKeluar->nama_aset);
        $this->assertSame('Perawatan', $kasKeluar->jenis_pemeliharaan);
        $this->assertSame('Membersihkan filter dan memeriksa freon.', $kasKeluar->deskripsi_pemeliharaan);
        $this->assertSame(245000.0, (float) $kasKeluar->nominal);
        $this->assertCount(2, $kasKeluar->rincianPemeliharaan);
        $this->assertNull($kasKeluar->bukti_transaksi);
        $this->assertSame('2026-12-04', $kasKeluar->tanggal_pemeliharaan->toDateString());

        $pimpinan = User::where('email', 'kepala@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($pimpinan)
            ->post(route('persetujuan-pengeluaran.proses', $kasKeluar), ['keputusan' => 'setujui'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $kasKeluar->refresh();
        $this->assertSame(KasKeluar::STATUS_MENUNGGU_PEMBAYARAN, $kasKeluar->status);
        $this->assertFalse(JurnalUmum::where('referensi_tipe', KasKeluar::class)
            ->where('referensi_id', $kasKeluar->id)->exists());

        $this->actingAs($admin);
        $this->from(route('kas-keluar.create', ['jenis_pengeluaran' => 'Biaya Pemeliharaan']))
            ->post(route('kas-keluar.store'), [
                'jenis_pengeluaran' => 'Biaya Pemeliharaan',
                'tanggal' => '2026-12-04',
                'nama_penerima' => 'Teknisi Sejuk Sentosa',
                'nama_aset' => 'AC ruang kelas 1',
                'jenis_pemeliharaan' => 'Overhaul',
                'deskripsi_pemeliharaan' => 'Pekerjaan tidak tersedia pada pilihan.',
                'nominal' => 175000,
                'keterangan' => 'Jenis tidak valid',
            ])
            ->assertSessionHasErrors('items_pemeliharaan.0.jenis_pemeliharaan');

        $this->get(route('kas-keluar.index', ['jenis_pengeluaran' => 'Biaya Pemeliharaan']))
            ->assertOk()
            ->assertSee('<h1>Biaya Pemeliharaan</h1>', false)
            ->assertSee('Pemeliharaan Menunggu Pembayaran')
            ->assertSee('Bayar Pemeliharaan')
            ->assertDontSee('<th>Akun Beban</th>', false)
            ->assertDontSee('<th>Bukti</th>', false)
            ->assertSee('Tambah Biaya Pemeliharaan')
            ->assertSee(route('kas-keluar.create', ['jenis_pengeluaran' => 'Biaya Pemeliharaan']), false)
            ->assertSee('Teknisi Sejuk Sentosa')
            ->assertSee('AC ruang kelas 1')
            ->assertSee('AC ruang kelas 2')
            ->assertSee('Perawatan');

        $this->actingAs($pimpinan)
            ->get(route('kas-keluar.index', ['jenis_pengeluaran' => 'Biaya Pemeliharaan']))
            ->assertOk()
            ->assertDontSee($kasKeluar->nomor_transaksi);

        $this->actingAs($admin)
            ->from(route('kas-keluar.show', $kasKeluar))
            ->post(route('kas-keluar.bayar-pemeliharaan', $kasKeluar), ['metode_pembayaran' => 'Transfer'])
            ->assertRedirect(route('kas-keluar.show', $kasKeluar))
            ->assertSessionHasErrors('bukti_pembayaran');
        $this->post(route('kas-keluar.bayar-pemeliharaan', $kasKeluar), [
            'metode_pembayaran' => 'Transfer',
            'bukti_pembayaran' => UploadedFile::fake()->create('bukti-transfer-pemeliharaan.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('kas-keluar.show', $kasKeluar))->assertSessionHasNoErrors();
        $kasKeluar->refresh();
        $this->assertSame(KasKeluar::STATUS_DISETUJUI, $kasKeluar->status);
        $this->assertSame('Transfer', $kasKeluar->metode_pembayaran);
        $this->assertSame('2026-12-04', $kasKeluar->tanggal_pemeliharaan->toDateString());
        $this->assertNotNull($kasKeluar->dibayarkan_pada);
        Storage::disk('local')->assertExists($kasKeluar->bukti_pembayaran);
        $this->assertDatabaseHas('jurnal_umum', [
            'referensi_tipe' => KasKeluar::class,
            'referensi_id' => $kasKeluar->id,
        ]);

        $this->actingAs($pimpinan)
            ->get(route('kas-keluar.index', ['jenis_pengeluaran' => 'Biaya Pemeliharaan']))
            ->assertOk()
            ->assertSee($kasKeluar->nomor_transaksi);

        $this->actingAs($admin);
        $this->get(route('kas-keluar.show', $kasKeluar))
            ->assertOk()
            ->assertSee('Tanggal Pemeliharaan')
            ->assertSee('Metode Pembayaran')
            ->assertSee('Bukti Pembayaran')
            ->assertSee('AC ruang kelas 2')
            ->assertOk()
            ->assertSee('Unduh bukti pembayaran');
        $this->get(route('kas-keluar.bukti-pembayaran', $kasKeluar))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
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
