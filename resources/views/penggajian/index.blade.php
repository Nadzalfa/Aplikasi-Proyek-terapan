@extends('layouts.app') @section('title','Penggajian') @section('content')
<div class="page-title"><h1>Penggajian</h1><div style="display:flex;gap:8px"><a class="btn btn-secondary" href="{{ route('komponen-gaji.create') }}">Tambah Komponen Gaji</a><a class="btn btn-primary" href="{{ route('penggajian.create') }}">Generate Gaji</a></div></div>

<section class="dashboard-section">
    <div class="section-heading"><span class="section-marker marker-master">Komponen Gaji</span><h2>Komponen Gaji Pegawai</h2></div>
    <div class="card table-wrap"><table><thead><tr><th>Pegawai</th><th>Gaji Pokok</th><th>Transportasi</th><th>BPJS</th><th>Tunjangan Lain</th><th>Total Tunjangan</th><th>Berlaku Mulai</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
    @forelse($komponen as $item)
        <tr>
            <td>{{ $item->pegawai?->nama ?? ('Data pegawai tidak ditemukan (ID: ' . $item->pegawai_id . ')') }}</td>
            <td>Rp {{ number_format($item->gaji_pokok,0,',','.') }}</td>
            <td>Rp {{ number_format($item->tunjangan_transportasi,0,',','.') }}</td>
            <td>Rp {{ number_format($item->tunjangan_bpjs,0,',','.') }}</td>
            <td>Rp {{ number_format($item->tunjangan_lain,0,',','.') }}</td>
            <td>Rp {{ number_format($item->tunjangan,0,',','.') }}</td>
            <td>{{ $item->berlaku_mulai->format('d/m/Y') }}</td>
            <td><span class="badge {{ $item->aktif?'badge-success':'badge-danger' }}">{{ $item->aktif?'Aktif':'Tidak Aktif' }}</span></td>
            <td><a class="btn btn-secondary" href="{{ route('komponen-gaji.edit',$item) }}">Edit</a></td>
        </tr>
    @empty
        <tr><td colspan="9" class="empty">Belum ada komponen gaji</td></tr>
    @endforelse
    </tbody></table></div>
    <div class="pagination">{{ $komponen->links() }}</div>
</section>

<section class="dashboard-section">
    <div class="section-heading"><span class="section-marker marker-transaksi">Perlu Diperbaiki</span><h2>Penggajian Ditolak</h2></div>
    <div class="card table-wrap"><table><thead><tr><th>Periode</th><th>Nama Pegawai/Guru</th><th>Total Penghasilan</th><th>Alasan Penolakan</th><th>Aksi</th></tr></thead><tbody>
    @forelse($penggajianDitolak as $item)
        <tr>
            <td>{{ $item->periode->bulan }}/{{ $item->periode->tahun }}</td>
            <td>{{ $item->pegawai?->nama ?? ('Data pegawai tidak ditemukan (ID: ' . $item->pegawai_id . ')') }}</td>
            <td>Rp {{ number_format($item->total_gaji,0,',','.') }}</td>
            <td>{{ $item->alasan_penolakan ?: 'Alasan penolakan belum dicatat.' }}</td>
            <td><a class="btn btn-primary" href="{{ route('penggajian.detail.edit', $item) }}">Perbaiki &amp; Ajukan Ulang</a></td>
        </tr>
    @empty
        <tr><td colspan="5" class="empty">Belum ada penggajian yang ditolak</td></tr>
    @endforelse
    </tbody></table></div>
    <div class="pagination">{{ $penggajianDitolak->links() }}</div>
</section>

<section class="dashboard-section">
    <div class="section-heading"><span class="section-marker marker-master">Riwayat</span><h2>Riwayat Penggajian</h2></div>
    <form class="filter-bar card card-pad" method="GET">
        <label class="field">Tahun
            <select name="tahun">
                @foreach($tahunOptions as $tahunOption)
                    <option value="{{ $tahunOption }}" {{ $tahun === $tahunOption ? 'selected' : '' }}>{{ $tahunOption }}</option>
                @endforeach
            </select>
        </label>
        <label class="field">Status Pembayaran
            <select name="status_pembayaran">
                <option value="semua" {{ $statusPembayaran === 'semua' ? 'selected' : '' }}>Semua</option>
                <option value="sudah_dibayarkan" {{ $statusPembayaran === 'sudah_dibayarkan' ? 'selected' : '' }}>Sudah Dibayarkan</option>
                <option value="belum_dibayarkan" {{ $statusPembayaran === 'belum_dibayarkan' ? 'selected' : '' }}>Belum Dibayarkan</option>
            </select>
        </label>
        <button class="btn btn-primary">Filter</button>
    </form>
    <div class="card table-wrap"><table><thead><tr><th>Nama Pegawai/Guru</th><th>Jumlah Periode</th><th>Akumulasi Penghasilan</th><th>Detail Riwayat</th></tr></thead><tbody>
@forelse($detail as $item)
    <tr>
        <td>{{ $item->pegawai?->nama ?? ('Data pegawai tidak ditemukan (ID: ' . $item->pegawai_id . ')') }}</td>
        <td>{{ $item->jumlah_periode }}</td>
        <td>Rp {{ number_format($item->total_gaji,0,',','.') }}</td>
        <td><a class="btn btn-secondary" href="{{ route('penggajian.detail.show', array_merge(request()->query(), ['detail_penggajian' => $item->detail_id])) }}">Lihat Riwayat</a></td>
    </tr>
@empty<tr><td colspan="4" class="empty">Belum ada penggajian</td></tr>@endforelse
    </tbody></table></div>
    <div class="pagination">{{ $detail->links() }}</div>
</section>
@endsection
