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
    <div class="card table-wrap"><table><thead><tr><th>Nama Pegawai/Guru</th><th>Periode</th><th>Total Penghasilan</th><th>Status</th><th>Rincian</th></tr></thead><tbody>
@forelse($detail as $item)
    @php($badgeClass = $item->status === 'Dibayarkan' || $item->status === 'Disetujui' ? 'badge-success' : ($item->status === 'Ditolak' ? 'badge-danger' : 'badge-warning'))
    <tr>
        <td>{{ $item->pegawai?->nama ?? ('Data pegawai tidak ditemukan (ID: ' . $item->pegawai_id . ')') }}</td>
        <td>{{ $item->periode->bulan }}/{{ $item->periode->tahun }}</td>
        <td>Rp {{ number_format($item->total_gaji,0,',','.') }}</td>
        <td><span class="badge {{ $badgeClass }}">{{ $item->status }}</span></td>
        <td><a class="btn btn-secondary" href="{{ route('penggajian.show',$item->periode) }}">Rincian Periode</a></td>
    </tr>
@empty<tr><td colspan="5" class="empty">Belum ada penggajian</td></tr>@endforelse
    </tbody></table></div>
    <div class="pagination">{{ $detail->links() }}</div>
</section>
@endsection
