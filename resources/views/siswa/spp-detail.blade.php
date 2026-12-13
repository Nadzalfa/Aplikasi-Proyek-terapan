@extends('layouts.app') @section('title','Detail Pembayaran SPP') @section('content')
<div class="page-title">
    <h1>Detail Pembayaran SPP</h1>
    <a class="btn btn-secondary" href="{{ route('data-spp.index') }}">Kembali</a>
</div>

<section class="dashboard-section">
    <div class="section-heading"><span class="section-marker marker-transaksi">Riwayat Siswa</span><h2>{{ $siswa->nama }} ({{ $siswa->nis }})</h2></div>
    <div class="card card-pad" style="margin-bottom:12px">
        <div class="grid-4">
            <div><div class="metric-label">NIS</div><div style="font-weight:750;margin-top:5px">{{ $siswa->nis }}</div></div>
            <div><div class="metric-label">Jenjang / Kelas</div><div style="font-weight:750;margin-top:5px">{{ $siswa->jenjang ?? '-' }} / {{ $siswa->kelas ?? '-' }}</div></div>
            <div><div class="metric-label">SPP per Bulan</div><div style="font-weight:750;margin-top:5px">{{ $siswa->nominal_spp ? 'Rp ' . number_format($siswa->nominal_spp,0,',','.') : '-' }}</div></div>
            <div><div class="metric-label">Periode Siswa</div><div style="font-weight:750;margin-top:5px">{{ $siswa->periode_mulai?->format('d/m/Y') ?? '-' }} - {{ $siswa->periode_selesai?->format('d/m/Y') ?? '-' }}</div></div>
        </div>
    </div>

    @if($riwayatSpp['tahunOptions'])
        <form class="filter-bar card card-pad" method="GET" action="{{ route('data-spp.show', $siswa) }}">
            <label class="field">Tahun Riwayat
                <select name="tahun">
                    @foreach($riwayatSpp['tahunOptions'] as $tahunOption)
                        <option value="{{ $tahunOption }}" {{ $riwayatSpp['tahun'] === $tahunOption ? 'selected' : '' }}>{{ $tahunOption }}</option>
                    @endforeach
                </select>
            </label>
            <button class="btn btn-primary">Tampilkan</button>
        </form>
    @endif

    <div class="card card-pad" style="border-left:4px solid {{ $riwayatSpp['tunggakan']->isNotEmpty() ? '#b64c4c' : '#2c8a62' }};margin-bottom:12px">
        @if($riwayatSpp['tagihan']->isEmpty())
            Tidak ada periode SPP pada tahun {{ $riwayatSpp['tahun'] }}.
        @elseif($riwayatSpp['tunggakan']->isNotEmpty())
            Tahun {{ $riwayatSpp['tahun'] }} memiliki {{ $riwayatSpp['tunggakan']->count() }} bulan tunggakan SPP.
        @else
            Tidak ada tunggakan SPP pada tahun {{ $riwayatSpp['tahun'] }}.
        @endif
    </div>

    <form
        method="POST"
        action="{{ route('data-spp.bulk-payment', ['siswa' => $siswa, 'tahun' => $riwayatSpp['tahun']]) }}"
        enctype="multipart/form-data"
        x-data="{ metodePembayaran: @js(old('metode_pembayaran', 'Cash')) }"
    >
        @csrf
        <div class="card table-wrap">
        <table>
            <thead><tr><th>Periode SPP</th><th>Status</th><th>Tanggal Bayar</th><th>Nominal</th><th>Metode</th><th>Bukti</th><th>Aksi</th></tr></thead>
            <tbody>
                @foreach($riwayatSpp['tagihan'] as $tagihan)
                    <tr>
                        <td>{{ $tagihan['label'] }}</td>
                        <td><span class="badge {{ $tagihan['status']==='Lunas'?'badge-success':($tagihan['status']==='Tunggakan'?'badge-danger':'badge-warning') }}">{{ $tagihan['status'] }}</span></td>
                        <td>{{ $tagihan['pembayaran']?->tanggal?->format('d/m/Y') ?? '-' }}</td>
                        <td class="currency">{{ $tagihan['pembayaran'] ? 'Rp ' . number_format($tagihan['pembayaran']->nominal,0,',','.') : ($siswa->nominal_spp ? 'Rp ' . number_format($siswa->nominal_spp,0,',','.') : '-') }}</td>
                        <td>{{ $tagihan['pembayaran']?->metode_pembayaran ?? '-' }}</td>
                        <td>
                            @if($tagihan['pembayaran']?->bukti_transfer)
                                <a class="btn btn-secondary" href="{{ route('kas-masuk.bukti-transfer', $tagihan['pembayaran']) }}">Unduh</a>
                            @else
                                -
                            @endif
                        </td>
                        <td>
                            @if($tagihan['status'] === 'Tunggakan' && auth()->user()->hasRole('Admin Keuangan') && $siswa->aktif)
                                @if($siswa->dapatBayarSpp() || $siswa->masaAktifBerakhir())
                                    <label class="spp-month-choice">
                                        <input type="checkbox" name="periode_spp[]" value="{{ $tagihan['periode'] }}" {{ in_array($tagihan['periode'], (array) old('periode_spp', []), true) ? 'checked' : '' }}>
                                        Pilih
                                    </label>
                                    <a class="btn btn-primary" href="{!! route('kas-masuk.create', ['jenis_sumber' => 'SPP', 'siswa_id' => $siswa->id, 'periode_spp' => $tagihan['periode']]) !!}">Bayar</a>
                                @else
                                    -
                                @endif
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @endforeach
                @if($riwayatSpp['tagihan']->isEmpty())<tr><td colspan="7" class="empty">Periode siswa belum diatur atau belum ada periode SPP.</td></tr>@endif
            </tbody>
        </table>
        </div>
        @if($riwayatSpp['tunggakan']->isNotEmpty() && auth()->user()->hasRole('Admin Keuangan') && $siswa->aktif && ($siswa->dapatBayarSpp() || $siswa->masaAktifBerakhir()))
            <section class="card card-pad spp-bulk-payment">
                <div>
                    <strong>Bayar beberapa bulan sekaligus</strong>
                    <p>Setiap bulan dicatat sebagai transaksi terpisah. Untuk transfer, satu bukti digunakan untuk semua bulan yang dipilih.</p>
                </div>
                <div class="spp-bulk-payment-fields">
                    <label class="field">Tanggal Pembayaran
                        <input type="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" required>
                    </label>
                    <label class="field">Metode Pembayaran
                        <select name="metode_pembayaran" x-model="metodePembayaran" required>
                            <option value="Cash">Cash</option>
                            <option value="Transfer">Transfer</option>
                        </select>
                    </label>
                    <template x-if="metodePembayaran === 'Transfer'">
                        <label class="field">Bukti Transfer
                            <input type="file" name="bukti_transfer" accept=".jpg,.jpeg,.png,.pdf" required>
                            <small>Format JPG, PNG, atau PDF; maksimal 5 MB.</small>
                        </label>
                    </template>
                </div>
                <div class="spp-bulk-payment-actions">
                    <span>Pilih satu atau beberapa bulan tunggakan di kolom Aksi.</span>
                    <button class="btn btn-primary" type="submit">Bayar Bulan Terpilih</button>
                </div>
            </section>
        @endif
    </form>
</section>
@endsection
